<?php

declare(strict_types=1);

namespace App\Actions\Calendar;

use App\Actions\Package\FindOrCreateOneOffPackageAction;
use App\Actions\Shared\LogActivityAction;
use App\Enums\SlotOfferStatus;
use App\Models\CalendarItem;
use App\Models\Instructor;
use App\Models\Package;
use App\Models\SlotOffer;
use App\Models\Student;
use App\Services\PushNotificationService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class CreateSlotOfferAction
{
    public function __construct(
        protected FindOrCreateOneOffPackageAction $findOrCreateOneOffPackage,
        protected PushNotificationService $pushNotificationService,
        protected LogActivityAction $logActivity,
    ) {}

    /**
     * Create or refresh a short-notice offer on an open diary slot.
     *
     * @return array{offer: SlotOffer, notified_count: int}
     */
    public function __invoke(
        Instructor $instructor,
        CalendarItem $calendarItem,
        ?string $message,
        ?int $packageId,
        ?int $oneOffPricePence,
    ): array {
        $calendarItem->loadMissing('calendar');

        if ($calendarItem->calendar->instructor_id !== $instructor->id) {
            throw ValidationException::withMessages([
                'calendar_item_id' => 'Calendar item not found for this instructor.',
            ]);
        }

        if (! $calendarItem->isEmptyAvailability()) {
            throw ValidationException::withMessages([
                'calendar_item_id' => 'Only empty available diary slots can be offered.',
            ]);
        }

        $package = $this->resolvePackage($instructor, $packageId, $oneOffPricePence);

        $offer = DB::transaction(function () use ($instructor, $calendarItem, $message, $package): SlotOffer {
            $item = CalendarItem::query()
                ->whereKey($calendarItem->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $item->isEmptyAvailability()) {
                throw ValidationException::withMessages([
                    'calendar_item_id' => 'This diary slot is no longer available.',
                ]);
            }

            $offer = SlotOffer::query()->firstOrNew([
                'calendar_item_id' => $item->id,
            ]);

            if ($offer->exists && $offer->status === SlotOfferStatus::Booked) {
                throw ValidationException::withMessages([
                    'calendar_item_id' => 'This diary slot has already been booked.',
                ]);
            }

            $offer->fill([
                'instructor_id' => $instructor->id,
                'package_id' => $package->id,
                'student_id' => null,
                'message' => $message,
                'status' => SlotOfferStatus::Open,
                'booked_at' => null,
            ]);
            $offer->save();

            return $offer->load(['package', 'calendarItem.calendar']);
        });

        $students = Student::query()
            ->where('instructor_id', $instructor->id)
            ->where('status', 'active')
            ->with('user')
            ->get();

        $pushedStudentIds = $this->notifyStudents($students, $offer);
        $notifiedCount = count($pushedStudentIds);

        $this->logOfferActivity($instructor, $offer, $students, $pushedStudentIds);

        return [
            'offer' => $offer,
            'notified_count' => $notifiedCount,
        ];
    }

    private function resolvePackage(Instructor $instructor, ?int $packageId, ?int $oneOffPricePence): Package
    {
        if ($oneOffPricePence !== null) {
            return ($this->findOrCreateOneOffPackage)($instructor, $oneOffPricePence);
        }

        $package = Package::query()
            ->where('id', $packageId)
            ->where('active', true)
            ->where('instructor_id', $instructor->id)
            ->first();

        if (! $package) {
            throw ValidationException::withMessages([
                'package_id' => 'Please select one of this instructor\'s active packages.',
            ]);
        }

        if ($package->lessons_count === 1) {
            return $package;
        }

        return ($this->findOrCreateOneOffPackage)($instructor, $package->lesson_price_pence, $package->isVisibleToPupils());
    }

    /**
     * @param  Collection<int, Student>  $students
     * @return array<int, int> IDs of students a push notification was queued for
     */
    private function notifyStudents(Collection $students, SlotOffer $offer): array
    {
        $date = $offer->calendarItem?->calendar?->date?->format('j M Y');
        $start = $offer->calendarItem?->start_time
            ? substr((string) $offer->calendarItem->start_time, 0, 5)
            : null;

        $defaultBody = $date && $start
            ? "A short-notice lesson is available on {$date} at {$start}."
            : 'A short-notice lesson is available with your instructor.';

        $body = $offer->message !== null && trim($offer->message) !== ''
            ? trim($offer->message)
            : $defaultBody;

        $data = [
            'type' => 'slot_offer',
            'slot_offer_id' => $offer->id,
            'calendar_item_id' => $offer->calendar_item_id,
        ];

        $pushedStudentIds = [];

        $students->each(function (Student $student) use ($body, $data, &$pushedStudentIds): void {
            $notification = $this->pushNotificationService->queueIfHasToken(
                $student->user,
                'Short Notice Lesson Available',
                $body,
                $data,
            );

            if ($notification) {
                $pushedStudentIds[] = $student->id;
            }
        });

        return $pushedStudentIds;
    }

    /**
     * Record the offer on the instructor's activity feed and on each pupil it was sent to.
     *
     * @param  Collection<int, Student>  $students
     * @param  array<int, int>  $pushedStudentIds
     */
    private function logOfferActivity(Instructor $instructor, SlotOffer $offer, Collection $students, array $pushedStudentIds): void
    {
        try {
            $date = $offer->calendarItem?->calendar?->date?->format('j M Y');
            $start = $offer->calendarItem?->start_time
                ? substr((string) $offer->calendarItem->start_time, 0, 5)
                : null;
            $end = $offer->calendarItem?->end_time
                ? substr((string) $offer->calendarItem->end_time, 0, 5)
                : null;

            $slot = trim(($date ?? '').($start ? " {$start}" : '').($end ? "–{$end}" : ''));
            $slot = $slot !== '' ? $slot : "slot #{$offer->calendar_item_id}";

            $price = $offer->package?->lesson_price_pence !== null
                ? '£'.number_format($offer->package->lesson_price_pence / 100, 2)
                : null;
            $priceSuffix = $price ? " ({$price})" : '';

            $instructorName = $instructor->user?->name ?? "Instructor #{$instructor->id}";
            $pupilCount = $students->count();
            $pupilNames = $students
                ->map(fn (Student $student): string => trim(($student->first_name ?? '').' '.($student->surname ?? '')))
                ->filter()
                ->implode(', ');

            $metadata = [
                'type' => 'slot_offer',
                'slot_offer_id' => $offer->id,
                'instructor_id' => $instructor->id,
                'calendar_item_id' => $offer->calendar_item_id,
                'package_id' => $offer->package_id,
                'lesson_price_pence' => $offer->package?->lesson_price_pence,
                'date' => $offer->calendarItem?->calendar?->date?->toDateString(),
                'start_time' => $start,
                'end_time' => $end,
                'offer_message' => $offer->message,
            ];

            ($this->logActivity)(
                $instructor,
                "Short-notice slot offered for {$slot}{$priceSuffix} to {$pupilCount} pupil(s)"
                    .($pupilNames !== '' ? ": {$pupilNames}" : '')
                    .' — push notification queued for '.count($pushedStudentIds),
                'booking',
                array_merge($metadata, [
                    'student_ids' => $students->pluck('id')->all(),
                    'push_queued_student_ids' => $pushedStudentIds,
                ]),
                "Offered short-notice slot {$slot} to {$pupilCount} pupil(s)",
            );

            $students->each(function (Student $student) use ($slot, $priceSuffix, $instructorName, $metadata, $pushedStudentIds): void {
                $pushed = in_array($student->id, $pushedStudentIds, true);

                ($this->logActivity)(
                    $student,
                    "Short-notice slot offered by {$instructorName} for {$slot}{$priceSuffix}"
                        .($pushed ? ' — push notification queued' : ' — no push notification (no device token)'),
                    'booking',
                    array_merge($metadata, [
                        'push_queued' => $pushed,
                    ]),
                    "Short-notice slot offered: {$slot}",
                );
            });
        } catch (\Exception $e) {
            Log::error('Failed to log slot offer activity', [
                'slot_offer_id' => $offer->id,
                'instructor_id' => $instructor->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
