<?php

namespace App\Http\Controllers\Onboarding;

use App\Actions\Onboarding\BuildBookingConfirmationAction;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\DiscountCode;
use App\Models\Enquiry;
use App\Models\Instructor;
use App\Models\Order;
use App\Services\OrderService;
use App\Support\Discounts;
use App\Support\MarketingParams;
use Illuminate\Http\Request;
use Inertia\Inertia;

class OnboardingController extends Controller
{
    /**
     * Entry point — create new enquiry and redirect to step 1.
     * Accepts optional query parameters:
     *   ?discount=<uuid>
     *   ?first_name=<string>&last_name=<string>&email=<string> — prefill step 1
     *   ?instructor_id=<int> — prefill step 2 (bypass instructor selection)
     *   ?staff_booking=1 — admin/bookings team booking on a student's behalf
     *                      (only honoured for signed-in owner users; guests
     *                      are sent to log in and returned here afterwards)
     */
    public function start(Request $request)
    {
        // Without this, a logged-out staff member silently gets the learner
        // flow and is sent to Stripe Checkout instead of invoicing the student.
        if ($request->boolean('staff_booking') && ! $request->user()) {
            return redirect()
                ->guest(route('login'))
                ->with('status', 'Please log in to book lessons on a student\'s behalf.');
        }

        $data = [
            'current_step' => 1,
            'steps' => [],
        ];

        // Validate and attach discount code if provided
        $discountUuid = $request->query('discount');
        if ($discountUuid) {
            $discountCode = DiscountCode::query()
                ->where('id', $discountUuid)
                ->where('active', true)
                ->first();

            if ($discountCode) {
                $data['discount'] = Discounts::forEnquiry($discountCode);
            }
        }

        // Store prefill data for reuse from lessons page
        $prefill = [];
        if ($request->filled('first_name')) {
            $prefill['first_name'] = $request->query('first_name');
        }
        if ($request->filled('last_name')) {
            $prefill['last_name'] = $request->query('last_name');
        }
        if ($request->filled('email')) {
            $prefill['email'] = $request->query('email');
        }
        if ($request->filled('instructor_id')) {
            $instructor = Instructor::find($request->query('instructor_id'));
            if ($instructor) {
                $prefill['instructor_id'] = $instructor->id;
            }
        }

        if (! empty($prefill)) {
            $data['prefill'] = $prefill;
        }

        // Google Ads landing URLs carry ?gclid=…; capture it here so it
        // survives the redirect into the step flow and can be forwarded to
        // downstream tools (Bird CRM, admin email, GTM) as source "Google ads".
        $gclid = trim((string) $request->query('gclid', ''));
        if ($gclid !== '') {
            $data['tracking'] = [
                'gclid' => $gclid,
                'source' => 'Google ads',
            ];
        }

        if ($request->boolean('staff_booking') && $request->user()?->isOwner()) {
            $data['staff_booking'] = [
                'user_id' => $request->user()->id,
                'name' => $request->user()->name,
            ];
        }

        // Stamped separately from staff_booking so a learner-flow booking by an
        // owner keeps Stripe Checkout but is still kept out of Bird, including
        // the session-less sync from the payment webhook.
        if ($request->user()?->isOwner()) {
            $data['started_by_owner'] = ['user_id' => $request->user()->id];
        }

        $maxStep = 1;

        // If instructor_id is prefilled, auto-populate step 2 data and advance
        if (isset($prefill['instructor_id'])) {
            $data['steps']['step2'] = [
                'instructor_id' => $prefill['instructor_id'],
            ];
            $maxStep = 3;
        }

        $enquiry = Enquiry::create([
            'data' => $data,
            'current_step' => 1,
            'max_step_reached' => $maxStep,
        ]);

        // Pass ad-click/UTM params through so GTM sees them on the landing page
        return redirect()->route('onboarding.step1', ['uuid' => $enquiry->id, ...MarketingParams::fromRequest($request)]);
    }

    /**
     * Completion page after successful payment
     */
    public function complete(Request $request, BuildBookingConfirmationAction $buildBookingConfirmation, OrderService $orderService)
    {
        $enquiry = $request->get('enquiry');

        // Ensure payment was completed
        if ($enquiry->current_step < 6) {
            return redirect()->route('onboarding.step'.$enquiry->current_step, [
                'uuid' => $enquiry->id,
            ]);
        }

        $step6 = $enquiry->getStepData(6) ?? [];

        $order = ! empty($step6['order_id']) ? Order::find($step6['order_id']) : null;
        $isPaid = $order && ($order->isActive() || $order->status === OrderStatus::COMPLETED);

        return Inertia::render('Onboarding/Complete', [
            'enquiry' => $enquiry,
            // What the learner paid today, itemised (full amount, or week 1 for weekly)
            'payment' => $isPaid ? [
                'payment_mode' => $order->payment_mode->value,
                'includes_test_pass_guarantee' => (bool) $order->includes_test_pass_guarantee,
                'first_payment' => $order->firstPaymentBreakdown(),
                'weekly_instalment' => $order->isWeekly() ? $order->formatted_weekly_instalment : null,
            ] : null,
            'booking' => $buildBookingConfirmation($enquiry, $order),
            // Only the learner's own payment counts — staff bookings land here
            // unpaid, or paid in full by a gift voucher staff entered
            'purchaseEvent' => $isPaid && ! $enquiry->isStaffBooking() ? $orderService->claimPurchaseEvent($order) : null,
            'staffBooking' => $enquiry->isStaffBooking() ? [
                'payment_mode' => $step6['payment_mode'] ?? null,
                'payment_link_sent_to' => $step6['payment_link_sent_to'] ?? null,
                'hold_deadline' => $step6['hold_deadline'] ?? null,
                'paid_by_gift_voucher' => $isPaid && $order->usesCredit() && $order->amountDueByCardPence() === 0,
                'gift_voucher_code' => $step6['gift_voucher_code'] ?? null,
                'gift_credit' => $order?->usesCredit() ? '£'.number_format($order->credit_applied_pence / 100, 2) : null,
                'amount_to_pay' => $order?->usesCredit() ? '£'.number_format($order->amountDueByCardPence() / 100, 2) : null,
            ] : null,
        ]);
    }
}
