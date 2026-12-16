<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Actions\Instructor\GetInstructorListAction;
use App\Enums\InstructorAvailabilityStatus;
use Illuminate\Foundation\Http\FormRequest;

class FilterInstructorsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $sortAvailability = $this->normalizeOption('sort_availability', GetInstructorListAction::SORT_DIRECTIONS);
        $sortSlots = $sortAvailability === ''
            ? $this->normalizeOption('sort_slots', GetInstructorListAction::SORT_DIRECTIONS)
            : '';

        $this->merge([
            'search' => $this->filled('search') ? trim((string) $this->query('search')) : '',
            'setup' => $this->normalizeOption('setup', [
                GetInstructorListAction::SETUP_COMPLETE,
                GetInstructorListAction::SETUP_INCOMPLETE,
            ]),
            'onboarding_email' => $this->normalizeOption('onboarding_email', [
                GetInstructorListAction::ONBOARDING_EMAIL_SENT,
                GetInstructorListAction::ONBOARDING_EMAIL_NOT_SENT,
            ]),
            'signed_up' => $this->normalizeOption('signed_up', [
                GetInstructorListAction::SIGNED_UP,
                GetInstructorListAction::NOT_SIGNED_UP,
            ]),
            'stripe' => $this->normalizeOption('stripe', [
                GetInstructorListAction::STRIPE_CONNECTED,
                GetInstructorListAction::STRIPE_NOT_CONNECTED,
            ]),
            'availability' => $this->normalizeOption('availability', [
                GetInstructorListAction::AVAILABILITY_ADDED,
                GetInstructorListAction::AVAILABILITY_NOT_ADDED,
            ]),
            'low_availability' => $this->normalizeOption('low_availability', [
                GetInstructorListAction::LOW_AVAILABILITY,
                GetInstructorListAction::NOT_LOW_AVAILABILITY,
            ]),
            'needs_leads' => $this->normalizeOption('needs_leads', [
                GetInstructorListAction::NEEDS_LEADS,
                GetInstructorListAction::DOES_NOT_NEED_LEADS,
            ]),
            'availability_status' => $this->normalizeOption('availability_status', InstructorAvailabilityStatus::values()),
            'sort_slots' => $sortSlots,
            'sort_availability' => $sortAvailability,
        ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'setup' => ['nullable', 'string'],
            'onboarding_email' => ['nullable', 'string'],
            'signed_up' => ['nullable', 'string'],
            'stripe' => ['nullable', 'string'],
            'availability' => ['nullable', 'string'],
            'low_availability' => ['nullable', 'string'],
            'needs_leads' => ['nullable', 'string'],
            'availability_status' => ['nullable', 'string'],
            'sort_slots' => ['nullable', 'string'],
            'sort_availability' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array{
     *     search: string,
     *     setup: string,
     *     onboarding_email: string,
     *     signed_up: string,
     *     stripe: string,
     *     availability: string,
     *     low_availability: string,
     *     needs_leads: string,
     *     availability_status: string,
     *     sort_slots: string,
     *     sort_availability: string
     * }
     */
    public function filters(): array
    {
        return [
            'search' => (string) ($this->validated('search') ?? ''),
            'setup' => (string) ($this->validated('setup') ?? ''),
            'onboarding_email' => (string) ($this->validated('onboarding_email') ?? ''),
            'signed_up' => (string) ($this->validated('signed_up') ?? ''),
            'stripe' => (string) ($this->validated('stripe') ?? ''),
            'availability' => (string) ($this->validated('availability') ?? ''),
            'low_availability' => (string) ($this->validated('low_availability') ?? ''),
            'needs_leads' => (string) ($this->validated('needs_leads') ?? ''),
            'availability_status' => (string) ($this->validated('availability_status') ?? ''),
            'sort_slots' => (string) ($this->validated('sort_slots') ?? ''),
            'sort_availability' => (string) ($this->validated('sort_availability') ?? ''),
        ];
    }

    /**
     * @param  list<string>  $allowed
     */
    private function normalizeOption(string $key, array $allowed): string
    {
        $value = $this->query($key);

        return is_string($value) && in_array($value, $allowed, true) ? $value : '';
    }
}
