<?php

declare(strict_types=1);

namespace App\Actions\Instructor;

use App\Enums\CalendarItemStatus;
use App\Enums\LessonStatus;
use App\Models\Instructor;
use App\Support\AlternativePayments;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class GetInstructorCalendarAction
{
    /**
     * Get instructor's calendar with all calendar items for specified date range.
     *
     * @param  Instructor  $instructor  The instructor
     * @param  Carbon|null  $startDate  Start date (defaults to current week start)
     * @param  Carbon|null  $endDate  End date (defaults to current week end)
     * @return Collection Collection of calendar dates with their items
     */
    public function __invoke(
        Instructor $instructor,
        ?Carbon $startDate = null,
        ?Carbon $endDate = null
    ): Collection {
        // Default to current week if no dates provided
        $startDate = $startDate ?? Carbon::now()->startOfWeek();
        $endDate = $endDate ?? Carbon::now()->endOfWeek();

        // Get all calendars for instructor within date range with their items
        $calendars = $instructor->calendars()
            ->whereBetween('date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->with(['items' => function ($query) {
                $query->orderBy('start_time');
            }, 'items.lessons.order.student', 'items.lessons.order.lessons.payout', 'items.lessons.payout', 'items.lessons.lessonPayment', 'items.lessons.reflectiveLog', 'items.slotOffer'])
            ->orderBy('date')
            ->get();

        // Format the response for frontend consumption
        return $calendars->map(function ($calendar) {
            return [
                'id' => $calendar->id,
                'date' => $calendar->date->format('Y-m-d'),
                'items' => $calendar->items->map(function ($item) use ($calendar) {
                    $studentName = null;
                    $studentId = null;
                    $isPaid = null;
                    $lesson = null;

                    // Booked, completed, draft (upfront, awaiting payment) and reserved (weekly) all
                    // carry a linked lesson/order from creation. They form one "active booking" family:
                    // each surfaces the booking-context fields (lesson id, order id, future-sibling count,
                    // payment) so the schedule's move / cancel "this one or all forward?" prompt behaves
                    // identically across every booking status. As in the API's CalendarItemResource, a draft
                    // hold is only named when staff or the instructor made the booking: a learner's own
                    // unpaid checkout stays unnamed until the first payment confirms it.
                    $bookingStatuses = [
                        CalendarItemStatus::BOOKED,
                        CalendarItemStatus::COMPLETED,
                        CalendarItemStatus::DRAFT,
                        CalendarItemStatus::RESERVED,
                    ];

                    if (in_array($item->status, $bookingStatuses, true)) {
                        $lesson = $item->lessons->first();
                        if ($lesson && $lesson->order && $lesson->order->student
                            && ($item->status !== CalendarItemStatus::DRAFT || AlternativePayments::isStaffOrInstructorBooking($lesson->order))) {
                            $student = $lesson->order->student;
                            $studentName = trim($student->first_name.' '.$student->surname);
                            $studentId = $student->id;
                        }
                        if ($lesson) {
                            // Weekly: per-lesson payment status. Upfront: paid once confirmed —
                            // a draft is upfront-but-awaiting-payment, so never paid.
                            // Imported: settled outside the platform, always paid.
                            // Cash: paid to the instructor at the lesson, never blocks sign-off.
                            $isPaid = $lesson->lessonPayment?->isPaid()
                                ?? ($lesson->order?->isImported() === true
                                    || $lesson->order?->isCash() === true
                                    || ($lesson->order?->isUpfront() === true && ! $lesson->isDraft()));
                        }
                    }

                    $lessonId = null;
                    $orderId = null;
                    $futureSiblingsCount = 0;
                    $mileage = null;
                    $amountPence = null;
                    $summary = null;
                    $reflectiveLog = null;

                    if ($lesson) {
                        $lessonId = $lesson->id;
                        $orderId = $lesson->order_id;
                        $mileage = $lesson->mileage;
                        $amountPence = $lesson->amount_pence;
                        $summary = $lesson->summary;

                        if ($lesson->order) {
                            $futureSiblingsCount = $lesson->order->lessons
                                ->filter(fn ($sibling) => $sibling->id !== $lesson->id
                                    && $sibling->date?->gt($lesson->date)
                                    && $sibling->payout === null
                                    && $sibling->status !== LessonStatus::COMPLETED)
                                ->count();
                        }

                        if ($lesson->reflectiveLog) {
                            $reflectiveLog = [
                                'what_i_learned' => $lesson->reflectiveLog->what_i_learned,
                                'what_went_well' => $lesson->reflectiveLog->what_went_well,
                                'what_to_improve' => $lesson->reflectiveLog->what_to_improve,
                                'additional_notes' => $lesson->reflectiveLog->additional_notes,
                            ];
                        }
                    }

                    return [
                        'id' => $item->id,
                        'calendar_id' => $calendar->id,
                        'date' => $calendar->date->format('Y-m-d'),
                        'start_time' => $item->start_time,
                        'end_time' => $item->end_time,
                        'is_available' => $item->is_available,
                        'status' => $item->status?->value ?? 'available',
                        'item_type' => $item->item_type?->value ?? 'slot',
                        'travel_time_minutes' => $item->travel_time_minutes,
                        'parent_item_id' => $item->parent_item_id,
                        'student_id' => $studentId,
                        'student_name' => $studentName,
                        'is_paid' => $isPaid,
                        'is_cash' => $lesson ? $lesson->order?->isCash() === true : null,
                        ...AlternativePayments::lessonFlags($lesson),
                        'is_late_cancellation' => $lesson && $lesson->status !== LessonStatus::COMPLETED
                            ? $lesson->isLateCancellation()
                            : null,
                        // Unpaid booking: cancelling any lesson cancels the whole booking
                        'awaiting_payment' => $lesson
                            ? $lesson->order?->isPending() === true && ! $lesson->order->isImported()
                            : null,
                        // Package week booked onto a time already taken: shown stacked,
                        // marked provisional while the DRIVE team rearranges it
                        'is_provisional' => $lesson?->isProvisional() === true,
                        // Can be kept in its booking to rebook later instead of cancelled
                        'can_bank' => $lesson?->canBeBanked() === true,
                        // Instructors can only reschedule it, not cancel it
                        'booked_by_head_office' => $lesson?->order?->wasBookedByHeadOffice() === true,
                        'package_name' => $lesson?->order?->package_name,
                        'provisional_handled_by' => $lesson?->provisionalHandledBy()?->value,
                        'lesson_id' => $lessonId,
                        'order_id' => $orderId,
                        'future_siblings_count' => $futureSiblingsCount,
                        'mileage' => $mileage,
                        'amount_pence' => $amountPence,
                        'summary' => $summary,
                        'reflective_log' => $reflectiveLog,
                        'notes' => $item->notes,
                        'unavailability_reason' => $item->unavailability_reason,
                        'recurrence_pattern' => $item->recurrence_pattern?->value ?? 'none',
                        'recurrence_end_date' => $item->recurrence_end_date?->format('Y-m-d'),
                        'recurrence_group_id' => $item->recurrence_group_id,
                        'has_open_offer' => $item->slotOffer?->isOpen() ?? false,
                    ];
                }),
            ];
        });
    }
}
