<?php

declare(strict_types=1);

namespace App\Services;

use App\Actions\FindInstructorsByPostcodeSectorAction;
use App\Enums\OrderStatus;
use App\Enums\PaymentMode;
use App\Models\Enquiry;
use App\Models\Instructor;
use App\Models\Order;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Upserts a Bird CRM contact from a booking enquiry via the Bird Contacts API.
 *
 * Uses the "Create or Update Contact by Identifier" endpoint (PATCH), so the
 * same enquiry email submitted twice updates the existing contact rather than
 * 409-ing.
 *
 * Docs: https://docs.bird.com/api/contacts-api/api-reference/manage-workspace-contacts/create-or-update-a-contact-by-identifier
 */
class BirdContactService extends BaseService
{
    private const BASE_URL = 'https://api.bird.com';

    public function __construct(
        private FindInstructorsByPostcodeSectorAction $findInstructorsByPostcodeSector,
    ) {}

    /**
     * Upsert a Bird contact from the data captured during a booking enquiry.
     *
     * @return array<string, mixed> Parsed Bird response body
     */
    public function createFromEnquiry(Enquiry $enquiry): array
    {
        if (! config('services.bird.enabled')) {
            Log::info('Bird sync skipped (BIRD_ENABLED=false)', [
                'enquiry_id' => $enquiry->id,
            ]);

            return [];
        }

        $apiKey = (string) config('services.bird.api_key', '');
        $workspaceId = (string) config('services.bird.workspace_id', '');

        if ($apiKey === '' || $workspaceId === '') {
            throw new RuntimeException('Bird API credentials are not configured (BIRD_API_KEY, BIRD_WORKSPACE_ID).');
        }

        $step1 = $enquiry->getStepData(1) ?? [];
        $step2 = $enquiry->getStepData(2) ?? [];

        $email = $this->stringOrNull($step1['email'] ?? null);

        if ($email === null) {
            throw new RuntimeException(sprintf(
                'Cannot sync enquiry %s to Bird: email is missing from step 1.',
                $enquiry->id,
            ));
        }

        $payload = $this->buildPayload($step1, $step2, $enquiry->getTracking() ?? []);

        $url = sprintf(
            '%s/workspaces/%s/contacts/identifiers/emailaddress/%s',
            self::BASE_URL,
            $workspaceId,
            strtr(rawurlencode($email), ['%40' => '@']),
        );

        Log::info('Bird upsert request', [
            'enquiry_id' => $enquiry->id,
            'url' => $url,
            'payload' => $payload,
        ]);

        $response = Http::acceptJson()
            ->withHeaders(['Authorization' => 'AccessKey '.$apiKey])
            ->patch($url, $payload);

        Log::info('Bird upsert response', [
            'enquiry_id' => $enquiry->id,
            'status' => $response->status(),
            'body' => $response->json() ?? $response->body(),
        ]);

        $this->assertSuccessful($response, $enquiry->id);

        $this->syncBookingDetails($enquiry, $url, $apiKey);

        return $response->json() ?? [];
    }

    /**
     * Send the booking details (instructor, first lesson, payment) as a second
     * request once the contact itself is saved. Kept separate so that if Bird
     * rejects one of these values, the contact sync above still stands; the
     * failure is logged rather than retried.
     */
    private function syncBookingDetails(Enquiry $enquiry, string $url, string $apiKey): void
    {
        $attributes = $this->buildBookingAttributes($enquiry);

        if ($attributes === []) {
            return;
        }

        Log::info('Bird booking details request', [
            'enquiry_id' => $enquiry->id,
            'attributes' => $attributes,
        ]);

        try {
            $response = Http::acceptJson()
                ->withHeaders(['Authorization' => 'AccessKey '.$apiKey])
                ->patch($url, ['attributes' => $attributes]);
        } catch (Throwable $exception) {
            Log::error('Bird booking details request failed', [
                'enquiry_id' => $enquiry->id,
                'error' => $exception->getMessage(),
            ]);

            return;
        }

        if ($response->failed()) {
            Log::error('Bird rejected booking details', [
                'enquiry_id' => $enquiry->id,
                'status' => $response->status(),
                'body' => $response->json() ?? $response->body(),
            ]);
        }
    }

    /**
     * Booking details from the /onboarding flow. Each value is only sent once
     * the learner has reached the step that captures it. The /booking short
     * form captures none of them, so it sends nothing here.
     *
     * @return array<string, mixed>
     */
    private function buildBookingAttributes(Enquiry $enquiry): array
    {
        if ($enquiry->isShortBookingForm()) {
            return [];
        }

        $step2 = $enquiry->getStepData(2) ?? [];
        $step4 = $enquiry->getStepData(4) ?? [];
        $step5 = $enquiry->getStepData(5) ?? [];
        $step6 = $enquiry->getStepData(6) ?? [];

        $order = isset($step6['order_id']) ? Order::find($step6['order_id']) : null;
        $instructor = isset($step2['instructor_id'])
            ? Instructor::with('user')->find($step2['instructor_id'])
            : null;
        $isPaid = $order !== null && in_array($order->status, [OrderStatus::ACTIVE, OrderStatus::COMPLETED], true);

        return array_filter([
            $this->attribute('instructor_availability') => $this->onboardingInstructorAvailability($enquiry, $instructor),
            $this->attribute('payment_taken') => $this->option('payment_taken', $isPaid ? 'yes' : 'no'),
            $this->attribute('payment_type') => match ($order?->payment_mode) {
                PaymentMode::WEEKLY => $this->option('payment_type', 'weekly'),
                PaymentMode::UPFRONT => $this->option('payment_type', 'upfront'),
                default => null,
            },
            $this->attribute('booking_value') => $order ? number_format($order->total_price_pence / 100, 2, '.', '') : null,
            $this->attribute('alternative_booking_info') => $this->alternativeBookingInfo($step5),
            $this->attribute('instructor') => $this->stringOrNull($instructor?->user?->name),
            $this->attribute('date_of_first_lesson') => $this->stringOrNull($step4['date'] ?? null),
            $this->attribute('booking_url') => $this->bookingUrl($enquiry),
        ], fn ($value) => $value !== null);
    }

    /**
     * "Instructor Availability" for an /onboarding enquiry: Yes once an
     * instructor is chosen (or prefilled), otherwise whether any instructor
     * covers the step 1 postcode. Null (left alone in Bird) with no postcode.
     */
    private function onboardingInstructorAvailability(Enquiry $enquiry, ?Instructor $instructor): ?string
    {
        if ($instructor !== null) {
            return $this->option('instructor_availability', 'yes');
        }

        $postcode = $this->stringOrNull(($enquiry->getStepData(1) ?? [])['postcode'] ?? null);

        if ($postcode === null) {
            return null;
        }

        $covered = ($this->findInstructorsByPostcodeSector)($postcode)->isNotEmpty();

        return $this->option('instructor_availability', $covered ? 'yes' : 'no');
    }

    /**
     * The learner's details when the booker is booking for someone else.
     * Null (left alone in Bird) before step 5 is answered; an empty string
     * once they say they are booking for themselves, so details from an
     * earlier "someone else" answer are cleared.
     *
     * @param  array<string, mixed>  $step5
     */
    private function alternativeBookingInfo(array $step5): ?string
    {
        if ($step5 === []) {
            return null;
        }

        if (! ($step5['booking_for_someone_else'] ?? false)) {
            return '';
        }

        $name = trim((string) ($step5['learner_first_name'] ?? '').' '.(string) ($step5['learner_last_name'] ?? ''));

        $parts = array_filter([
            $name !== '' ? 'Name: '.$name : null,
            ($phone = $this->stringOrNull($step5['learner_phone'] ?? null)) ? 'Phone: '.$phone : null,
            ($email = $this->stringOrNull($step5['learner_email'] ?? null)) ? 'Email: '.$email : null,
            ($dob = $this->stringOrNull($step5['learner_dob'] ?? null)) ? 'DOB: '.$dob : null,
        ]);

        return $parts !== [] ? implode(', ', $parts) : null;
    }

    /**
     * Direct link to the onboarding checkout page (step 6). Always sent,
     * including after payment. Staff bookings get none — the learner pays from
     * the emailed payment link.
     */
    private function bookingUrl(Enquiry $enquiry): ?string
    {
        if ($enquiry->isStaffBooking()) {
            return null;
        }

        return route('onboarding.step6', ['uuid' => $enquiry->id]);
    }

    /**
     * Build the Bird upsert payload from an enquiry's step data.
     *
     * The contact is always upserted (operational follow-up is legitimate-
     * interest processing, not marketing consent). Subscription booleans and
     * marketing-list membership reflect the separate marketing_consent the
     * user ticked at step 1 — bundling that with terms acceptance is a GDPR
     * breach that the ICO actively fines for.
     *
     * @param  array<string, mixed>  $step1
     * @param  array<string, mixed>  $step2
     * @param  array<string, mixed>  $tracking
     * @return array<string, mixed>
     */
    private function buildPayload(array $step1, array $step2, array $tracking = []): array
    {
        $firstName = $this->stringOrNull($step1['first_name'] ?? null);
        $lastName = $this->stringOrNull($step1['last_name'] ?? null);
        $phone = $this->normalisePhoneToE164($this->stringOrNull($step1['phone'] ?? null));
        $postalCode = $this->stringOrNull($step1['postcode'] ?? null);
        $instructorAvailability = $this->resolveInstructorAvailability($step2);
        $transmission = $this->resolveTransmission($step1);
        $marketingConsent = (bool) ($step1['marketing_consent'] ?? false);
        $source = $this->stringOrNull($tracking['source'] ?? null);
        $gclid = $this->stringOrNull($tracking['gclid'] ?? null);

        $addIdentifiers = [];

        if ($phone !== null) {
            $addIdentifiers[] = ['key' => 'phonenumber', 'value' => $phone];
        }

        $attributes = array_filter([
            $this->attribute('first_name') => $firstName,
            $this->attribute('last_name') => $lastName,
            $this->attribute('postal_code') => $postalCode,
            $this->attribute('instructor_availability') => $instructorAvailability,
            $this->attribute('transmission') => $transmission,
            $this->attribute('subscribed_email') => $marketingConsent,
            $this->attribute('subscribed_sms') => $marketingConsent,
            $this->attribute('subscribed_whatsapp') => $marketingConsent,
            $this->attribute('source') => $source,
            $this->attribute('gclid') => $gclid,
        ], fn ($value) => $value !== null);

        $listId = $this->stringOrNull(config('services.bird.booking_list_id'));

        return array_filter([
            'attributes' => $attributes !== [] ? $attributes : null,
            'addIdentifiers' => $addIdentifiers !== [] ? $addIdentifiers : null,
            'addToLists' => ($marketingConsent && $listId !== null) ? [$listId] : null,
        ], fn ($value) => $value !== null);
    }

    /**
     * Map the step-2 in-area flag onto the Bird "Instructor Availability" select.
     *
     * @param  array<string, mixed>  $step2
     */
    private function resolveInstructorAvailability(array $step2): ?string
    {
        if (! array_key_exists('in_area', $step2)) {
            return null;
        }

        return $this->option('instructor_availability', $step2['in_area'] ? 'yes' : 'no');
    }

    /**
     * Map the step-1 transmission choice (manual / automatic / both) onto a
     * Bird select option ID.
     *
     * @param  array<string, mixed>  $step1
     */
    private function resolveTransmission(array $step1): ?string
    {
        $transmission = $step1['transmission'] ?? null;

        return is_string($transmission) ? config('bird.options.transmission.'.$transmission) : null;
    }

    /**
     * The Bird attribute key for a field, from config/bird.php.
     */
    private function attribute(string $field): string
    {
        $key = config('bird.attributes.'.$field);

        if (! is_string($key) || $key === '') {
            throw new RuntimeException(sprintf('Bird attribute mapping "%s" is missing from config/bird.php.', $field));
        }

        return $key;
    }

    /**
     * The Bird select option ID for a field's value, from config/bird.php.
     */
    private function option(string $field, string $value): string
    {
        $option = config('bird.options.'.$field.'.'.$value);

        if (! is_string($option) || $option === '') {
            throw new RuntimeException(sprintf('Bird option mapping "%s.%s" is missing from config/bird.php.', $field, $value));
        }

        return $option;
    }

    /**
     * Normalise a UK-flavoured phone number into E.164 (e.g. "+447545399797").
     *
     * The booking form is UK-only, so bare numbers are assumed to be GB.
     * Returns null when the result isn't a plausible E.164 length (8–15 digits),
     * which causes the phone identifier to be skipped rather than failing the
     * whole contact create on Bird's strict validator.
     */
    private function normalisePhoneToE164(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $hasPlus = str_starts_with($phone, '+');
        $digits = (string) preg_replace('/\D/', '', $phone);

        if ($digits === '') {
            return null;
        }

        if ($hasPlus) {
            $normalised = '+'.$digits;
        } elseif (str_starts_with($digits, '00')) {
            $normalised = '+'.substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $normalised = '+44'.substr($digits, 1);
        } elseif (str_starts_with($digits, '44')) {
            $normalised = '+'.$digits;
        } else {
            $normalised = '+44'.$digits;
        }

        $length = strlen($normalised) - 1;

        if ($length < 8 || $length > 15) {
            return null;
        }

        return $normalised;
    }

    private function stringOrNull(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function assertSuccessful(Response $response, string $enquiryId): void
    {
        if ($response->failed()) {
            throw new RuntimeException(sprintf(
                'Bird upsert-contact failed for enquiry %s: HTTP %d %s',
                $enquiryId,
                $response->status(),
                (string) $response->body(),
            ));
        }
    }
}
