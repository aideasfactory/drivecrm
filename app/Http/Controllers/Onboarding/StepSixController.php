<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Actions\GiftVoucher\ClaimGiftVoucherAction;
use App\Actions\LearnerCredit\ReserveCreditForOrderAction;
use App\Actions\Onboarding\CreateOrderFromEnquiryAction;
use App\Actions\Onboarding\CreateUserAndStudentFromEnquiryAction;
use App\Enums\CreditActorSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMode;
use App\Exceptions\LearnerCreditException;
use App\Exceptions\SlotNoLongerAvailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Onboarding\ApplyDiscountCodeRequest;
use App\Http\Requests\Onboarding\ApplyGiftVoucherCodeRequest;
use App\Http\Requests\Onboarding\StepSixRequest;
use App\Jobs\SyncBookingEnquiryToBirdJob;
use App\Models\Enquiry;
use App\Models\GiftVoucher;
use App\Models\Instructor;
use App\Models\LearnerCreditLot;
use App\Models\Order;
use App\Models\Package;
use App\Models\Student;
use App\Models\User;
use App\Services\DiscountService;
use App\Services\OrderService;
use App\Services\PackageService;
use App\Services\PriceUpliftService;
use App\Services\StripeService;
use App\Support\BookingPayments;
use App\Support\Discounts;
use App\Support\GiftVouchers;
use App\Support\TestPassGuarantee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class StepSixController extends Controller
{
    public function __construct(
        protected StripeService $stripeService,
        protected CreateUserAndStudentFromEnquiryAction $createUserAndStudentAction,
        protected CreateOrderFromEnquiryAction $createOrderAction,
        protected OrderService $orderService,
        protected PriceUpliftService $priceUpliftService,
        protected PackageService $packageService,
        protected DiscountService $discountService,
        protected ClaimGiftVoucherAction $claimGiftVoucher,
        protected ReserveCreditForOrderAction $reserveCreditForOrder,
    ) {}

    /**
     * Show Step 6: Payment page.
     */
    public function show(Request $request): Response
    {
        $enquiry = $request->get('enquiry');

        // Gather data from all previous steps
        $step1 = $enquiry->getStepData(1) ?? [];
        $step2 = $enquiry->getStepData(2) ?? [];
        $step3 = $enquiry->getStepData(3) ?? [];
        $step4 = $enquiry->getStepData(4) ?? [];
        $step5 = $enquiry->getStepData(5) ?? [];

        // Load instructor
        $instructor = null;
        if (! empty($step2['instructor_id'])) {
            $instructor = Instructor::with('user')->find($step2['instructor_id']);
        }

        // Load package
        $package = null;
        if (! empty($step3['package_id'])) {
            $package = Package::find($step3['package_id']);
        }

        if (! $package) {
            return redirect()
                ->route('onboarding.step3', ['uuid' => $enquiry->id])
                ->with('error', 'Please select a package first.');
        }

        // Instructor uplift applied in-memory so all price accessors reflect
        // the uplifted price shown at Step 3
        $this->priceUpliftService->applyUpliftToPackage(
            $package,
            $this->priceUpliftService->upliftForEnquiry($enquiry),
        );

        $discount = $enquiry->getDiscountData();
        $pricing = $this->packageService->calculateEnquiryPricing($package, $discount);

        $packagePrice = '£'.number_format($pricing['total'], 2);
        $lessonPrice = '£'.number_format($pricing['weekly_payment'], 2);

        $testPassGuarantee = TestPassGuarantee::bookingFormData($enquiry, $package);
        // Fee-inclusive, discount-aware total before any guarantee add-on
        $packageTotalWithFeesPence = (int) $pricing['total_pence'];
        $weeklyPaymentPence = $package->lessons_count > 0
            ? (int) round($packageTotalWithFeesPence / $package->lessons_count)
            : 0;

        return Inertia::render('Onboarding/Step6', [
            'uuid' => $enquiry->id,
            'currentStep' => 6,
            'totalSteps' => 6,
            'stepData' => $enquiry->getStepData(6),
            'maxStepReached' => $enquiry->max_step_reached,

            // Instructor details
            'instructor' => $instructor ? [
                'id' => $instructor->id,
                'name' => $instructor->user->name,
            ] : null,

            // Package details
            'package' => [
                'id' => $package->id,
                'name' => $package->name,
                'lessons_count' => $package->lessons_count,
                'allows_weekly_payment' => $package->allowsWeeklyPayment(),
                'formatted_total_price' => $package->formatted_total_price,
                'formatted_lesson_price' => $package->formatted_lesson_price,
                'booking_fee' => $package->booking_fee,
                'digital_fee' => $package->digital_fee,
                'total_price' => $packagePrice,
                'weekly_payment' => $lessonPrice,
                'lesson_price' => $lessonPrice,
            ],

            // Schedule details
            'schedule' => [
                'date' => $step4['date'] ?? null,
                'start_time' => $step4['start_time'] ?? null,
                'end_time' => $step4['end_time'] ?? null,
            ],

            // Pricing for both payment modes
            // Base totals exclude the guarantee; the page adds it once the
            // learner picks a payment mode and whether to opt in.
            'pricing' => [
                'package_total_with_fees_pence' => $packageTotalWithFeesPence,
                'weekly_payment_pence' => $weeklyPaymentPence,
                'upfront' => [
                    'total' => $this->formatPence($packageTotalWithFeesPence),
                    'per_lesson' => $lessonPrice,
                ],
                'weekly' => [
                    'per_lesson' => $lessonPrice,
                    'first_payment' => $this->formatPence($weeklyPaymentPence),
                    'total_over_time' => $this->formatPence($packageTotalWithFeesPence),
                ],
                'breakdown' => [
                    'lessons' => '£'.number_format($pricing['package_price'], 2),
                    'booking_fee' => '£'.number_format($pricing['booking_fee'], 2),
                    'digital_fee' => '£'.number_format($pricing['digital_fee_total'], 2),
                    'discount' => $pricing['promo_discount'] > 0 ? '-£'.number_format($pricing['promo_discount'], 2) : null,
                    'discount_code' => $pricing['promo_discount'] > 0 ? $pricing['promo_code'] : null,
                ],
            ],

            'testPassGuarantee' => $testPassGuarantee,

            // Discount code data
            'discount' => Discounts::withSummary($discount),

            // Gift voucher code typed at this step (GV-28), by the learner or
            // by staff booking on their behalf. An existing credit balance is
            // never shown or offered on web onboarding.
            'giftVoucher' => $this->giftVoucherSummary($enquiry),

            'holdMinutes' => BookingPayments::learnerHoldMinutes(),
            'weeklyPaymentDueHours' => BookingPayments::weeklyPaymentDueHoursBeforeLesson(),

            // Payment emails always go to the step 1 contact (the learner
            // themselves, or the person booking on the learner's behalf).
            'staffBooking' => $enquiry->isStaffBooking() ? [
                'recipient_email' => $step1['email'] ?? null,
                'hold_deadline' => BookingPayments::formatDeadline(
                    BookingPayments::staffHoldExpiresAt($step4['date'] ?? null, $step4['start_time'] ?? null)
                ),
            ] : null,
        ]);
    }

    /**
     * Apply a discount code the learner typed. One code per booking: a valid
     * code replaces any code already applied.
     */
    public function applyDiscount(ApplyDiscountCodeRequest $request): RedirectResponse
    {
        $enquiry = $request->get('enquiry');

        if (! $this->discountService->applyCodeToEnquiry($enquiry, $request->validated('code'))) {
            return back()->withErrors(['code' => "This code isn't valid"]);
        }

        return back()->with('success', 'Code applied');
    }

    /**
     * Take the discount code off the booking before paying.
     */
    public function removeDiscount(Request $request): RedirectResponse
    {
        $this->discountService->removeFromEnquiry($request->get('enquiry'));

        return back()->with('success', 'Discount code removed');
    }

    /**
     * Apply a gift voucher code typed by the learner, or by staff booking on
     * their behalf (GV-28). The code is only checked here; it is claimed onto
     * the learner's account and put towards this booking when paying in full.
     * Pay weekly cannot use it.
     */
    public function applyGiftVoucher(ApplyGiftVoucherCodeRequest $request): RedirectResponse
    {
        $enquiry = $request->get('enquiry');

        $voucher = GiftVoucher::query()->where('code', GiftVoucher::normaliseCode($request->validated('voucher_code')))->first();

        $error = match (true) {
            $voucher === null => LearnerCreditException::notFound()->getMessage(),
            $voucher->isCancelled() => LearnerCreditException::cancelled()->getMessage(),
            $voucher->isExpired() => LearnerCreditException::expired($voucher->expires_at)->getMessage(),
            ! $voucher->isClaimable() && ! $this->voucherClaimedByEnquiryStudent($enquiry, $voucher) => LearnerCreditException::alreadyClaimed()->getMessage(),
            default => null,
        };

        if ($error) {
            return back()->withErrors(['voucher_code' => $error]);
        }

        $data = $enquiry->data ?? [];
        $data['gift_voucher'] = ['id' => $voucher->id, 'code' => $voucher->code];
        $enquiry->data = $data;
        $enquiry->save();

        return back()->with('success', 'Gift voucher applied');
    }

    public function removeGiftVoucher(Request $request): RedirectResponse
    {
        $this->forgetGiftVoucher($request->get('enquiry'));

        return back()->with('success', 'Gift voucher removed');
    }

    /**
     * @return array{code: string, value_pence: int, value: string, expires_at: string|null, expires_on: string}|null
     */
    protected function giftVoucherSummary(Enquiry $enquiry): ?array
    {
        $voucher = $this->appliedGiftVoucher($enquiry);

        if (! $voucher) {
            return null;
        }

        $value = $voucher->isClaimable() ? $voucher->remaining_pence : $this->voucherLotRemaining($voucher);

        return [
            'code' => $voucher->code,
            'value_pence' => $value,
            'value' => GiftVouchers::formatPence($value),
            'expires_at' => $voucher->expires_at?->toIso8601String(),
            'expires_on' => GiftVouchers::formatDate($voucher->expires_at),
        ];
    }

    protected function appliedGiftVoucher(Enquiry $enquiry): ?GiftVoucher
    {
        $id = $enquiry->data['gift_voucher']['id'] ?? null;

        return $id ? GiftVoucher::query()->find($id) : null;
    }

    protected function forgetGiftVoucher(Enquiry $enquiry): void
    {
        $data = $enquiry->data ?? [];
        unset($data['gift_voucher']);
        $enquiry->data = $data;
        $enquiry->save();
    }

    /**
     * A learner who claimed the code on an earlier attempt at this booking
     * (e.g. went back from Stripe) can still put it towards this one.
     */
    protected function voucherClaimedByEnquiryStudent(Enquiry $enquiry, GiftVoucher $voucher): bool
    {
        $studentId = $enquiry->getStepData(6)['student_id'] ?? null;

        return $studentId !== null && (int) $voucher->claimed_by_student_id === (int) $studentId;
    }

    protected function voucherLotRemaining(GiftVoucher $voucher): int
    {
        return (int) (LearnerCreditLot::query()->where('gift_voucher_id', $voucher->id)->value('remaining_pence') ?? 0);
    }

    /**
     * Claim the typed voucher onto the learner's balance without setting any
     * credit aside (weekly checkout: the balance is spent later in the app).
     *
     * @throws LearnerCreditException
     */
    protected function claimGiftVoucherOnly(GiftVoucher $voucher, Student $student, bool $isStaffBooking, ?User $staffUser): void
    {
        if ((int) $voucher->claimed_by_student_id !== $student->id) {
            ($this->claimGiftVoucher)($student, $voucher->code, ...$this->giftVoucherActor($student, $isStaffBooking, $staffUser));
        }
    }

    /**
     * Claim the typed voucher onto the learner's account (if not already
     * theirs) and set its value aside for this pay-in-full order, in the
     * same transaction as the order. Returns the credit applied.
     *
     * @throws LearnerCreditException
     */
    protected function applyGiftVoucherToOrder(GiftVoucher $voucher, Student $student, Order $order, bool $isStaffBooking, ?User $staffUser): int
    {
        [$actorSource, $actor] = $this->giftVoucherActor($student, $isStaffBooking, $staffUser);

        if ((int) $voucher->claimed_by_student_id !== $student->id) {
            $voucher = ($this->claimGiftVoucher)($student, $voucher->code, $actorSource, $actor);
        }

        $lot = LearnerCreditLot::query()->where('gift_voucher_id', $voucher->id)->first();
        $value = (int) ($lot?->remaining_pence ?? 0);

        if ($lot?->isExpired()) {
            throw LearnerCreditException::expired($lot->expires_at);
        }

        if ($value <= 0) {
            return 0;
        }

        $applied = ($this->reserveCreditForOrder)($order->refresh(), null, $value, $actorSource, $actor, $lot->id);

        if ($applied === 0 && $lot->refresh()->isExpired()) {
            throw LearnerCreditException::expired($lot->expires_at);
        }

        return $applied;
    }

    /**
     * Who the voucher claim and credit hold are logged against: the staff
     * member on a staff booking, otherwise the learner.
     *
     * @return array{0: CreditActorSource, 1: User|null}
     */
    protected function giftVoucherActor(Student $student, bool $isStaffBooking, ?User $staffUser): array
    {
        return $isStaffBooking
            ? [CreditActorSource::Staff, $staffUser]
            : [CreditActorSource::Learner, $student->user];
    }

    protected function formatPence(int $pence): string
    {
        return '£'.number_format($pence / 100, 2);
    }

    /**
     * Process Step 6: Create user/student/order and redirect to Stripe.
     * Staff bookings email the upfront payment link to the student instead.
     */
    public function store(StepSixRequest $request): RedirectResponse|HttpResponse
    {
        $enquiry = $request->get('enquiry');
        $validated = $request->validated();

        Log::info('=== ONBOARDING STEP 6: Payment Process Started ===', [
            'enquiry_id' => $enquiry->id,
            'validated_data' => $validated,
            'all_request_data' => $request->all(),
        ]);

        $paymentMode = PaymentMode::from($validated['payment_mode']);
        $testPassGuaranteeOptedIn = (bool) ($validated['test_pass_guarantee'] ?? false);

        // Record the add-on choice before the order is built, as the order
        // action reads it from the enquiry's step 6 data.
        $enquiry->setStepData(6, array_merge($enquiry->getStepData(6) ?? [], [
            'test_pass_guarantee' => $testPassGuaranteeOptedIn,
        ]));

        Log::info('Payment mode determined', [
            'payment_mode' => $paymentMode->value,
            'enquiry_id' => $enquiry->id,
        ]);

        $previousAttempt = $this->releasePreviousAttempt($enquiry);

        if ($previousAttempt !== null) {
            return $previousAttempt;
        }

        // The code may have been switched off in Mission Control since it was
        // applied: never charge a discounted price for an inactive code.
        $resolvedDiscount = $this->discountService->resolveForOrder($enquiry);

        if (! $resolvedDiscount['valid']) {
            $this->discountService->removeFromEnquiry($enquiry);

            return redirect()
                ->route('onboarding.step6', ['uuid' => $enquiry->id])
                ->withErrors(['code' => "This code isn't valid"])
                ->with('error', 'Your discount code is no longer valid and has been removed. Please check the new total before paying.');
        }

        try {
            DB::beginTransaction();

            // Get package
            $step3 = $enquiry->getStepData(3) ?? [];

            Log::info('Step 3 data retrieved', [
                'step3_data' => $step3,
                'enquiry_id' => $enquiry->id,
            ]);

            $package = Package::findOrFail($step3['package_id']);

            Log::info('Package loaded', [
                'package_id' => $package->id,
                'package_name' => $package->name,
                'stripe_product_id' => $package->stripe_product_id,
                'stripe_price_id' => $package->stripe_price_id,
                'enquiry_id' => $enquiry->id,
            ]);

            // Learners cannot check out a private package. Staff booking on a
            // pupil's behalf can still use it.
            if (! $package->active || (! $package->isVisibleToPupils() && ! $enquiry->isStaffBooking())) {
                return redirect()
                    ->route('onboarding.step3', ['uuid' => $enquiry->id])
                    ->with('error', 'This package is no longer available.');
            }

            // Create or retrieve user and student
            Log::info('Creating/retrieving user and student', [
                'enquiry_id' => $enquiry->id,
            ]);

            $result = $this->createUserAndStudentAction->execute($enquiry);
            $user = $result['user'];
            $student = $result['student'];

            Log::info('User and student ready for onboarding checkout', [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'student_id' => $student->id,
                'stripe_customer_id' => $user->stripe_customer_id,
                'is_new_user' => $result['is_new_user'],
                'enquiry_id' => $enquiry->id,
            ]);

            // Discount checked against Mission Control above (fresh snapshot)
            $discount = $resolvedDiscount['discount'];

            // Create order with lessons
            Log::info('Creating order from enquiry', [
                'enquiry_id' => $enquiry->id,
                'student_id' => $student->id,
                'package_id' => $package->id,
                'payment_mode' => $paymentMode->value,
                'discount' => $discount,
            ]);

            $order = $this->createOrderAction->execute(
                $enquiry,
                $student,
                $package,
                $paymentMode,
                $discount
            );

            $step4 = $enquiry->getStepData(4) ?? [];

            $order->payment_hold_expires_at = $enquiry->isStaffBooking()
                ? BookingPayments::staffHoldExpiresAt($step4['date'] ?? null, $step4['start_time'] ?? null)
                : BookingPayments::learnerHoldExpiresAt();
            $order->save();

            // Gift voucher typed at this step (by the learner, or by staff on
            // their behalf). Pay in full: claimed and put towards this order.
            // Weekly: claimed onto the balance only, for later use in the app;
            // credit never pays weekly.
            $giftVoucher = $this->appliedGiftVoucher($enquiry);
            $giftCreditPence = 0;
            $isStaffBooking = $enquiry->isStaffBooking();

            if ($giftVoucher && $paymentMode === PaymentMode::UPFRONT) {
                $giftCreditPence = $this->applyGiftVoucherToOrder($giftVoucher, $student, $order, $isStaffBooking, $request->user());
            } elseif ($giftVoucher) {
                $this->claimGiftVoucherOnly($giftVoucher, $student, $isStaffBooking, $request->user());
            }
            $order->refresh();

            Log::info('Order created successfully', [
                'order_id' => $order->id,
                'status' => $order->status->value,
                'lessons_count' => $order->lessons()->count(),
                'payment_hold_expires_at' => $order->payment_hold_expires_at?->toIso8601String(),
                'enquiry_id' => $enquiry->id,
            ]);

            // Save order details to enquiry
            $enquiry->setStepData(6, [
                'payment_mode' => $paymentMode->value,
                'test_pass_guarantee' => $testPassGuaranteeOptedIn,
                'user_id' => $user->id,
                'student_id' => $student->id,
                'order_id' => $order->id,
                'payment_status' => 'pending',
                'gift_voucher_code' => $giftVoucher?->code,
                'gift_credit_pence' => $giftCreditPence,
            ]);
            $enquiry->current_step = 6;
            $enquiry->max_step_reached = max($enquiry->max_step_reached, 6);
            $enquiry->save();

            // Branch based on payment mode
            Log::info('Processing payment based on mode', [
                'payment_mode' => $paymentMode->value,
                'order_id' => $order->id,
                'enquiry_id' => $enquiry->id,
            ]);

            if ($order->usesCredit() && $order->amountDueByCardPence() === 0) {
                // Staff bookings too: nothing is left to pay, so no payment link
                Log::info('Onboarding booking fully paid by gift voucher - no card step', [
                    'order_id' => $order->id,
                    'credit_applied_pence' => $order->credit_applied_pence,
                    'enquiry_id' => $enquiry->id,
                    'staff_booking' => $enquiry->getStaffBooking(),
                ]);
                $sessionResult = ['success' => true, 'session_id' => null, 'url' => route('onboarding.complete', ['uuid' => $enquiry->id]), 'paid_by_credit' => true];
            } elseif ($enquiry->isStaffBooking()) {
                // The link charges only what is left after any gift credit
                Log::info('Handling staff booking - emailing payment link to student', [
                    'order_id' => $order->id,
                    'payment_mode' => $paymentMode->value,
                    'credit_applied_pence' => $order->credit_applied_pence,
                    'enquiry_id' => $enquiry->id,
                    'staff_booking' => $enquiry->getStaffBooking(),
                ]);
                $sessionResult = $this->handleStaffPayment($enquiry, $order, $student);
            } else {
                // Pay in full: the whole order. Pay weekly: the first week.
                Log::info('Handling learner payment - creating Stripe session', [
                    'order_id' => $order->id,
                    'payment_mode' => $paymentMode->value,
                    'enquiry_id' => $enquiry->id,
                ]);
                $sessionResult = $this->handleCheckoutPayment($enquiry, $order, $package, $user);
            }

            Log::info('Payment handling result', [
                'success' => $sessionResult['success'],
                'session_id' => $sessionResult['session_id'] ?? null,
                'url' => $sessionResult['url'] ?? null,
                'error' => $sessionResult['error'] ?? null,
                'order_id' => $order->id,
                'enquiry_id' => $enquiry->id,
            ]);

            if (! $sessionResult['success']) {
                throw new \Exception('Failed to create checkout session: '.($sessionResult['error'] ?? 'Unknown error'));
            }

            // Save checkout session ID
            if (! empty($sessionResult['session_id'])) {
                $order->stripe_checkout_session_id = $sessionResult['session_id'];
                $order->save();
            }

            DB::commit();

            if (! empty($sessionResult['paid_by_credit'])) {
                $this->orderService->confirmUpfrontPayment($order, null);

                $enquiry->setStepData(6, array_merge($enquiry->getStepData(6) ?? [], ['payment_status' => 'completed']));
                $enquiry->save();
            }

            SyncBookingEnquiryToBirdJob::dispatchSafely($enquiry);

            Log::info('Onboarding checkout session created', [
                'order_id' => $order->id,
                'payment_mode' => $paymentMode->value,
                'redirect_url' => $sessionResult['url'],
            ]);

            // Return Inertia response with redirect URL for frontend to handle
            return Inertia::location($sessionResult['url']);

        } catch (SlotNoLongerAvailableException $e) {
            DB::rollBack();

            Log::info('Onboarding checkout: selected slots are no longer available', [
                'enquiry_id' => $enquiry->id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->route('onboarding.step4', ['uuid' => $enquiry->id])
                ->with('error', 'Sorry, one or more of your lesson times are no longer available. Please choose a new time.');
        } catch (LearnerCreditException $e) {
            DB::rollBack();

            $this->forgetGiftVoucher($enquiry);

            return redirect()
                ->route('onboarding.step6', ['uuid' => $enquiry->id])
                ->with('error', $e->getMessage().' The gift voucher has been removed. Please check the total before paying.');
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Onboarding checkout failed', [
                'enquiry_id' => $enquiry->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()
                ->route('onboarding.step6', ['uuid' => $enquiry->id])
                ->with('error', 'Failed to process payment: '.$e->getMessage());
        }
    }

    /**
     * A learner coming back to step 6 (e.g. after cancelling Stripe Checkout)
     * starts a new order. Release the previous unpaid one first so its slots
     * can be held again; send them to the confirmation page if it was paid.
     */
    protected function releasePreviousAttempt(Enquiry $enquiry): ?RedirectResponse
    {
        $previousOrderId = $enquiry->getStepData(6)['order_id'] ?? null;
        $previousOrder = $previousOrderId ? Order::find($previousOrderId) : null;

        if (! $previousOrder) {
            return null;
        }

        if ($previousOrder->isActive() || $previousOrder->status === OrderStatus::COMPLETED) {
            return redirect()->route('onboarding.complete', ['uuid' => $enquiry->id]);
        }

        if ($previousOrder->isPending() && ! $this->orderService->releaseUnpaidOrder($previousOrder, 'learner_restarted_checkout')) {
            return redirect()
                ->route('onboarding.step6', ['uuid' => $enquiry->id])
                ->with('error', 'A payment for this booking is already being processed. Please check your email before trying again.');
        }

        return null;
    }

    /**
     * Create the Stripe Checkout session the learner pays at: the whole order
     * for pay in full, or the first week for pay weekly.
     */
    protected function handleCheckoutPayment($enquiry, Order $order, Package $package, $user): array
    {
        $instructor = $order->instructor;

        $successUrl = route('onboarding.checkout.success', ['uuid' => $enquiry->id]).'?session_id={CHECKOUT_SESSION_ID}';
        $cancelUrl = route('onboarding.checkout.cancel', ['uuid' => $enquiry->id]);

        Log::info('Preparing Stripe checkout session', [
            'order_id' => $order->id,
            'package_id' => $package->id,
            'package_stripe_product_id' => $package->stripe_product_id,
            'package_stripe_price_id' => $package->stripe_price_id,
            'user_id' => $user->id,
            'user_stripe_customer_id' => $user->stripe_customer_id,
            'instructor_id' => $instructor?->id,
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'enquiry_id' => $enquiry->id,
        ]);

        // Check if user has Stripe customer ID
        if (! $user->stripe_customer_id) {
            Log::warning('User missing Stripe customer ID - will need to create', [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'order_id' => $order->id,
            ]);

            // Create Stripe customer
            $customerResult = $this->stripeService->createOrGetCustomer($user);

            if (! $customerResult['success']) {
                Log::error('Failed to create Stripe customer', [
                    'user_id' => $user->id,
                    'error' => $customerResult['error'] ?? 'Unknown error',
                ]);

                return [
                    'success' => false,
                    'error' => 'Failed to create Stripe customer: '.($customerResult['error'] ?? 'Unknown error'),
                ];
            }

            $user->stripe_customer_id = $customerResult['customer_id'];
            $user->save();

            Log::info('Stripe customer created successfully', [
                'user_id' => $user->id,
                'stripe_customer_id' => $user->stripe_customer_id,
            ]);
        }

        // Check if package has required Stripe IDs (weekly first payments are
        // priced inline, so only pay-in-full checkouts need them)
        $hasDiscount = $order->hasDiscount();

        if ($order->isUpfront() && $hasDiscount && ! $package->stripe_product_id) {
            Log::error('Package missing Stripe product ID (required for discounted checkout)', [
                'package_id' => $package->id,
                'package_name' => $package->name,
            ]);

            return [
                'success' => false,
                'error' => 'Package is not configured for Stripe payments. Please contact support.',
            ];
        }

        if ($order->isUpfront() && ! $hasDiscount && ! $package->stripe_price_id) {
            Log::error('Package missing Stripe price ID', [
                'package_id' => $package->id,
                'package_name' => $package->name,
                'stripe_product_id' => $package->stripe_product_id,
            ]);

            return [
                'success' => false,
                'error' => 'Package is not configured for Stripe payments. Please contact support.',
            ];
        }

        $result = $this->stripeService->createCheckoutSession(
            $order,
            $package,
            $user,
            $instructor,
            $successUrl,
            $cancelUrl,
            'onboarding'
        );

        Log::info('Stripe checkout session creation result', [
            'success' => $result['success'],
            'session_id' => $result['session_id'] ?? null,
            'error' => $result['error'] ?? null,
            'order_id' => $order->id,
        ]);

        return $result;
    }

    /**
     * Handle a booking made by the admin/bookings team: email the payment link
     * (full amount or first week) to the student instead of redirecting the
     * staff member's browser. The order stays pending (calendar items stay
     * draft) until the student pays or the hold runs out at midnight.
     *
     * @return array{success: bool, session_id: null, url: string}
     */
    protected function handleStaffPayment(Enquiry $enquiry, Order $order, Student $student): array
    {
        $result = $this->orderService->sendPaymentLink($order, $student, 'staff_onboarding', true);

        $enquiry->setStepData(6, array_merge($enquiry->getStepData(6) ?? [], [
            'payment_status' => 'awaiting_payment',
            'payment_link_sent_to' => $result['email'],
            'hold_deadline' => $order->payment_hold_expires_at
                ? BookingPayments::formatDeadline($order->payment_hold_expires_at)
                : null,
        ]));
        $enquiry->save();

        return [
            'success' => true,
            'session_id' => null,
            'url' => route('onboarding.complete', ['uuid' => $enquiry->id]),
        ];
    }

    /**
     * Handle successful checkout callback.
     */
    public function success(Request $request): RedirectResponse
    {
        $enquiry = $request->get('enquiry');
        $step6 = $enquiry->getStepData(6) ?? [];

        if (empty($step6['order_id'])) {
            return redirect()
                ->route('onboarding.start')
                ->with('error', 'Invalid checkout session.');
        }

        $order = Order::with(['student', 'package', 'instructor'])->find($step6['order_id']);

        if (! $order) {
            return redirect()
                ->route('onboarding.start')
                ->with('error', 'Order not found.');
        }

        $sessionId = $request->query('session_id');

        if (! $sessionId || ! is_string($sessionId)) {
            return redirect()
                ->route('onboarding.start')
                ->with('error', 'Invalid checkout session.');
        }

        // Confirms the order once (whether here, via the webhook or on a page
        // refresh) and sends the confirmation email only on that first time.
        $result = $this->orderService->verifyCheckout($order, $sessionId);

        if (! $result['verified']) {
            if ($result['order']->isClosed()) {
                return redirect()
                    ->route('onboarding.step4', ['uuid' => $enquiry->id])
                    ->with('error', 'Sorry, the time to pay for these lessons ran out and they were released. Any payment taken will be refunded - please choose a new time.');
            }

            return redirect()
                ->route('onboarding.step6', ['uuid' => $enquiry->id])
                ->with('warning', $result['message']);
        }

        $enquiry->setStepData(6, array_merge($step6, [
            'payment_status' => 'completed',
            'stripe_session_id' => $sessionId,
        ]));
        $enquiry->save();

        return redirect()
            ->route('onboarding.complete', ['uuid' => $enquiry->id]);
    }

    /**
     * Handle cancelled checkout.
     */
    public function cancel(Request $request): RedirectResponse
    {
        $enquiry = $request->get('enquiry');

        Log::info('Onboarding checkout cancelled', [
            'enquiry_id' => $enquiry->id,
        ]);

        // Keep the order as pending - user can retry
        return redirect()
            ->route('onboarding.step6', ['uuid' => $enquiry->id])
            ->with('warning', 'Checkout cancelled. You can try again when ready.');
    }
}
