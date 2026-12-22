<?php

declare(strict_types=1);

namespace App\Actions\Lesson;

use App\Actions\Instructor\GetInstructorFreeSlotsAction;
use App\Enums\CalendarItemType;
use App\Models\CalendarItem;
use App\Models\Lesson;
use App\Models\User;
use App\Services\InstructorCalendarService;
use App\Support\LessonLength;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookUnscheduledLessonIntoSlotAction
{
    public function __construct(
        protected GetInstructorFreeSlotsAction $getInstructorFreeSlots,
        protected RebookBankedLessonAction $rebookBankedLesson,
        protected NotifyInstructorOfOfficeBookingAction $notifyInstructor,
    ) {}

    /**
     * Book one of a pupil's unscheduled lessons into the first 2 hours of a
     * free slot in their current instructor's diary (Head Office, from the
     * Transfer Student page).
     *
     * A longer free slot is split first: the slot shrinks to the 2-hour lesson
     * (its travel block follows it) and what is left after the travel time
     * stays free as a new slot, with its own travel block, when it is 2 hours
     * or more. A shorter leftover is dropped, as no lesson fits it.
     *
     * The booking itself is the normal rebook (`RebookBankedLessonAction`):
     * same price and payment, no new charge, a weekly lesson is invoiced before
     * it as usual, and the pupil gets the usual "lesson rebooked" email. The
     * split and the booking run in one transaction, so a refused booking
     * leaves the diary as it was. The instructor is told afterwards.
     *
     * @throws ValidationException When the lesson or the slot can't be booked
     */
    public function __invoke(Lesson $lesson, CalendarItem $slot, User $actor): Lesson
    {
        $lesson->loadMissing('order.student');
        $slot->loadMissing('calendar');

        $student = $lesson->order?->student;

        if (! $lesson->isBanked() || ! $student) {
            throw ValidationException::withMessages([
                'lesson_id' => 'This lesson is no longer waiting to be booked. Refresh to see the latest.',
            ]);
        }

        if (! $lesson->instructor_id || (int) $lesson->instructor_id !== (int) $student->instructor_id) {
            throw ValidationException::withMessages([
                'lesson_id' => 'This lesson is not with the pupil’s current instructor.',
            ]);
        }

        if (! $slot->calendar || (int) $slot->calendar->instructor_id !== (int) $lesson->instructor_id) {
            throw ValidationException::withMessages([
                'calendar_item_id' => 'This slot is not in the pupil’s instructor’s diary.',
            ]);
        }

        $date = $slot->calendar->date->toDateString();
        $startTime = Carbon::parse($slot->start_time)->format('H:i');
        $lessonEndTime = GetInstructorFreeSlotsAction::lessonEndTime($slot);

        $bookedLesson = DB::transaction(function () use ($lesson, $slot, $date, $startTime, $lessonEndTime, $actor): Lesson {
            $lockedSlot = CalendarItem::query()
                ->with('travelItem')
                ->whereKey($slot->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedSlot || ! $this->getInstructorFreeSlots->isFree($lockedSlot, $date)) {
                throw ValidationException::withMessages([
                    'calendar_item_id' => 'That slot has just gone. Refresh to see what is still free.',
                ]);
            }

            $this->keepLeftoverTimeFree($lockedSlot, $lessonEndTime);

            return ($this->rebookBankedLesson)($lesson, $date, $startTime, $lessonEndTime, $actor);
        });

        app(InstructorCalendarService::class)->invalidateCalendarCache($bookedLesson->instructor_id, $date);

        ($this->notifyInstructor)($bookedLesson, $actor);

        return $bookedLesson;
    }

    /**
     * Shrink a slot longer than a lesson to the lesson's 2 hours and keep the
     * rest of it free. Leaves a 2-hour slot as it is.
     */
    protected function keepLeftoverTimeFree(CalendarItem $slot, string $lessonEndTime): void
    {
        $slotEndTime = Carbon::parse($slot->end_time)->format('H:i');

        if (Carbon::parse($slotEndTime)->lessThanOrEqualTo(Carbon::parse($lessonEndTime))) {
            return;
        }

        $travelItem = $slot->travelItem;
        $travelEndTime = $travelItem ? Carbon::parse($travelItem->end_time)->format('H:i') : null;
        $travelMinutes = $travelItem
            ? (int) Carbon::parse($travelItem->start_time)->diffInMinutes(Carbon::parse($travelItem->end_time))
            : 0;

        $slot->update(['end_time' => $lessonEndTime]);

        $travelItem?->update([
            'start_time' => $lessonEndTime,
            'end_time' => Carbon::parse($lessonEndTime)->addMinutes($travelMinutes)->format('H:i'),
        ]);

        $leftoverStartTime = Carbon::parse($lessonEndTime)->addMinutes($travelMinutes)->format('H:i');

        if (LessonLength::isTooShort($leftoverStartTime, $slotEndTime)) {
            return;
        }

        $leftover = CalendarItem::create([
            'calendar_id' => $slot->calendar_id,
            'start_time' => $leftoverStartTime,
            'end_time' => $slotEndTime,
            'is_available' => true,
            'status' => null,
            'item_type' => $slot->item_type ?? CalendarItemType::Slot,
            'travel_time_minutes' => $slot->travel_time_minutes,
            'notes' => $slot->notes,
            'recurrence_pattern' => $slot->recurrence_pattern,
            'recurrence_end_date' => $slot->recurrence_end_date,
            'recurrence_group_id' => $slot->recurrence_group_id,
        ]);

        if ($travelMinutes > 0 && $travelEndTime) {
            CalendarItem::create([
                'calendar_id' => $slot->calendar_id,
                'start_time' => $slotEndTime,
                'end_time' => $travelEndTime,
                'is_available' => false,
                'item_type' => CalendarItemType::Travel,
                'parent_item_id' => $leftover->id,
                'status' => null,
                'notes' => null,
                'unavailability_reason' => 'Travel time',
            ]);
        }
    }
}
