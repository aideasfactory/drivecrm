<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderSource;
use App\Enums\PaymentMode;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ConfirmAlternativePaymentRequest;
use App\Http\Requests\Api\V1\CreateOrderRequest;
use App\Http\Resources\V1\OrderResource;
use App\Models\CalendarItem;
use App\Models\Lesson;
use App\Models\Order;
use App\Models\Package;
use App\Models\Student;
use App\Services\AlternativePaymentService;
use App\Services\OrderService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;

class StudentOrderController extends Controller
{
    public function __construct(
        protected OrderService $orderService,
        protected AlternativePaymentService $alternativePaymentService
    ) {}

    /**
     * Book lessons: create order, calendar items, lessons, and handle payment.
     *
     * Nothing is confirmed until the first payment (full amount, or the first
     * week for weekly orders) is made. Behaviour depends on who initiates it:
     *   - Student (mobile app): the Stripe checkout URL is returned in the response
     *     so the mobile app can load it in an in-app browser. The lessons are
     *     held for a short window and released if unpaid.
     *   - Instructor: a payment link is emailed to the student and the lessons
     *     are held until the first payment falls due.
     *
     * A learner paying in full can send `use_credit` (and the
     * `expected_credit_pence` they were shown) to put their gift credit
     * towards it; see OrderService::bookLessons().
     */
    public function store(CreateOrderRequest $request, Student $student): JsonResponse
    {
        Gate::authorize('view', $student);

        $validated = $request->validated();

        $packageQuery = Package::query()->where('active', true);

        if ($request->user()->isStudent()) {
            $packageQuery->visibleToPupils();
        }

        $package = $packageQuery->findOrFail($validated['package_id']);

        if (! $student->instructor_id) {
            return response()->json([
                'message' => 'Student must have an assigned instructor to book lessons.',
            ], 422);
        }

        $paymentMode = PaymentMode::from($validated['payment_mode']);
        $isStudentInitiated = $request->user()->role === UserRole::STUDENT;
        $source = $isStudentInitiated ? OrderSource::LEARNER_APP : OrderSource::INSTRUCTOR_APP;
        $useCredit = $request->boolean('use_credit');
        $expectedCreditPence = $request->filled('expected_credit_pence') ? $request->integer('expected_credit_pence') : null;

        if (! empty($validated['calendar_item_id'])) {
            $calendarItem = CalendarItem::with('calendar')->findOrFail($validated['calendar_item_id']);
            $result = $this->orderService->bookLessonsFromCalendarItem(
                $student,
                $package,
                $paymentMode,
                $calendarItem,
                returnCheckoutUrl: $isStudentInitiated,
                source: $source,
                useCredit: $useCredit,
                expectedCreditPence: $expectedCreditPence
            );
        } else {
            $result = $this->orderService->bookLessons(
                $student,
                $package,
                $paymentMode,
                $validated['first_lesson_date'],
                $validated['start_time'],
                $validated['end_time'],
                returnCheckoutUrl: $isStudentInitiated,
                source: $source,
                useCredit: $useCredit,
                expectedCreditPence: $expectedCreditPence
            );
        }

        $paidByCredit = (bool) ($result['paid_by_credit'] ?? false);

        $message = match (true) {
            $paidByCredit => 'Booking confirmed and paid with your credit. Nothing left to pay.',
            $isStudentInitiated => 'Order created. Open the checkout URL to complete payment.',
            default => 'Order created. A payment link has been emailed to the student.',
        };

        $response = [
            'message' => $message,
            'data' => new OrderResource($result['order']),
        ];

        if ($isStudentInitiated) {
            $response['checkout_url'] = $result['checkout_url'] ?? null;
            $response['payment_required'] = ! $paidByCredit;
        }

        return response()->json($response, 201);
    }

    /**
     * Re-send the payment-link email for an order awaiting its first payment.
     * The hold deadline is not extended.
     *
     * Rate limited to one send per order every 3 minutes so a double-tap
     * in the app never sends duplicate emails.
     */
    public function resendPaymentLink(Request $request, Student $student, Order $order): JsonResponse
    {
        Gate::authorize('update', $student);

        if ($order->student_id !== $student->id) {
            throw (new ModelNotFoundException)->setModel(Order::class, [$order->id]);
        }

        $rateLimitKey = "resend-payment-link:order:{$order->id}";

        if (RateLimiter::tooManyAttempts($rateLimitKey, 1)) {
            return response()->json([
                'message' => 'A payment link was sent moments ago. Please wait a few minutes before re-sending.',
            ], 429);
        }

        $result = $this->orderService->resendPaymentLink($order, $student);

        RateLimiter::hit($rateLimitKey, 180);

        return response()->json([
            'message' => "Payment link re-sent to {$result['email']}",
        ]);
    }

    /**
     * Confirm a booking awaiting its first payment as paid by an alternative
     * method (pupil pays the instructor directly). Only the pupil's instructor,
     * only for pupils whose alternative payments an owner turned on, weekly
     * and pay-in-full orders. Closes the Stripe payment page and activates the
     * order (pay in full also records every lesson as paid).
     */
    public function confirmAlternativePayment(ConfirmAlternativePaymentRequest $request, Student $student, Order $order): JsonResponse
    {
        Gate::authorize('signOff', [Lesson::class, $student]);

        if ($order->student_id !== $student->id) {
            throw (new ModelNotFoundException)->setModel(Order::class, [$order->id]);
        }

        $order = $this->alternativePaymentService->confirmBooking($order, $request->user());

        return response()->json([
            'message' => 'Booking confirmed. The pupil is paying you by an alternative method.',
            'data' => new OrderResource($order),
        ]);
    }

    /**
     * Verify Stripe Checkout payment and activate the order.
     */
    public function verify(Request $request, Order $order): JsonResponse
    {
        $sessionId = $request->query('session_id');

        if (! $sessionId) {
            return response()->json(['message' => 'Missing session_id parameter.'], 422);
        }

        $student = $order->student;
        Gate::authorize('view', $student);

        $result = $this->orderService->verifyCheckout($order, $sessionId);

        return response()->json([
            'verified' => $result['verified'],
            'message' => $result['message'],
            'data' => new OrderResource($result['order']),
        ], $result['verified'] ? 200 : 422);
    }
}
