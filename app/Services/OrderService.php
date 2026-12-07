<?php

declare(strict_types=1);

namespace App\Services;

use App\Actions\Calendar\CloseOpenSlotOffersForItemsAction;
use App\Actions\LearnerCredit\ReserveCreditForOrderAction;
use App\Actions\Onboarding\SendOrderConfirmationEmailAction;
use App\Actions\Package\ResolvePracticalTestPackageAction;
use App\Actions\Payment\ClaimPurchaseEventAction;
use App\Actions\Payment\NotifyInstructorOfLessonPaidAction;
use App\Actions\Payment\SendLessonInvoiceAction;
use App\Actions\Payment\SendPaidInFullPaymentEmailsAction;
use App\Actions\Payment\SendPaymentReceivedEmailsAction;
use App\Actions\Shared\LogActivityAction;
use App\Actions\Student\GrantTestPassGuaranteeAction;
use App\Actions\Student\Order\ConfirmCashOrderAction;
use App\Actions\Student\Order\ConfirmUpfrontPaymentAction;
use App\Actions\Student\Order\ConfirmWeeklyFirstPaymentAction;
use App\Actions\Student\Order\CreateDraftCalendarItemsAction;
use App\Actions\Student\Order\CreateOrderFromApiAction;
use App\Actions\Student\Order\ReleaseUnpaidOrderAction;
use App\Actions\Student\Order\SendCashBookingConfirmationEmailAction;
use App\Actions\Student\Order\SendPaymentLinkEmailAction;
use App\Actions\Student\Order\VerifyCheckoutAction;
use App\Enums\LessonStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMode;
use App\Enums\PaymentStatus;
use App\Exceptions\LearnerCreditException;
use App\Jobs\SyncBookingEnquiryToBirdJob;
use App\Models\CalendarItem;
use App\Models\Enquiry;
use App\Models\Instructor;
use App\Models\LessonPayment;
use App\Models\Order;
use App\Models\Package;
use App\Models\Student;
use App\Models\User;
use App\Notifications\ReleasedOrderPaidNotification;
use App\Support\AlternativePayments;
use App\Support\BookingPayments;
use App\Support\CashBookings;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Stripe\Checkout\Session;
use Throwable;

class OrderService extends BaseService
{
    /** Order name for paid driving tests (shown on the payment link, checkout and emails). */
    public const PRACTICAL_TEST_ORDER_NAME = 'Driving test';

    public function __construct(
        protected CreateDraftCalendarItemsAction $createDraftCalendarItems,
        protected CreateOrderFromApiAction $createOrderFromApi,
        protected VerifyCheckoutAction $verifyCheckout,
        protected SendOrderConfirmationEmailAction $sendConfirmationEmail,
        protected SendPaymentLinkEmailAction $sendPaymentLinkEmail,
        protected StripeService $stripeService,
        protected LogActivityAction $logActivity,
        protected InstructorService $instructorService,
        protected SendLessonInvoiceAction $sendLessonInvoice,
        protected CloseOpenSlotOffersForItemsAction $closeOpenSlotOffersForItems,
        protected PushNotificationService $pushNotificationService,
        protected ConfirmWeeklyFirstPaymentAction $confirmWeeklyFirstPaymentAction,
        protected ReleaseUnpaidOrderAction $releaseUnpaidOrderAction,
        protected GrantTestPassGuaranteeAction $grantTestPassGuarantee,
        protected ConfirmUpfrontPaymentAction $confirmUpfrontPaymentAction,
        protected SendPaymentReceivedEmailsAction $sendPaymentReceivedEmails,
        protected NotifyInstructorOfLessonPaidAction $notifyInstructorOfLessonPaid,
        protected ClaimPurchaseEventAction $claimPurchaseEvent,
        protected ConfirmCashOrderAction $confirmCashOrder,
        protected SendCashBookingConfirmationEmailAction $sendCashBookingConfirmationEmail,
        protected SendPaidInFullPaymentEmailsAction $sendPaidInFullPaymentEmails,
        protected ReserveCreditForOrderAction $reserveCreditForOrder,
    ) {}

    /**
     * Book lessons: create draft calendar items, order and lessons, then take the
     * first payment. Nothing is confirmed until that payment lands.
     *
     * When $returnCheckoutUrl is true (student-initiated mobile bookings), the Stripe
     * checkout URL is returned so the app can open it in an in-app browser, and the
     * slots are held for the short learner window. When false (instructor or admin
     * diary bookings), a payment link is emailed and the slots are held until the
     * first payment is due (48 hours before the first lesson, or 2 hours before
     * it for a short-notice booking).
     *
     * Pay in full charges the whole order; pay weekly charges the first week.
     *
     * Cash (pupils with cash payments turned on, booked by a full-access owner only) takes no
     * payment at all: the order is confirmed straight away with no hold, and
     * the pupil is emailed a cash booking confirmation instead of a link.
     *
     * Gift credit (`$useCredit`, learner app pay-in-full only): the credit is
     * set aside in the same transaction as the booking. When it covers the
     * whole total the booking is confirmed straight away with no card step;
     * otherwise the checkout URL charges only what is left. With
     * `$expectedCreditPence` (the figure the learner was shown) the booking is
     * refused if the credit that would apply has changed.
     *
     * @return array{order: Order, checkout_url?: string|null, paid_by_credit?: bool}
     *
     * @throws LearnerCreditException
     */
    public function bookLessons(
        Student $student,
        Package $package,
        PaymentMode $paymentMode,
        string $firstLessonDate,
        string $startTime,
        string $endTime,
        bool $returnCheckoutUrl = false,
        ?int $anchorCalendarItemId = null,
        ?OrderSource $source = null,
        ?User $bookedBy = null,
        ?string $cashNote = null,
        bool $useCredit = false,
        ?int $expectedCreditPence = null,
    ): array {
        if ($paymentMode === PaymentMode::CASH && ! CashBookings::allowedFor($bookedBy, $student)) {
            throw ValidationException::withMessages([
                'payment_mode' => 'Cash bookings are only for pupils with cash payments turned on, booked by an owner with full access.',
            ]);
        }

        if ($useCredit) {
            $this->ensureCreditAllowed($paymentMode, $returnCheckoutUrl, $source);
        }

        $createBooking = function () use ($student, $package, $paymentMode, $firstLessonDate, $startTime, $endTime, $anchorCalendarItemId, $source, $useCredit, $expectedCreditPence): array {
            $calendarItemIds = ($this->createDraftCalendarItems)(
                $student->instructor_id,
                $firstLessonDate,
                $startTime,
                $endTime,
                $package->lessons_count,
                $anchorCalendarItemId
            );

            $order = ($this->createOrderFromApi)(
                $student,
                $package,
                $paymentMode,
                $firstLessonDate,
                $startTime,
                $endTime,
                $calendarItemIds,
                $source
            );

            if ($useCredit) {
                ($this->reserveCreditForOrder)($order, $expectedCreditPence);
            }

            return [$calendarItemIds, $order];
        };

        [$calendarItemIds, $order] = $useCredit ? DB::transaction($createBooking) : $createBooking();

        $checkoutUrl = null;
        $paidByCredit = false;

        if ($paymentMode === PaymentMode::CASH) {
            $this->confirmCashBooking($order, $student, $bookedBy, $cashNote);
        } elseif ($order->usesCredit() && $order->amountDueByCardPence() === 0) {
            $order->update(['payment_hold_expires_at' => BookingPayments::learnerHoldExpiresAt()]);
            $paidByCredit = $this->confirmUpfrontPayment($order, null);
        } else {
            $order->update([
                'payment_hold_expires_at' => $returnCheckoutUrl
                    ? BookingPayments::learnerHoldExpiresAt()
                    : BookingPayments::instructorHoldExpiresAt($firstLessonDate, $startTime),
            ]);

            if ($returnCheckoutUrl) {
                $checkoutUrl = $this->createCheckoutSession($order, $package, $student, 'mobile_app');
            } else {
                $this->sendPaymentLinkEmail->execute($order, $student, $this->paymentLinkUrl($order, 'instructor_booking'));
            }
        }

        // Invalidate grouped students cache so the instructor sees the new booking immediately
        $this->invalidateStudentCacheForBooking($student->instructor_id);

        ($this->closeOpenSlotOffersForItems)($calendarItemIds);

        return [
            'order' => $order->fresh(['lessons']),
            'checkout_url' => $returnCheckoutUrl ? $checkoutUrl : null,
            'paid_by_credit' => $paidByCredit,
        ];
    }

    /**
     * Gift credit only applies to pay-in-full bookings the learner makes
     * themselves in the app — never weekly payments, and never payment
     * links sent by an instructor or the bookings team.
     *
     * @throws LearnerCreditException
     */
    protected function ensureCreditAllowed(PaymentMode $paymentMode, bool $returnCheckoutUrl, ?OrderSource $source): void
    {
        if ($paymentMode !== PaymentMode::UPFRONT) {
            throw LearnerCreditException::weeklyNotAllowed();
        }

        if (! $returnCheckoutUrl || $source !== OrderSource::LEARNER_APP) {
            throw LearnerCreditException::notSelfService();
        }
    }

    /**
     * Book lessons using a specific open diary slot as the first lesson.
     *
     * @return array{order: Order, checkout_url?: string|null, paid_by_credit?: bool}
     */
    public function bookLessonsFromCalendarItem(
        Student $student,
        Package $package,
        PaymentMode $paymentMode,
        CalendarItem $calendarItem,
        bool $returnCheckoutUrl = false,
        ?OrderSource $source = null,
        ?User $bookedBy = null,
        ?string $cashNote = null,
        bool $useCredit = false,
        ?int $expectedCreditPence = null,
    ): array {
        $calendarItem->loadMissing('calendar');

        if (! $student->instructor_id || $calendarItem->calendar->instructor_id !== $student->instructor_id) {
            throw ValidationException::withMessages([
                'calendar_item_id' => 'This diary slot does not belong to the student\'s instructor.',
            ]);
        }

        if (! $calendarItem->isEmptyAvailability()) {
            throw ValidationException::withMessages([
                'calendar_item_id' => 'This diary slot is no longer available.',
            ]);
        }

        $date = $calendarItem->calendar->date->format('Y-m-d');
        $startTime = Carbon::parse($calendarItem->start_time)->format('H:i');
        $endTime = Carbon::parse($calendarItem->end_time)->format('H:i');

        return $this->bookLessons(
            $student,
            $package,
            $paymentMode,
            $date,
            $startTime,
            $endTime,
            $returnCheckoutUrl,
            $calendarItem->id,
            $source,
            $bookedBy,
            $cashNote,
            $useCredit,
            $expectedCreditPence
        );
    }

    /**
     * Add a paid driving test to the instructor's diary for one of their pupils.
     *
     * The practical test entry is created as usual (1 hour before the test to
     * 30 minutes after it), then booked as a 1-lesson pay-in-full order through
     * the normal instructor-booking path: the lesson sits on the test entry and
     * is flagged `is_practical_test`, the entry is held until the payment is due
     * and the pupil is emailed the usual payment link (lesson price + booking and
     * digital fees). If the hold expires or the test is cancelled, the entry goes
     * back to a plain unpaid test; it never becomes availability. The test pass
     * guarantee is never added to these orders.
     *
     * @param  string  $testStartTime  Test appointment start (H:i)
     * @param  string  $testEndTime  Test appointment end (H:i)
     * @return array{calendar_item: CalendarItem, order: Order}
     *
     * @throws ValidationException
     */
    public function bookPracticalTest(
        Instructor $instructor,
        Student $student,
        string $date,
        string $testStartTime,
        string $testEndTime,
        ?string $notes,
        ?int $packageId,
        ?int $oneOffPricePence,
        ?OrderSource $source = null,
    ): array {
        if ($student->instructor_id !== $instructor->id) {
            throw ValidationException::withMessages([
                'student_id' => 'This pupil is not assigned to this instructor.',
            ]);
        }

        $package = app(ResolvePracticalTestPackageAction::class)($instructor, $packageId, $oneOffPricePence);

        [$calendarItem, $order] = DB::transaction(function () use ($instructor, $student, $date, $testStartTime, $testEndTime, $notes, $package, $source): array {
            $calendarItem = $this->instructorService->addCalendarItem(
                $instructor,
                $date,
                $testStartTime,
                $testEndTime,
                false,
                $notes,
                null,
                null,
                true,
                $student->id
            );

            $order = ($this->createOrderFromApi)(
                $student,
                $package,
                PaymentMode::UPFRONT,
                $date,
                $testStartTime,
                $testEndTime,
                [$calendarItem->id],
                $source,
                true
            );

            $order->update([
                'package_name' => self::PRACTICAL_TEST_ORDER_NAME,
                'payment_hold_expires_at' => BookingPayments::instructorHoldExpiresAt($date, $testStartTime),
            ]);

            return [$calendarItem, $order];
        });

        $this->sendPaymentLinkEmail->execute($order, $student, $this->paymentLinkUrl($order, 'instructor_booking'));

        $this->invalidateStudentCacheForBooking($student->instructor_id);

        return [
            'calendar_item' => $calendarItem->fresh(['calendar']),
            'order' => $order->fresh(['lessons']),
        ];
    }

    /**
     * Confirm a cash booking straight away (no payment to wait for), record who
     * booked it and why, and email the pupil their cash booking confirmation.
     */
    protected function confirmCashBooking(Order $order, Student $student, ?User $bookedBy, ?string $cashNote): void
    {
        ($this->confirmCashOrder)($order);

        $bookedByName = $bookedBy?->name ?? 'head office';
        $note = $cashNote !== null && trim($cashNote) !== '' ? trim($cashNote) : null;
        $details = "{$order->package_name} ({$order->package_lessons_count} lessons, {$order->formatted_package_lesson_price} per lesson in cash)"
            .($note !== null ? ". Note: {$note}" : '');
        $metadata = [
            'order_id' => $order->id,
            'payment_mode' => PaymentMode::CASH->value,
            'booked_by_user_id' => $bookedBy?->id,
            'note' => $note,
        ];

        ($this->logActivity)($student, "Cash order created by {$bookedByName}: {$details}", 'booking', $metadata);

        if ($order->instructor) {
            ($this->logActivity)($order->instructor, "Cash order created by {$bookedByName} for {$student->first_name} {$student->surname}: {$details}", 'booking', $metadata);
        }

        ($this->sendCashBookingConfirmationEmail)($order, $student);
    }

    /**
     * Create a Stripe Checkout session for the order's first payment (the full
     * amount, or the first week for weekly orders).
     */
    protected function createCheckoutSession(Order $order, Package $package, Student $student, string $bookingSource): ?string
    {
        $user = $student->user;

        if (! $user->stripe_customer_id) {
            $customerResult = $this->stripeService->createOrGetCustomer($user);

            if (! $customerResult['success']) {
                Log::error('Failed to create Stripe customer for API order', [
                    'user_id' => $user->id,
                    'order_id' => $order->id,
                    'error' => $customerResult['error'] ?? 'Unknown',
                ]);

                return null;
            }

            $user->stripe_customer_id = $customerResult['customer_id'];
            $user->save();
        }

        // Route Stripe's redirect back to unauthenticated web pages that verify
        // the session and render a human-facing confirmation. The previous API
        // URLs forced the student onto the login page because they were Sanctum
        // protected. The mobile in-app browser can still detect these URLs by
        // path to close the webview after payment if needed.
        $successUrl = route('payment-link.checkout.success', ['order' => $order->id]).'?session_id={CHECKOUT_SESSION_ID}';
        $cancelUrl = route('payment-link.checkout.cancel', ['order' => $order->id, 'source' => $bookingSource]);

        $result = $this->stripeService->createCheckoutSession(
            $order,
            $package,
            $user,
            $order->instructor,
            $successUrl,
            $cancelUrl,
            $bookingSource
        );

        if ($result['success']) {
            $order->stripe_checkout_session_id = $result['session_id'];
            $order->save();

            return $result['url'];
        }

        Log::error('Failed to create Stripe checkout session for API order', [
            'order_id' => $order->id,
            'error' => $result['error'] ?? 'Unknown',
        ]);

        return null;
    }

    /**
     * Re-send the payment-link email for an order still awaiting its first payment.
     *
     * The hold is not extended. Also queues an additive push to the learner,
     * mirroring the weekly payment-reminder behaviour (only when the learner
     * owns their account and has an Expo push token).
     *
     * @return array{email: string}
     *
     * @throws ValidationException When the order is not awaiting payment or no link can be sent.
     */
    public function resendPaymentLink(Order $order, Student $student): array
    {
        return $this->sendPaymentLink($order, $student, 'payment_link_resend');
    }

    /**
     * Email the payment link for an order still awaiting its first payment
     * (the full amount, or the first week for weekly orders).
     *
     * The email links to our own signed page, which opens a Stripe Checkout
     * session when clicked. That lets the link outlive Stripe's 24-hour session
     * limit and stop working the moment the hold runs out.
     *
     * @return array{email: string}
     *
     * @throws ValidationException When the order is not awaiting payment or no link can be sent.
     */
    public function sendPaymentLink(Order $order, Student $student, string $bookingSource, bool $isBookedByStaff = false): array
    {
        $this->ensureOrderAwaitingPayment($order);

        if (! $order->package) {
            throw ValidationException::withMessages([
                'order' => 'The package for this order is no longer available, so a payment link cannot be generated.',
            ]);
        }

        $checkoutUrl = $this->paymentLinkUrl($order, $bookingSource);

        $recipientEmail = $this->sendPaymentLinkEmail->execute($order, $student, $checkoutUrl, $isBookedByStaff);

        if (! $recipientEmail) {
            throw ValidationException::withMessages([
                'order' => 'No email address is on file for this student, so the payment link could not be sent.',
            ]);
        }

        if ($isBookedByStaff && $order->invoice_sent_at === null) {
            $order->invoice_sent_at = now();
            $order->save();
        }

        if (! $isBookedByStaff && $student->owns_account && $student->user?->expo_push_token) {
            $this->pushNotificationService->queueIfHasToken(
                $student->user,
                'Payment link re-sent',
                'Your lesson payment link has been re-sent — tap to pay',
                [
                    'type' => 'payment_link_resent',
                    'order_id' => $order->id,
                    'checkout_url' => $checkoutUrl,
                ],
            );
        }

        return ['email' => $recipientEmail];
    }

    /**
     * Open the Stripe Checkout page behind an emailed payment link.
     *
     * Reuses the order's open session when there is one, otherwise creates a
     * fresh one that expires no later than the hold.
     *
     * @return array{status: 'checkout', url: string}|array{status: 'paid'|'unavailable'|'error', message: string}
     */
    public function openPaymentLinkCheckout(Order $order, string $bookingSource): array
    {
        if ($order->isActive() || $order->status === OrderStatus::COMPLETED) {
            return ['status' => 'paid', 'message' => 'This booking has already been paid for.'];
        }

        if (! $order->isAwaitingFirstPayment()) {
            return ['status' => 'unavailable', 'message' => 'The time to pay for this booking has passed, so the lessons have been released.'];
        }

        $package = $order->package;
        $student = $order->student;

        if (! $package || ! $student) {
            return ['status' => 'unavailable', 'message' => 'This booking can no longer be paid for.'];
        }

        $storedSession = $this->storedCheckoutSessionState($order);

        if ($storedSession['state'] === 'paid') {
            $this->confirmPaidCheckoutSession($order, $order->stripe_checkout_session_id, $storedSession['payment_intent']);

            return ['status' => 'paid', 'message' => 'This booking has already been paid for.'];
        }

        if ($storedSession['state'] === 'processing') {
            return ['status' => 'error', 'message' => 'Your payment is being processed. Please check your email for confirmation before trying again.'];
        }

        if ($storedSession['state'] === 'unknown') {
            return ['status' => 'error', 'message' => "We couldn't open the payment page just now. Please try the link again in a moment."];
        }

        $checkoutUrl = $storedSession['state'] === 'open'
            ? $storedSession['url']
            : $this->createCheckoutSession($order, $package, $student, $bookingSource);

        if (! $checkoutUrl) {
            return ['status' => 'error', 'message' => "We couldn't open the payment page just now. Please try the link again in a moment."];
        }

        return ['status' => 'checkout', 'url' => $checkoutUrl];
    }

    /**
     * Signed link to our payment-link page for an order. It stops working when
     * the order's hold runs out.
     */
    public function paymentLinkUrl(Order $order, string $bookingSource): string
    {
        return URL::temporarySignedRoute(
            'payment-link.pay',
            $order->payment_hold_expires_at ?? now()->addDay(),
            ['order' => $order->id, 'source' => $bookingSource],
        );
    }

    /**
     * Reject orders that are not still awaiting their first payment.
     *
     * @throws ValidationException
     */
    protected function ensureOrderAwaitingPayment(Order $order): void
    {
        if ($order->isImported()) {
            throw ValidationException::withMessages([
                'order' => 'Payment links do not apply to imported orders.',
            ]);
        }

        if ($order->isCash()) {
            throw ValidationException::withMessages([
                'order' => 'This booking is paid in cash to the instructor, so there is no payment link.',
            ]);
        }

        if (! $order->isPending()) {
            $message = match ($order->status) {
                OrderStatus::ACTIVE, OrderStatus::COMPLETED => $order->isWeekly()
                    ? 'This booking is already confirmed. Weekly lesson invoices are sent separately.'
                    : 'This order has already been paid.',
                OrderStatus::CANCELLED => 'This order has been cancelled.',
                OrderStatus::EXPIRED => 'The time to pay for this booking ran out and the lessons were released.',
                default => 'This order is not awaiting payment.',
            };

            throw ValidationException::withMessages(['order' => $message]);
        }

        if ($order->hasPaymentHoldExpired()) {
            // Alternative-payment bookings are not released when the hold passes.
            throw ValidationException::withMessages([
                'order' => AlternativePayments::canConfirmBooking($order)
                    ? 'The time to pay by card has passed. If the pupil is paying another way, confirm the alternative payment.'
                    : 'The time to pay for this booking has passed, so the lessons are being released. Please book again.',
            ]);
        }
    }

    /**
     * The state of the order's stored Stripe Checkout session, so a payment
     * link never opens a second session while the first can still be (or has
     * already been) paid:
     * - `none`: no stored session, or it has expired — a fresh one may be created
     * - `open`: still payable — reuse `url`
     * - `paid`: completed and paid — confirm instead of charging again
     * - `processing`: completed but the payment has not settled yet
     * - `unknown`: Stripe could not be reached — don't create another session
     *
     * @return array{state: 'none'|'open'|'paid'|'processing'|'unknown', url: string|null, payment_intent: string|null}
     */
    protected function storedCheckoutSessionState(Order $order): array
    {
        $state = ['state' => 'none', 'url' => null, 'payment_intent' => null];

        if (! $order->stripe_checkout_session_id) {
            return $state;
        }

        try {
            $session = Session::retrieve($order->stripe_checkout_session_id);
        } catch (\Exception $e) {
            Log::warning('Failed to retrieve existing checkout session for payment link', [
                'order_id' => $order->id,
                'session_id' => $order->stripe_checkout_session_id,
                'error' => $e->getMessage(),
            ]);

            return ['state' => 'unknown'] + $state;
        }

        return match (true) {
            $session->status === 'open' && $session->url => ['state' => 'open', 'url' => $session->url] + $state,
            $session->status === 'complete' && $session->payment_status === 'paid' => ['state' => 'paid', 'payment_intent' => $session->payment_intent ?: null] + $state,
            $session->status === 'complete' => ['state' => 'processing'] + $state,
            default => $state,
        };
    }

    /**
     * The GTM `purchase` dataLayer payload for a paid order, returned only the
     * first time it's asked for so the conversion is reported once.
     *
     * @return array<string, mixed>|null
     */
    public function claimPurchaseEvent(Order $order): ?array
    {
        return ($this->claimPurchaseEvent)($order);
    }

    /**
     * Verify a Stripe Checkout session and activate the order.
     *
     * @return array{verified: bool, order: Order, message: string}
     */
    public function verifyCheckout(Order $order, string $sessionId): array
    {
        if ($order->isWeekly()) {
            return $this->verifyWeeklyCheckout($order, $sessionId);
        }

        $check = ($this->verifyCheckout)($order, $sessionId);

        if ($check['paid_after_release']) {
            $this->reportPaymentForReleasedOrder($order, $sessionId, $check['payment_intent']);

            return ['verified' => false, 'order' => $order, 'message' => $check['message']];
        }

        if (! $check['paid']) {
            return ['verified' => false, 'order' => $order, 'message' => $check['message']];
        }

        $this->confirmUpfrontPayment($order, $check['payment_intent'], null, $sessionId);

        $order->refresh();

        if ($order->isClosed()) {
            return [
                'verified' => false,
                'order' => $order,
                'message' => 'The time to pay for this booking ran out and the lessons were released. Any payment taken will be refunded.',
            ];
        }

        return $order->isActive() || $order->status === OrderStatus::COMPLETED
            ? ['verified' => true, 'order' => $order, 'message' => 'Payment verified. Order is active.']
            : ['verified' => false, 'order' => $order, 'message' => 'This booking could not be confirmed. Please contact us.'];
    }

    /**
     * Verify the Checkout session that took a weekly order's first payment.
     *
     * @return array{verified: bool, order: Order, message: string}
     */
    protected function verifyWeeklyCheckout(Order $order, string $sessionId): array
    {
        if ($order->stripe_checkout_session_id !== $sessionId) {
            return ['verified' => false, 'order' => $order, 'message' => 'Session ID mismatch.'];
        }

        try {
            $session = Session::retrieve($sessionId);
        } catch (\Exception $e) {
            Log::error('Weekly checkout verification failed', [
                'order_id' => $order->id,
                'session_id' => $sessionId,
                'error' => $e->getMessage(),
            ]);

            return ['verified' => false, 'order' => $order, 'message' => 'Failed to verify payment.'];
        }

        if ($session->payment_status !== 'paid') {
            return ['verified' => false, 'order' => $order, 'message' => 'Payment is still processing. Please check back shortly.'];
        }

        $this->confirmWeeklyFirstPayment($order, $session->payment_intent ?: null, $sessionId);

        $order->refresh();

        if ($order->isClosed()) {
            return [
                'verified' => false,
                'order' => $order,
                'message' => 'The time to pay for this booking ran out and the lessons were released. Any payment taken will be refunded.',
            ];
        }

        return $order->isActive()
            ? ['verified' => true, 'order' => $order, 'message' => 'Payment verified. Order is active.']
            : ['verified' => false, 'order' => $order, 'message' => 'This booking could not be confirmed. Please contact us.'];
    }

    /**
     * Record a weekly order's first payment and confirm the booking. Safe to call
     * from both the webhook and the success page — the confirmation email and
     * follow-ups only go out once.
     */
    public function confirmWeeklyFirstPayment(Order $order, ?string $paymentIntentId, ?string $checkoutSessionId = null): bool
    {
        $chargeId = $paymentIntentId
            ? $this->stripeService->getChargeIdForPaymentIntent($paymentIntentId)
            : null;

        if (! ($this->confirmWeeklyFirstPaymentAction)($order, $chargeId)) {
            if ($order->fresh()?->isClosed()) {
                $this->reportPaymentForReleasedOrder($order, $checkoutSessionId, $paymentIntentId ?? $chargeId);
            }

            return false;
        }

        $this->runConfirmationFollowUps($order);
        $this->sendFirstPaymentEmails($order);

        $firstPayment = $order->firstLessonPayment();

        if ($firstPayment) {
            ($this->notifyInstructorOfLessonPaid)(collect([$firstPayment]), $order->student, $order->instructor);
        }

        return true;
    }

    /**
     * Record a pay-in-full payment and confirm the booking. Safe to call from
     * the webhook, the success pages and the app's verify call — only the call
     * that confirms the order sends the confirmation email and follow-ups. A
     * payment for an order that was already released alerts Head Office.
     */
    public function confirmUpfrontPayment(Order $order, ?string $paymentIntentId, ?string $chargeId = null, ?string $checkoutSessionId = null): bool
    {
        $chargeId ??= $paymentIntentId
            ? $this->stripeService->getChargeIdForPaymentIntent($paymentIntentId)
            : null;

        if (! ($this->confirmUpfrontPaymentAction)($order, $paymentIntentId, $chargeId)) {
            $order->refresh();

            if ($order->isClosed()) {
                $this->reportPaymentForReleasedOrder($order, $checkoutSessionId, $paymentIntentId ?? $chargeId);
            } elseif ($chargeId && ! $order->stripe_charge_id) {
                $order->update(['stripe_charge_id' => $chargeId]);
            }

            return false;
        }

        $followUps = function () use ($order): void {
            $this->runConfirmationFollowUps($order);
            $this->sendFirstPaymentEmails($order);

            ($this->notifyInstructorOfLessonPaid)(
                LessonPayment::query()
                    ->whereHas('lesson', fn ($query) => $query->where('order_id', $order->id))
                    ->with('lesson')
                    ->get(),
                $order->student,
                $order->instructor,
            );
        };

        // A fully credit-paid order can be confirmed inside a caller's
        // transaction (accepting a slot offer): hold the side effects until it
        // commits. Runs straight away when no transaction is open.
        if ($paymentIntentId === null && $order->usesCredit()) {
            DB::afterCommit($followUps);
        } else {
            $followUps();
        }

        return true;
    }

    /**
     * Confirm an order from a Stripe Checkout session that has been paid, in
     * whichever payment mode it uses.
     */
    public function confirmPaidCheckoutSession(Order $order, string $checkoutSessionId, ?string $paymentIntentId): bool
    {
        return $order->isWeekly()
            ? $this->confirmWeeklyFirstPayment($order, $paymentIntentId, $checkoutSessionId)
            : $this->confirmUpfrontPayment($order, $paymentIntentId, null, $checkoutSessionId);
    }

    /**
     * Everything that happens once, when a booking is confirmed by its first
     * payment: confirmation email, guarantee, activity log and cache refresh.
     */
    protected function runConfirmationFollowUps(Order $order): void
    {
        $order->loadMissing(['student', 'instructor.user']);

        if ($order->student) {
            $this->sendConfirmationEmail->execute($order, $order->student);
        }

        ($this->grantTestPassGuarantee)($order);

        $this->logBookingConfirmed($order);
        $this->invalidateStudentCacheForBooking($order->instructor_id);
        $this->syncPaidBookingToBird($order);
    }

    /**
     * Mark the learner's Bird contact as paid for bookings made through the
     * /onboarding flow. Must never affect confirming the payment, so any error
     * is logged and swallowed.
     */
    protected function syncPaidBookingToBird(Order $order): void
    {
        try {
            $enquiry = Enquiry::findForOrder($order->id);

            if ($enquiry) {
                SyncBookingEnquiryToBirdJob::dispatchSafely($enquiry);
            }
        } catch (Throwable $exception) {
            Log::error('Could not queue Bird payment sync for order', [
                'order_id' => $order->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * Email the pupil and the instructor that the first payment landed and the
     * booking is confirmed. Sent once, by the call that confirms the order.
     * Pay-in-full sends its own emails with the full amount and every booked
     * lesson; weekly sends the week-one lesson payment emails. The Stripe
     * invoice itself is emailed by Checkout because the session was created
     * with invoice creation enabled.
     */
    protected function sendFirstPaymentEmails(Order $order): void
    {
        $order->loadMissing(['student', 'instructor.user']);

        if ($order->isUpfront()) {
            ($this->sendPaidInFullPaymentEmails)($order);

            return;
        }

        $firstPayment = $order->firstLessonPayment();

        if (! $firstPayment) {
            Log::warning('Confirmed booking has no lesson payment to email about', [
                'order_id' => $order->id,
            ]);

            return;
        }

        ($this->sendPaymentReceivedEmails)($firstPayment, $order->student, $order->instructor);
    }

    /**
     * A payment landed for a booking that had already been released. The booking
     * is not re-confirmed (the time may have gone to someone else), so Head
     * Office is emailed to refund it manually. Sent once per order and payment,
     * however many of the webhook and success pages report it.
     */
    public function reportPaymentForReleasedOrder(Order $order, ?string $checkoutSessionId, ?string $paymentReference): void
    {
        // A booking paid for and later cancelled has its refund handled by the
        // cancellation (RefundRequiredNotification), so don't report it here.
        // One released, or cancelled while still unpaid, is reported.
        if ($order->wasPaidBeforeClosing()) {
            Log::warning('Payment reported for a cancelled booking that was not released unpaid — no alert sent', [
                'order_id' => $order->id,
                'checkout_session_id' => $checkoutSessionId,
                'payment_reference' => $paymentReference,
            ]);

            return;
        }

        $dedupeKey = 'released-order-paid:'.$order->id.':'.($checkoutSessionId ?? $paymentReference ?? 'unknown');

        if (! Cache::add($dedupeKey, true, now()->addDays(30))) {
            return;
        }

        Log::critical('Payment received for a released booking — refund required', [
            'order_id' => $order->id,
            'checkout_session_id' => $checkoutSessionId,
            'payment_reference' => $paymentReference,
            'amount_pence' => $order->firstPaymentPence(),
        ]);

        $headOffice = config('mail.head_office_address');

        if (! $headOffice) {
            return;
        }

        try {
            $order->loadMissing(['student', 'instructor.user']);

            Notification::route('mail', $headOffice)
                ->notify(new ReleasedOrderPaidNotification($order, $checkoutSessionId, $paymentReference));
        } catch (\Exception $e) {
            Log::error('Failed to email Head Office about a payment on a released booking', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Release an unpaid order: close its Stripe Checkout session so it can no
     * longer be paid, then free the slots. A paid session is confirmed instead.
     * When Stripe cannot be reached, or the payment is still settling, the
     * order is kept. Once the hold itself has expired, an unpaid session that
     * is still open (Checkout's page can outlive the 10-minute learner hold,
     * because Stripe will not expire a session in under 30 minutes) does not
     * keep the slots — they are freed, and a later payment is reported for a refund.
     */
    public function releaseUnpaidOrder(Order $order, string $reason): bool
    {
        if (! $order->isPending()) {
            return false;
        }

        if ($order->stripe_checkout_session_id) {
            $expiry = $this->stripeService->expireCheckoutSession($order->stripe_checkout_session_id);

            if ($expiry['payment_status'] === 'paid') {
                Log::warning('Hold expired on a paid checkout session — confirming the booking', [
                    'order_id' => $order->id,
                    'session_id' => $order->stripe_checkout_session_id,
                    'reason' => $reason,
                ]);

                $this->confirmPaidCheckoutSession($order, $order->stripe_checkout_session_id, $expiry['payment_intent']);

                return false;
            }

            $holdHasExpired = $reason === 'payment_window_expired' || $order->hasPaymentHoldExpired();
            $sessionStillOpen = $expiry['status'] === 'open';

            if (! $expiry['released'] && ! ($holdHasExpired && $sessionStillOpen)) {
                Log::warning('Kept unpaid order: its checkout session could not be closed', [
                    'order_id' => $order->id,
                    'session_id' => $order->stripe_checkout_session_id,
                    'session_status' => $expiry['status'],
                    'reason' => $reason,
                ]);

                return false;
            }

            if ($sessionStillOpen && $holdHasExpired) {
                Log::info('Payment hold expired while Stripe Checkout is still open — releasing the diary slots', [
                    'order_id' => $order->id,
                    'session_id' => $order->stripe_checkout_session_id,
                    'payment_hold_expires_at' => $order->payment_hold_expires_at?->toIso8601String(),
                ]);
            }
        }

        $released = ($this->releaseUnpaidOrderAction)($order, $reason);

        if ($released) {
            $this->invalidateStudentCacheForBooking($order->instructor_id);
        }

        return $released;
    }

    /**
     * Close an unpaid order's Stripe Checkout session before its booking is
     * cancelled, so the learner cannot pay for lessons that no longer exist.
     * A session that turns out to be paid confirms the order instead, and the
     * cancellation must not go ahead. When Stripe cannot close the session the
     * cancellation must not go ahead either.
     *
     * @return 'closed'|'paid'|'failed'
     */
    public function closeCheckoutForCancellation(Order $order): string
    {
        if (! $order->stripe_checkout_session_id) {
            return 'closed';
        }

        $expiry = $this->stripeService->expireCheckoutSession($order->stripe_checkout_session_id);

        if ($expiry['payment_status'] === 'paid') {
            Log::warning('Cancelling an unpaid booking whose checkout session is paid — confirming it instead', [
                'order_id' => $order->id,
                'session_id' => $order->stripe_checkout_session_id,
            ]);

            $this->confirmPaidCheckoutSession($order, $order->stripe_checkout_session_id, $expiry['payment_intent']);

            return 'paid';
        }

        if (! $expiry['released']) {
            Log::warning('Could not close checkout session before cancelling an unpaid booking', [
                'order_id' => $order->id,
                'session_id' => $order->stripe_checkout_session_id,
                'session_status' => $expiry['status'],
            ]);

            return 'failed';
        }

        return 'closed';
    }

    /**
     * Release every unpaid order whose hold has run out.
     *
     * Weekly and pay-in-full bookings made by staff or the instructor for a
     * pupil with alternative payments turned on are never released automatically: the
     * instructor may confirm them as paid by an alternative method at any time
     * up to the lesson. Learner self-bookings (website, learner app) are
     * released as normal. Turning the pupil's switch off puts them back here.
     *
     * @return array{released: int, kept: int}
     */
    public function releaseExpiredHolds(): array
    {
        $released = 0;
        $kept = 0;

        Order::query()
            ->where('status', OrderStatus::PENDING)
            ->whereIn('payment_mode', [PaymentMode::UPFRONT, PaymentMode::WEEKLY])
            ->whereNotNull('payment_hold_expires_at')
            ->where('payment_hold_expires_at', '<=', now())
            ->whereNot(fn ($query) => $query
                ->whereIn('payment_mode', AlternativePayments::paymentModeValues())
                ->whereHas('student', fn ($student) => $student->where('cash_payments_enabled', true))
                ->where(fn ($source) => $source
                    ->whereNull('source')
                    ->orWhereNotIn('source', AlternativePayments::learnerSourceValues())))
            ->orderBy('payment_hold_expires_at')
            ->each(function (Order $order) use (&$released, &$kept): void {
                try {
                    $this->releaseUnpaidOrder($order, 'payment_window_expired') ? $released++ : $kept++;
                } catch (\Exception $e) {
                    $kept++;

                    Log::error('Failed to release expired order hold', [
                        'order_id' => $order->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            });

        return ['released' => $released, 'kept' => $kept];
    }

    protected function logBookingConfirmed(Order $order): void
    {
        $metadata = [
            'order_id' => $order->id,
            'package_name' => $order->package_name,
            'lessons_count' => $order->package_lessons_count,
            'payment_mode' => $order->payment_mode->value,
        ];

        try {
            if ($order->student) {
                ($this->logActivity)(
                    $order->student,
                    "Booking confirmed: {$order->package_name} ({$order->package_lessons_count} lessons)",
                    'booking',
                    $metadata
                );
            }

            if ($order->instructor) {
                $studentName = trim(($order->student?->first_name ?? '').' '.($order->student?->surname ?? ''));

                ($this->logActivity)(
                    $order->instructor,
                    "New booking confirmed: {$studentName} — {$order->package_name} ({$order->package_lessons_count} lessons)",
                    'booking',
                    $metadata
                );
            }
        } catch (\Exception $e) {
            Log::error('Failed to log booking confirmed activity', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Send a Stripe invoice (and the accompanying payment-link email) for the next
     * unpaid lesson on a weekly order. No-ops for non-weekly or inactive orders, and
     * is idempotent — the underlying action only creates an invoice when the
     * LessonPayment has no stripe_invoice_id yet.
     *
     * @return array{success: bool, invoice_id?: string, hosted_invoice_url?: string, error?: string}|null
     */
    public function sendNextDueInvoice(Order $order): ?array
    {
        if (! $order->isWeekly() || ! $order->isActive()) {
            return null;
        }

        $candidates = LessonPayment::query()
            ->join('lessons', 'lessons.id', '=', 'lesson_payments.lesson_id')
            ->where('lessons.order_id', $order->id)
            ->where('lessons.status', '!=', LessonStatus::CANCELLED)
            ->whereNotNull('lessons.date')
            // Lessons more than a week old are never invoiced (see lessons:cancel-overdue-invoices).
            ->whereDate('lessons.date', '>=', BookingPayments::overdueInvoiceCutoffDate())
            // The instructor has asked Head Office to delete it: never invoice it.
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('lesson_deletion_requests')
                    ->whereColumn('lesson_deletion_requests.pending_lesson_id', 'lessons.id');
            })
            ->where('lesson_payments.status', PaymentStatus::DUE)
            ->whereNull('lesson_payments.stripe_invoice_id')
            ->whereNull('lesson_payments.alternative_payment_confirmed_at')
            ->orderBy('lessons.date')
            ->orderBy('lessons.start_time')
            ->select('lesson_payments.*')
            ->with('lesson.order.student.user')
            ->get();

        // A candidate can be skipped when its state changed after this query
        // (e.g. a deletion request came in); move on to the next lesson.
        foreach ($candidates as $lessonPayment) {
            try {
                $result = ($this->sendLessonInvoice)($lessonPayment);
            } catch (\Exception $e) {
                Log::error('Failed to send next due lesson invoice', [
                    'order_id' => $order->id,
                    'lesson_payment_id' => $lessonPayment->id,
                    'error' => $e->getMessage(),
                ]);

                return ['success' => false, 'error' => $e->getMessage()];
            }

            if (! ($result['skipped'] ?? false)) {
                return $result;
            }
        }

        Log::info('No outstanding lesson payment to invoice for order', [
            'order_id' => $order->id,
        ]);

        return null;
    }

    /**
     * Invalidate the instructor's grouped students cache after a booking change.
     */
    protected function invalidateStudentCacheForBooking(?int $instructorId): void
    {
        if (! $instructorId) {
            return;
        }

        $instructor = Instructor::find($instructorId);

        if ($instructor) {
            $this->instructorService->invalidateStudentCache($instructor);
        }
    }
}
