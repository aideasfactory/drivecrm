<?php

declare(strict_types=1);

namespace App\Actions\Calendar;

use App\Actions\Instructor\DeleteCalendarItemAction;
use App\Actions\LearnerCredit\ReleaseReservedCreditAction;
use App\Actions\LearnerCredit\RestoreCreditForCancelledLessonsAction;
use App\Actions\Shared\Note\CreateNoteAction;
use App\Actions\Student\Lesson\RecalculateStudentLessonNumbersAction;
use App\Actions\Student\RevokeTestPassGuaranteeAction;
use App\Enums\CreditActorSource;
use App\Enums\LessonCancellationOutcome;
use App\Enums\LessonCancellationReason;
use App\Enums\LessonPaymentMethod;
use App\Enums\LessonStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\CalendarItem;
use App\Models\Instructor;
use App\Models\Lesson;
use App\Models\LessonPayment;
use App\Models\Order;
use App\Models\User;
use App\Notifications\BookingCancelledNotification;
use App\Notifications\CancelledPaidLessonsReviewNotification;
use App\Services\InstructorCalendarService;
use App\Services\OrderService;
use App\Services\StripeService;
use App\Support\BookingPayments;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Throwable;

class CancelBookingAction
{
    /**
     * Shown when an admin tries to delete a lesson with Stripe money tied to it.
     */
    public const STRIPE_MONEY_MESSAGE = 'This lesson has a Stripe payment or instructor payout attached, so it can\'t be deleted. Refund the pupil or reverse the instructor transfer in Stripe first.';

    public function __construct(
        protected ReopenCancelledLessonSlotAction $reopenCancelledLessonSlot,
        protected CreateNoteAction $createNote,
        protected RecalculateStudentLessonNumbersAction $recalculateStudentLessonNumbers,
        protected RevokeTestPassGuaranteeAction $revokeTestPassGuarantee,
        protected StripeService $stripeService,
        protected DeleteCalendarItemAction $deleteCalendarItem,
        protected ReleaseReservedCreditAction $releaseReservedCredit,
        protected RestoreCreditForCancelledLessonsAction $restoreCreditForCancelledLessons,
    ) {}

    /**
     * Cancel the booking attached to a calendar item. The lesson(s) are marked
     * cancelled (kept for history) and taken out of the diary, while their
     * slots go back to open availability so the instructor can offer them to
     * other pupils. Future weekly invoices stop automatically because the
     * invoice sender skips cancelled lessons.
     *
     * Paid lessons are never refunded or paid out here, however late the
     * cancellation. Head Office is emailed the reason, who cancelled and the
     * notice given, and decides by hand whether to refund the pupil or pay the
     * instructor. Every cancelled lesson is noted on the instructor's profile
     * as Cancelled/Refund review or Cancelled/Unpaid.
     *
     * Gift credit (GV-15): the credit-paid part of a paid lesson cancelled
     * with at least the late-cancellation notice goes back to the learner's
     * balance automatically; Head Office still reviews the lesson and any
     * card-paid part. Credit set aside for a booking still awaiting payment
     * is released.
     *
     * A booking still awaiting its first payment is always cancelled as a
     * whole (its price covers every lesson), and its Stripe Checkout session
     * is closed first so it can no longer be paid. Open weekly invoices for
     * the cancelled lessons are voided. If Stripe cannot do either, nothing is
     * cancelled.
     *
     * @param  string|null  $details  Free-text details; required by the caller when the reason needs them.
     * @param  bool  $applyToFutureInOrder  When true, also cancel every future un-signed-off lesson in the same order. Ignored for a booking awaiting its first payment.
     * @return array{cancelled_count: int, refund_required_count: int, payout_count: int} `payout_count` is always 0 (kept for API clients).
     */
    public function __invoke(
        CalendarItem $item,
        LessonCancellationReason $reasonCode,
        ?string $details,
        bool $applyToFutureInOrder,
        User $actor,
    ): array {
        $item->loadMissing(['calendar', 'lessons.order.student.user', 'lessons.lessonPayment', 'lessons.payout']);

        $anchorLesson = $item->lessons->first();

        if (! $anchorLesson) {
            throw new RuntimeException('Calendar item has no lesson — nothing to cancel.');
        }

        if ($this->isProtected($anchorLesson)) {
            throw new RuntimeException('This lesson is completed or already paid out and cannot be cancelled.');
        }

        $order = $anchorLesson->order;
        $instructor = $item->calendar->instructor;

        $isUnpaidBooking = $order?->isPending() === true && ! $order->isImported();

        $cancelSet = $isUnpaidBooking
            ? $this->buildWholeOrderCancelSet($order)
            : $this->buildCancelSet($anchorLesson, $applyToFutureInOrder);

        // Stripe first: nothing is cancelled unless the lessons can no longer be paid for.
        if ($isUnpaidBooking) {
            $this->closeUnpaidCheckout($order);
        }

        $voidedPayments = $this->stopOpenInvoices($cancelSet);

        try {
            return $this->cancelLessons($cancelSet, $order, $instructor, $reasonCode, $details, $actor, $isUnpaidBooking);
        } catch (Throwable $e) {
            // The lessons stay booked, so their invoices must be issued again.
            $this->forgetVoidedInvoices($voidedPayments);

            throw $e;
        }
    }

    /**
     * Cancel a banked lesson (kept in its booking to rebook later, so it has no
     * diary slot) the same way as a booked one: a paid lesson goes to Head
     * Office for review, an unpaid one is simply cancelled. Its invoice was
     * voided when it was banked; any open one is still stopped first. No
     * actor when the system cancels it (`lessons:expire-banked`).
     *
     * @return array{cancelled_count: int, refund_required_count: int, payout_count: int}
     */
    public function cancelBankedLesson(
        Lesson $lesson,
        LessonCancellationReason $reasonCode,
        ?string $details,
        ?User $actor,
    ): array {
        $lesson->loadMissing(['order.student.user', 'order.instructor', 'lessonPayment', 'payout']);

        if (! $lesson->isBanked()) {
            throw new RuntimeException('This lesson is not waiting to be rebooked.');
        }

        if ($this->isProtected($lesson)) {
            throw new RuntimeException('This lesson is completed or already paid out and cannot be cancelled.');
        }

        $cancelSet = new Collection([$lesson]);

        $voidedPayments = $this->stopOpenInvoices($cancelSet);

        try {
            return $this->cancelLessons($cancelSet, $lesson->order, $lesson->order?->instructor, $reasonCode, $details, $actor, false);
        } catch (Throwable $e) {
            $this->forgetVoidedInvoices($voidedPayments);

            throw $e;
        }
    }

    /**
     * Admin only: delete a lesson that was signed off, or whose time has
     * passed, because it never took place. It is cancelled like any other
     * lesson (kept for history, Head Office emailed when it was paid), but its
     * past diary slot is removed rather than reopened as free time, the pupil
     * is not sent a "cancelled" email, and a booking with signed-off lessons
     * is never marked cancelled (it is completed once nothing is left open).
     * The owner who deleted it is stored in `lessons.cancelled_by_user_id`.
     *
     * Refused whenever Stripe money is tied to the lesson (see
     * hasStripeMoney()): Head Office must refund the pupil or reverse the
     * instructor transfer in Stripe first. Only lessons with no Stripe money get
     * through: unpaid ones (an open invoice is voided, as on any cancel) and
     * cash, alternative-method or imported ones. Nothing is refunded here.
     *
     * @return array{cancelled_count: int, refund_required_count: int, payout_count: int}
     */
    public function deleteSignedOffLesson(
        Lesson $lesson,
        LessonCancellationReason $reasonCode,
        ?string $details,
        User $actor,
    ): array {
        $lesson->loadMissing(['calendarItem.calendar', 'order.student.user', 'order.instructor', 'lessonPayment', 'payout']);

        if ($lesson->status === LessonStatus::CANCELLED) {
            throw new RuntimeException('This lesson is already cancelled.');
        }

        if ($lesson->isBanked()) {
            throw new RuntimeException('This lesson is waiting to be rebooked. Cancel it from the rebook sheet instead.');
        }

        if ($lesson->status !== LessonStatus::COMPLETED && ! $lesson->hasStarted()) {
            throw new RuntimeException("This lesson hasn't happened yet. Cancel it from the diary instead.");
        }

        if ($this->hasStripeMoney($lesson)) {
            throw new RuntimeException(self::STRIPE_MONEY_MESSAGE);
        }

        $cancelSet = new Collection([$lesson]);

        $voidedPayments = $this->stopOpenInvoices($cancelSet);

        // The invoice may have been paid just before it could be voided.
        if ($this->hasStripeMoney($lesson)) {
            throw new RuntimeException(self::STRIPE_MONEY_MESSAGE);
        }

        try {
            return $this->cancelLessons($cancelSet, $lesson->order, $lesson->order?->instructor, $reasonCode, $details, $actor, false, true);
        } catch (Throwable $e) {
            $this->forgetVoidedInvoices($voidedPayments);

            throw $e;
        }
    }

    /**
     * True when Stripe money is tied to the lesson: an instructor payout in any
     * state (pending, paid or failed), or a card payment that was taken (paid or
     * since refunded), including an upfront card booking with no per-lesson
     * payment row. Cash, imported and alternative-method lessons never move
     * money through Stripe. An open, unpaid invoice is not money taken.
     */
    protected function hasStripeMoney(Lesson $lesson): bool
    {
        if ($lesson->payout !== null) {
            return true;
        }

        $order = $lesson->order;

        if ($order?->isCash() || $order?->isImported()) {
            return false;
        }

        $payment = $lesson->lessonPayment;

        if ($payment === null) {
            return $order?->isUpfront() === true;
        }

        if ($payment->payment_method === LessonPaymentMethod::ALTERNATIVE) {
            return false;
        }

        return $payment->isPaid() || $payment->isRefunded();
    }

    /**
     * Cancel the lessons once nothing can be paid for them any more.
     *
     * @param  Collection<int, Lesson>  $cancelSet
     * @param  bool  $deletedByAdmin  Past lessons removed by an admin: their diary slots are deleted instead of reopened, and see deleteSignedOffLesson().
     * @return array{cancelled_count: int, refund_required_count: int, payout_count: int}
     */
    protected function cancelLessons(
        Collection $cancelSet,
        ?Order $order,
        ?Instructor $instructor,
        LessonCancellationReason $reasonCode,
        ?string $details,
        ?User $actor,
        bool $isUnpaidBooking,
        bool $deletedByAdmin = false,
    ): array {
        /** @var Collection<int, LessonCancellationOutcome> $outcomes */
        $outcomes = $cancelSet->mapWithKeys(fn (Lesson $lesson): array => [
            $lesson->id => $this->outcomeFor($lesson),
        ]);

        $refundLessons = $cancelSet->filter(fn (Lesson $lesson): bool => $outcomes[$lesson->id] === LessonCancellationOutcome::Refunded)->values();

        // Notice is measured now, before the lessons change, for Head Office.
        $hoursNotice = $refundLessons->mapWithKeys(fn (Lesson $lesson): array => [$lesson->id => $lesson->hoursNotice()])->all();

        $details = trim((string) $details) === '' ? null : trim((string) $details);
        $reasonText = $reasonCode->describe($details);

        $affectedDates = collect();
        $creditRestored = [];

        DB::transaction(function () use ($cancelSet, $reasonCode, $details, $affectedDates, $isUnpaidBooking, $order, $deletedByAdmin, $actor, $refundLessons, $hoursNotice, $reasonText, &$creditRestored): void {
            if ($isUnpaidBooking) {
                $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->first();

                if (! $lockedOrder?->isPending()) {
                    throw new RuntimeException('Payment for this booking has just come through. Refresh and cancel again to refund it.');
                }

                ($this->releaseReservedCredit)($lockedOrder, 'Booking cancelled before payment', $actor ? CreditActorSource::Staff : CreditActorSource::System, $actor);
            }

            if (! $deletedByAdmin && $order?->usesCredit()) {
                $creditRestored = $this->restoreCreditForTimelyCancellations($order, $refundLessons, $hoursNotice, $reasonText, $actor);
            }

            foreach ($cancelSet as $lesson) {
                $wasProvisional = $lesson->isProvisional();

                $lesson->status = LessonStatus::CANCELLED;
                $lesson->cancellation_reason = $details;
                $lesson->cancellation_reason_code = $reasonCode;
                $lesson->cancelled_at = now();
                $lesson->provisional_at = null;

                if ($deletedByAdmin) {
                    $lesson->cancelled_by_user_id = $actor?->id;
                }

                $calendarItem = $lesson->calendarItem;

                // Detach the lesson first so the slot can be reopened while the
                // cancelled lesson is retained for history.
                $lesson->calendar_item_id = null;
                $lesson->save();

                if ($calendarItem) {
                    $affectedDates->push($calendarItem->calendar?->date?->format('Y-m-d'));

                    if ($deletedByAdmin) {
                        if (! $calendarItem->lessons()->exists()) {
                            ($this->deleteCalendarItem)($calendarItem);
                        }
                    } elseif ($wasProvisional && $calendarItem->created_by_hold === true) {
                        // A provisional lesson's own slot sits on top of whatever it
                        // clashed with, so it is removed rather than offered as free time.
                        $calendarItem->travelItem?->delete();
                        $calendarItem->delete();
                    } else {
                        ($this->reopenCancelledLessonSlot)($calendarItem, $lesson->order?->source === OrderSource::IMPORTED);
                    }
                }
            }
        });

        $orderCancelled = $this->cancelOrderIfFullyCancelled($order, $deletedByAdmin);

        $guaranteeRemoved = $this->removeRefundedGuarantee($order, $refundLessons, $orderCancelled);

        // Cancelled lessons leave a gap in the student's sequence — renumber the
        // remaining open lessons so numbers stay contiguous and chronological.
        if ($order?->student_id) {
            ($this->recalculateStudentLessonNumbers)($order->student_id);
        }

        $this->invalidateCalendarCache($instructor?->id, $affectedDates);

        $this->noteOutcomesOnInstructor($instructor, $cancelSet, $outcomes, $order, $reasonText);

        $this->sendNotifications($cancelSet, $refundLessons, $order, $reasonCode, $details, $hoursNotice, $orderCancelled, $actor, $guaranteeRemoved, $deletedByAdmin, $creditRestored);

        return [
            'cancelled_count' => $cancelSet->count(),
            'refund_required_count' => $refundLessons->count(),
            'payout_count' => 0,
        ];
    }

    /**
     * Restore the credit-paid part of paid lessons cancelled with at least the
     * late-cancellation notice (GV-15). Late cancellations keep their credit
     * spent and are left to Head Office, like card payments.
     *
     * @param  Collection<int, Lesson>  $refundLessons
     * @param  array<int, int|null>  $hoursNotice
     * @return array<int, int> lesson id => credit restored in pence
     */
    protected function restoreCreditForTimelyCancellations(Order $order, Collection $refundLessons, array $hoursNotice, string $reasonText, ?User $actor): array
    {
        $timely = $refundLessons->filter(function (Lesson $lesson) use ($hoursNotice): bool {
            $notice = $hoursNotice[$lesson->id] ?? null;

            return $notice !== null && $notice >= BookingPayments::lateCancellationHours();
        })->values();

        if ($timely->isEmpty()) {
            return [];
        }

        $restored = ($this->restoreCreditForCancelledLessons)($order, $timely, "Lesson cancelled with enough notice: {$reasonText}", $actor);

        if ($restored !== [] && $order->student) {
            $order->student->logActivity(
                'Gift credit of £'.number_format(array_sum($restored) / 100, 2).' returned to the balance after a cancellation',
                'payment',
                ['type' => 'learner_credit_restored', 'order_id' => $order->id, 'lessons' => $restored],
                'Gift credit returned after cancellation'
            );
        }

        return $restored;
    }

    /**
     * Paid lessons go to Head Office for review; unpaid lessons have nothing
     * to refund or pay out.
     */
    protected function outcomeFor(Lesson $lesson): LessonCancellationOutcome
    {
        return $this->wasPaid($lesson)
            ? LessonCancellationOutcome::Refunded
            : LessonCancellationOutcome::Unpaid;
    }

    /**
     * Record each cancelled lesson on the instructor's profile as a note
     * starting Cancelled/Refund review or Cancelled/Unpaid.
     *
     * @param  Collection<int, Lesson>  $cancelSet
     * @param  Collection<int, LessonCancellationOutcome>  $outcomes
     */
    protected function noteOutcomesOnInstructor(
        ?Instructor $instructor,
        Collection $cancelSet,
        Collection $outcomes,
        ?Order $order,
        string $reason,
    ): void {
        if (! $instructor) {
            return;
        }

        $student = $order?->student;
        $studentName = $student ? trim($student->first_name.' '.$student->surname) : 'Unknown pupil';

        foreach ($cancelSet as $lesson) {
            $date = $lesson->date?->format('D j M Y') ?? 'unknown date';
            $time = ($lesson->start_time && $lesson->end_time)
                ? ' '.$lesson->start_time->format('H:i').'–'.$lesson->end_time->format('H:i')
                : '';

            $signedOff = $lesson->completed_at ? ' Lesson had been signed off.' : '';

            ($this->createNote)(
                $instructor,
                "{$outcomes[$lesson->id]->noteLabel()} — {$studentName}, {$date}{$time} (booking #{$order?->id}). Reason: {$reason}{$signedOff}",
            );
        }
    }

    /**
     * Build the set of lessons to cancel: the anchor plus, optionally, every
     * future un-signed-off sibling in the same order (same filter the bulk
     * reschedule uses).
     *
     * @return Collection<int, Lesson>
     */
    protected function buildCancelSet(Lesson $anchorLesson, bool $applyToFutureInOrder): Collection
    {
        $set = new Collection([$anchorLesson]);

        if (! $applyToFutureInOrder || ! $anchorLesson->order_id) {
            return $set;
        }

        $futureSiblings = Lesson::query()
            ->where('order_id', $anchorLesson->order_id)
            ->where('instructor_id', $anchorLesson->instructor_id)
            ->where('id', '!=', $anchorLesson->id)
            ->where('date', '>', $anchorLesson->date->format('Y-m-d'))
            ->whereNotIn('status', [LessonStatus::COMPLETED, LessonStatus::CANCELLED])
            ->whereDoesntHave('payout')
            ->with(['calendarItem.calendar', 'lessonPayment', 'order'])
            ->orderBy('date')
            ->orderBy('start_time')
            ->get();

        return $set->merge($futureSiblings);
    }

    /**
     * Every open lesson in an order, for cancelling a booking as a whole.
     *
     * @return Collection<int, Lesson>
     */
    protected function buildWholeOrderCancelSet(Order $order): Collection
    {
        return Lesson::query()
            ->where('order_id', $order->id)
            ->whereNotIn('status', [LessonStatus::COMPLETED, LessonStatus::CANCELLED])
            ->whereDoesntHave('payout')
            ->with(['calendarItem.calendar', 'lessonPayment', 'order'])
            ->orderBy('date')
            ->orderBy('start_time')
            ->get();
    }

    /**
     * Close the Stripe Checkout session of a booking awaiting its first
     * payment. Refuses the cancellation when the payment has just landed (the
     * booking is confirmed instead) or Stripe cannot close the session.
     */
    protected function closeUnpaidCheckout(Order $order): void
    {
        // Resolved here: OrderService depends on InstructorService, which depends on this action.
        $result = app(OrderService::class)->closeCheckoutForCancellation($order);

        if ($result === 'paid') {
            throw new RuntimeException('Payment for this booking has just come through. Refresh and cancel again to refund it.');
        }

        if ($result === 'failed') {
            throw new RuntimeException("We couldn't close the payment page for this booking. Please try again in a minute.");
        }
    }

    /**
     * Void the open Stripe invoice of every unpaid lesson being cancelled so it
     * can no longer be paid. An invoice found already paid (its webhook not yet
     * arrived) is recorded as paid here, so the lesson is refunded or paid out
     * like any other paid lesson. If an invoice cannot be voided, the invoices
     * voided so far are forgotten and the cancellation is refused.
     *
     * @param  Collection<int, Lesson>  $cancelSet
     * @return Collection<int, LessonPayment> The payments whose invoices were voided.
     */
    protected function stopOpenInvoices(Collection $cancelSet): Collection
    {
        $voidedPayments = collect();

        foreach ($cancelSet as $lesson) {
            $payment = $lesson->lessonPayment;

            if (! $payment || $payment->status !== PaymentStatus::DUE || ! $payment->stripe_invoice_id) {
                continue;
            }

            $result = $this->stripeService->voidInvoice($payment->stripe_invoice_id);

            if ($result['status'] === 'voided') {
                $voidedPayments->push($payment);

                continue;
            }

            if ($result['status'] === 'paid') {
                $payment->update([
                    'status' => PaymentStatus::PAID,
                    'stripe_charge_id' => $result['charge_id'] ?? $payment->stripe_charge_id,
                    'paid_at' => now(),
                ]);

                Log::info('Invoice found paid while cancelling its lesson — treating the lesson as paid', [
                    'lesson_id' => $lesson->id,
                    'lesson_payment_id' => $payment->id,
                    'stripe_invoice_id' => $payment->stripe_invoice_id,
                ]);

                continue;
            }

            $this->forgetVoidedInvoices($voidedPayments);

            throw new RuntimeException("We couldn't cancel the payment request for the lesson on {$lesson->date?->format('j M Y')}. Please try again in a minute.");
        }

        return $voidedPayments;
    }

    /**
     * Drop the voided invoice ids of lessons that were not cancelled after
     * all, so the invoice sender issues them fresh invoices.
     *
     * @param  Collection<int, LessonPayment>  $voidedPayments
     */
    protected function forgetVoidedInvoices(Collection $voidedPayments): void
    {
        $voidedPayments
            ->reject(fn (LessonPayment $payment): bool => $payment->lesson()->where('status', LessonStatus::CANCELLED)->exists())
            ->each(fn (LessonPayment $payment) => $payment->update(['stripe_invoice_id' => null]));
    }

    /**
     * A lesson is protected from cancellation once it is completed or has a
     * payout (already signed-off / the instructor has been compensated).
     */
    protected function isProtected(Lesson $lesson): bool
    {
        return $lesson->status === LessonStatus::COMPLETED || $lesson->payout !== null;
    }

    /**
     * Whether a lesson had been paid for — an upfront order that has been
     * confirmed (lesson is no longer a draft), or a weekly lesson whose
     * per-lesson payment is marked paid.
     */
    protected function wasPaid(Lesson $lesson): bool
    {
        if ($lesson->lessonPayment) {
            return $lesson->lessonPayment->isPaid();
        }

        return $lesson->order?->isUpfront() === true && ! $lesson->isDraft();
    }

    /**
     * If every non-completed lesson in the order is now cancelled, mark the
     * order itself cancelled.
     *
     * When an admin deleted a lesson that never took place, a booking that
     * still has signed-off lessons is not cancelled (that would also remove
     * its Pass Your Test Guarantee): it is marked completed instead.
     */
    protected function cancelOrderIfFullyCancelled(?Order $order, bool $deletedByAdmin = false): bool
    {
        if (! $order) {
            return false;
        }

        $hasOpenLessons = Lesson::query()
            ->where('order_id', $order->id)
            ->whereNotIn('status', [LessonStatus::CANCELLED, LessonStatus::COMPLETED])
            ->exists();

        if ($hasOpenLessons || $order->isClosed()) {
            return false;
        }

        if ($deletedByAdmin && $order->lessons()->where('status', LessonStatus::COMPLETED)->exists()) {
            if ($order->isActive()) {
                $order->status = OrderStatus::COMPLETED;
                $order->save();
            }

            return false;
        }

        $order->status = OrderStatus::CANCELLED;
        $order->save();

        return true;
    }

    /**
     * @param  Collection<int, string|null>  $affectedDates
     */
    protected function invalidateCalendarCache(?int $instructorId, Collection $affectedDates): void
    {
        if (! $instructorId) {
            return;
        }

        $calendarService = app(InstructorCalendarService::class);

        foreach ($affectedDates->filter()->unique() as $date) {
            $calendarService->invalidateCalendarCache($instructorId, $date);
        }
    }

    /**
     * A cancellation refunds the Pass Your Test Guarantee, so the pupil loses it
     * when a refunded lesson carried the guarantee charge, or when the
     * whole order is now cancelled (this also covers a guarantee included free).
     *
     * @param  Collection<int, Lesson>  $refundLessons
     */
    protected function removeRefundedGuarantee(?Order $order, Collection $refundLessons, bool $orderCancelled): bool
    {
        if (! $order?->includes_test_pass_guarantee) {
            return false;
        }

        $refundsGuaranteeCharge = $refundLessons->contains(
            fn (Lesson $lesson): bool => $lesson->paymentBreakdown()['test_pass_guarantee_pence'] > 0
        );

        if (! $orderCancelled && ! $refundsGuaranteeCharge) {
            return false;
        }

        return ($this->revokeTestPassGuarantee)($order);
    }

    /**
     * Email the student, unless an admin deleted a past lesson that never took
     * place (Head Office contacts the pupil instead). Email Head Office only
     * when paid lessons were cancelled, so they can review them by hand.
     *
     * @param  Collection<int, Lesson>  $cancelSet
     * @param  Collection<int, Lesson>  $refundLessons  Paid lessons for Head Office to review.
     * @param  array<int, int|null>  $hoursNotice
     */
    protected function sendNotifications(
        Collection $cancelSet,
        Collection $refundLessons,
        ?Order $order,
        LessonCancellationReason $reasonCode,
        ?string $details,
        array $hoursNotice,
        bool $orderCancelled,
        ?User $actor,
        bool $guaranteeRemoved = false,
        bool $deletedByAdmin = false,
        array $creditRestored = [],
    ): void {
        $student = $order?->student;
        $instructor = $order?->instructor;
        $refundRequired = $refundLessons->isNotEmpty();
        $reason = $reasonCode->describe($details);

        if ($student?->user) {
            if (! $deletedByAdmin) {
                $student->user->notify(new BookingCancelledNotification(
                    $student,
                    $instructor,
                    $cancelSet,
                    $reason,
                    $refundRequired,
                ));
            }

            $student->logActivity(
                ($deletedByAdmin ? 'Admin deleted' : 'Cancelled')." {$cancelSet->count()} lesson(s) in booking #{$order?->id}: {$reason}",
                'notification',
                [
                    'order_id' => $order?->id,
                    'cancelled_lesson_ids' => $cancelSet->pluck('id')->all(),
                    'refund_required' => $refundRequired,
                    'reason_code' => $reasonCode->value,
                    'head_office_review_lesson_ids' => $refundLessons->pluck('id')->all(),
                    'order_cancelled' => $orderCancelled,
                    'cancelled_by_user_id' => $actor?->id,
                    'deleted_by_admin' => $deletedByAdmin,
                ],
                ($deletedByAdmin ? 'Admin deleted' : 'Cancelled')." {$cancelSet->count()} lesson(s): {$reason}",
            );
        }

        if ($refundRequired && config('mail.head_office_address')) {
            Notification::route('mail', config('mail.head_office_address'))
                ->notify(new CancelledPaidLessonsReviewNotification(
                    $student,
                    $instructor,
                    $order,
                    $refundLessons,
                    $reasonCode,
                    $details,
                    $hoursNotice,
                    $actor?->name ?? 'System',
                    $guaranteeRemoved,
                    $deletedByAdmin,
                    $creditRestored,
                ));
        }
    }
}
