<?php

declare(strict_types=1);

namespace App\Services;

use App\Actions\Payment\ConfirmAlternativePaymentBookingAction;
use App\Actions\Payment\GetConfirmableAlternativePaymentBookingsAction;
use App\Actions\Payment\RecordAlternativeLessonPaymentAction;
use App\Actions\Payment\WaiveAlternativePaymentOrderFeesAction;
use App\Actions\Shared\LogActivityAction;
use App\Enums\CalendarItemStatus;
use App\Enums\PaymentStatus;
use App\Models\Lesson;
use App\Models\Order;
use App\Models\Student;
use App\Models\User;
use App\Support\AlternativePayments;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Alternative payment method: the instructor confirms a pupil (whose
 * alternative payments an owner turned on) pays outside Stripe. Rules live in
 * {@see AlternativePayments}. Stripe is always stopped before anything is
 * recorded, so a pupil can't pay by card for a lesson recorded as paid
 * another way.
 */
class AlternativePaymentService extends BaseService
{
    public function __construct(
        protected OrderService $orderService,
        protected StripeService $stripeService,
        protected InstructorService $instructorService,
        protected ConfirmAlternativePaymentBookingAction $confirmBooking,
        protected RecordAlternativeLessonPaymentAction $recordLessonPayment,
        protected GetConfirmableAlternativePaymentBookingsAction $getConfirmableBookingsAction,
        protected LogActivityAction $logActivity,
        protected WaiveAlternativePaymentOrderFeesAction $waiveOrderFees,
    ) {}

    /**
     * Confirm a weekly or pay-in-full booking still awaiting its first payment
     * as paid by an alternative method. Closes the Stripe Checkout page, then
     * activates the order (pay in full also records every lesson as paid). If
     * the page turns out to have been paid, the booking is confirmed as a card
     * booking instead and nothing else happens.
     *
     * @throws ValidationException When the booking can't be confirmed this way.
     */
    public function confirmBooking(Order $order, User $confirmedBy): Order
    {
        $order->loadMissing('student');

        if (! AlternativePayments::canConfirmBooking($order)) {
            throw ValidationException::withMessages([
                'order' => $this->bookingRefusalMessage($order),
            ]);
        }

        $checkout = $this->orderService->closeCheckoutForCancellation($order);

        if ($checkout === 'paid') {
            throw ValidationException::withMessages([
                'order' => 'The pupil has just paid for this booking by card, so it is already confirmed.',
            ]);
        }

        if ($checkout === 'failed') {
            throw ValidationException::withMessages([
                'order' => "We couldn't close the card payment page for this booking. Please try again in a minute.",
            ]);
        }

        if (! ($this->confirmBooking)($order, $confirmedBy)) {
            throw ValidationException::withMessages([
                'order' => 'This booking is no longer waiting for payment.',
            ]);
        }

        $this->logBookingConfirmed($order, $confirmedBy);

        if ($order->instructor) {
            $this->instructorService->invalidateStudentCache($order->instructor);
        }

        return $order->fresh(['lessons']);
    }

    /**
     * Get an unpaid lesson ready for sign-off by confirming the pupil paid by
     * an alternative method. Voids the lesson's open Stripe invoice first. If
     * the invoice turns out to have been paid, the payment is recorded as a
     * card payment and the sign-off goes ahead as a normal paid lesson.
     *
     * Call before the normal sign-off. Lessons that are already paid, or that
     * can't use the alternative method, are left alone so the normal sign-off
     * guards apply. An unpaid lesson that can use it needs the instructor's
     * confirmation that the pupil paid another way and they accept the risks.
     *
     * @return 'alternative'|'card'|'not_needed'
     *
     * @throws ValidationException When the confirmation is missing or the Stripe invoice can't be stopped.
     */
    public function prepareSignOff(Lesson $lesson, User $confirmedBy, bool $alternativePaymentConfirmed): string
    {
        $lesson->loadMissing(['order.student', 'lessonPayment']);

        if (! AlternativePayments::canSignOffWithAlternativePayment($lesson)) {
            return 'not_needed';
        }

        if (! $alternativePaymentConfirmed) {
            throw ValidationException::withMessages([
                'alternative_payment_confirmed' => "This lesson hasn't been paid by card. To sign it off, confirm the pupil paid you by an alternative method and that you accept the risks.",
            ]);
        }

        $payment = $lesson->lessonPayment;

        if ($payment->stripe_invoice_id) {
            $result = $this->stripeService->voidInvoice($payment->stripe_invoice_id);

            if ($result['status'] === 'paid') {
                $payment->update([
                    'status' => PaymentStatus::PAID,
                    'stripe_charge_id' => $result['charge_id'] ?? $payment->stripe_charge_id,
                    'paid_at' => now(),
                ]);

                Log::info('Invoice found paid at alternative sign-off — signing off as a card-paid lesson', [
                    'lesson_id' => $lesson->id,
                    'lesson_payment_id' => $payment->id,
                    'stripe_invoice_id' => $payment->stripe_invoice_id,
                ]);

                return 'card';
            }

            if ($result['status'] !== 'voided') {
                throw ValidationException::withMessages([
                    'alternative_payment_confirmed' => "We couldn't cancel the pupil's card payment request for this lesson. If they are paying by card right now, wait for it to go through. Otherwise try again in a minute.",
                ]);
            }
        }

        ($this->recordLessonPayment)($payment, $confirmedBy);

        Log::info('Lesson recorded as paid by alternative method', [
            'lesson_id' => $lesson->id,
            'lesson_payment_id' => $payment->id,
            'voided_invoice_id' => $payment->stripe_invoice_id,
            'confirmed_by_user_id' => $confirmedBy->id,
        ]);

        return 'alternative';
    }

    /**
     * Mark an unpaid alternative-payment lesson as paid without signing it off.
     *
     * Never creates, changes or refunds a Stripe charge. If the lesson has an
     * open unpaid Stripe invoice (for example a later weekly lesson where
     * alternative payments are enabled for the pupil), that invoice is voided
     * first; if Stripe reports it was already paid by card, it is recorded as
     * a card payment instead.
     *
     * @return 'alternative'|'card'
     *
     * @throws ValidationException When the lesson cannot be marked paid or an open invoice cannot be voided.
     */
    public function markLessonPaid(Lesson $lesson, User $markedBy): string
    {
        $lesson->loadMissing(['order.student', 'order.instructor', 'lessonPayment', 'calendarItem.travelItem']);

        if (! AlternativePayments::canMarkAsPaid($lesson)) {
            $message = $lesson->lessonPayment?->isPaid()
                ? 'This lesson is already marked as paid.'
                : 'This lesson cannot be marked as paid by an alternative method.';

            throw ValidationException::withMessages([
                'lesson' => $message,
            ]);
        }

        $payment = $lesson->lessonPayment;

        if ($payment->stripe_invoice_id && ! $payment->hasInvoiceCancelled()) {
            $result = $this->stripeService->voidInvoice($payment->stripe_invoice_id);

            if ($result['status'] === 'paid') {
                $payment->update([
                    'status' => PaymentStatus::PAID,
                    'stripe_charge_id' => $result['charge_id'] ?? $payment->stripe_charge_id,
                    'paid_at' => now(),
                ]);

                $this->promoteReservedCalendarItem($lesson);

                Log::info('Invoice found paid when marking alternative lesson paid — recorded as card payment', [
                    'lesson_id' => $lesson->id,
                    'lesson_payment_id' => $payment->id,
                    'stripe_invoice_id' => $payment->stripe_invoice_id,
                ]);

                return 'card';
            }

            if ($result['status'] !== 'voided') {
                throw ValidationException::withMessages([
                    'lesson' => "We couldn't cancel the pupil's card payment request for this lesson. If they are paying by card right now, wait for it to go through. Otherwise try again in a minute.",
                ]);
            }
        }

        ($this->recordLessonPayment)($payment, $markedBy);
        $this->promoteReservedCalendarItem($lesson);
        $this->logLessonMarkedPaid($lesson, $markedBy);

        Log::info('Alternative-payment lesson marked as paid', [
            'lesson_id' => $lesson->id,
            'lesson_payment_id' => $payment->id,
            'marked_by_user_id' => $markedBy->id,
        ]);

        return 'alternative';
    }

    protected function promoteReservedCalendarItem(Lesson $lesson): void
    {
        $calendarItem = $lesson->calendarItem;

        if ($calendarItem && $calendarItem->status === CalendarItemStatus::RESERVED) {
            $calendarItem->update(['status' => CalendarItemStatus::BOOKED]);
            $calendarItem->travelItem?->update(['status' => CalendarItemStatus::BOOKED]);
        }

        if ($lesson->instructor_id && $lesson->date) {
            app(InstructorCalendarService::class)->invalidateCalendarCache(
                $lesson->instructor_id,
                $lesson->date->toDateString()
            );
        }
    }

    protected function logLessonMarkedPaid(Lesson $lesson, User $markedBy): void
    {
        $order = $lesson->order;
        $student = $order?->student;
        $instructor = $order?->instructor;
        $lessonDate = $lesson->date?->format('j M Y') ?? 'unscheduled';
        $metadata = [
            'lesson_id' => $lesson->id,
            'order_id' => $order?->id,
            'alternative_payment' => true,
            'marked_by_user_id' => $markedBy->id,
        ];

        if ($student) {
            ($this->logActivity)(
                $student,
                "Lesson on {$lessonDate} marked as paid by {$markedBy->name} (alternative payment method).",
                'payment',
                $metadata
            );
        }

        if ($instructor) {
            $studentName = trim(($student?->first_name ?? '').' '.($student?->surname ?? ''));

            ($this->logActivity)(
                $instructor,
                "Lesson on {$lessonDate} for {$studentName} marked as paid by {$markedBy->name} (alternative payment method).",
                'payment',
                $metadata
            );
        }
    }

    /**
     * The pupil's bookings still awaiting their first payment that can be
     * confirmed as paid by an alternative method, earliest lesson first.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getConfirmableBookings(Student $student): Collection
    {
        return ($this->getConfirmableBookingsAction)($student);
    }

    /**
     * One-off clean-up: remove the booking and digital fees from pay-in-full
     * orders confirmed as paid by an alternative method before confirmation
     * did this itself. Each order is re-checked under a lock. Nothing is added
     * to pupils' activity logs (pupils can see theirs in the app); every
     * change is written to the application log instead.
     *
     * @return list<array{order_id: int, booking_fee_pence: int, digital_fee_pence: int, total_before_pence: int, total_after_pence: int}>
     */
    public function waiveFeesOnAlternativeOrders(bool $dryRun = false): array
    {
        $changes = [];

        foreach ($this->waiveOrderFees->qualifyingOrders()->lazyById(100) as $order) {
            $change = DB::transaction(function () use ($order, $dryRun): ?array {
                $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->first();

                return $lockedOrder ? ($this->waiveOrderFees)($lockedOrder, $dryRun) : null;
            });

            if (! $change) {
                continue;
            }

            $changes[] = $change;
        }

        if (! $dryRun && $changes !== []) {
            Log::info('Booking fees removed from alternative-payment orders', [
                'orders' => count($changes),
                'changes' => $changes,
            ]);
        }

        return $changes;
    }

    protected function bookingRefusalMessage(Order $order): string
    {
        if (! AlternativePayments::allowedForStudent($order->student)) {
            return 'Alternative payments are not turned on for this pupil. Ask Head Office.';
        }

        if (! $order->isWeekly() && ! $order->isUpfront()) {
            return 'Only pay-as-you-go or pay-in-full bookings can be paid by an alternative method.';
        }

        if (! $order->isPending()) {
            return 'This booking is no longer waiting for payment.';
        }

        return 'The pupil booked this themselves, so it must be paid by card.';
    }

    protected function logBookingConfirmed(Order $order, User $confirmedBy): void
    {
        $student = $order->student;
        $metadata = [
            'order_id' => $order->id,
            'alternative_payment' => true,
            'payment_mode' => $order->payment_mode->value,
            'confirmed_by_user_id' => $confirmedBy->id,
        ];
        $details = "{$order->package_name} ({$order->package_lessons_count} lessons)";

        if ($order->isUpfront()) {
            $details .= ', pay in full: lessons recorded as unpaid until marked paid';
        }

        if ($student) {
            ($this->logActivity)(
                $student,
                "Booking confirmed by {$confirmedBy->name}: pupil paying by an alternative method, risks accepted. {$details}",
                'booking',
                $metadata
            );
        }

        if ($order->instructor) {
            $studentName = trim(($student?->first_name ?? '').' '.($student?->surname ?? ''));

            ($this->logActivity)(
                $order->instructor,
                "Booking confirmed by {$confirmedBy->name}: {$studentName} paying by an alternative method, risks accepted. {$details}",
                'booking',
                $metadata
            );
        }
    }
}
