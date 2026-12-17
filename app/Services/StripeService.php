<?php

namespace App\Services;

use App\Exceptions\MissingStripeConnectAccountException;
use App\Models\Instructor;
use App\Models\Lesson;
use App\Models\LessonPayment;
use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use App\Support\BookingPayments;
use App\Support\PayoutDescriptions;
use App\Support\TestPassGuarantee;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Exception;
use Illuminate\Support\Facades\Log;
use Stripe\Account;
use Stripe\Checkout\Session;
use Stripe\Exception\ApiErrorException;
use Stripe\Price;
use Stripe\Product;
use Stripe\Stripe;
use Stripe\StripeClient;
use Stripe\Transfer;
use Stripe\Webhook;

class StripeService
{
    protected StripeClient $stripe;

    public function __construct()
    {
        // Set API key globally for all Stripe operations
        Stripe::setApiKey(config('services.stripe.secret'));

        $this->stripe = new StripeClient(config('services.stripe.secret'));
    }

    /**
     * Create a Stripe Connect Express account for an instructor.
     */
    public function createConnectAccount(Instructor $instructor): array
    {
        try {
            $account = $this->stripe->accounts->create([
                'type' => 'express',
                'country' => 'GB',
                'email' => $instructor->user->email,
                'capabilities' => [
                    'transfers' => ['requested' => true],
                ],
            ]);

            return [
                'success' => true,
                'account_id' => $account->id,
                'account' => $account,
            ];
        } catch (ApiErrorException $e) {
            Log::error('Stripe Connect account creation failed', [
                'instructor_id' => $instructor->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Generate an Account Link for instructor onboarding.
     */
    public function createAccountLink(Instructor $instructor, string $returnUrl, string $refreshUrl): array
    {
        try {
            $accountLink = $this->stripe->accountLinks->create([
                'account' => $instructor->stripe_account_id,
                'refresh_url' => $refreshUrl,
                'return_url' => $returnUrl,
                'type' => 'account_onboarding',
            ]);

            return [
                'success' => true,
                'url' => $accountLink->url,
            ];
        } catch (ApiErrorException $e) {
            $accountMissing = $this->isMissingConnectAccount($e);

            Log::error('Stripe Account Link creation failed', [
                'instructor_id' => $instructor->id,
                'stripe_account_id' => $instructor->stripe_account_id,
                'error' => $e->getMessage(),
                'account_missing' => $accountMissing,
            ]);

            return [
                'success' => false,
                'error' => $accountMissing
                    ? MissingStripeConnectAccountException::MESSAGE
                    : $e->getMessage(),
                'account_missing' => $accountMissing,
            ];
        }
    }

    /**
     * Stripe's "No such account" means the stored Connect id is not on the
     * platform these API keys use. Match the message rather than every
     * resource_missing error (those also cover customers, prices, and so on).
     */
    public function isMissingConnectAccount(ApiErrorException $exception): bool
    {
        return str_contains(strtolower($exception->getMessage()), 'no such account');
    }

    /**
     * Create a Stripe Product for a package.
     */
    public function createProduct(Package $package): array
    {
        try {
            $product = $this->stripe->products->create([
                'name' => $package->name,
                'description' => "{$package->lessons_count} driving lessons",
            ]);

            return [
                'success' => true,
                'product_id' => $product->id,
                'product' => $product,
            ];
        } catch (ApiErrorException $e) {
            Log::error('Stripe Product creation failed', [
                'package_id' => $package->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Create a Stripe Price for a package (upfront payment).
     */
    public function createPrice(Package $package): array
    {
        try {
            $price = $this->stripe->prices->create([
                'product' => $package->stripe_product_id,
                'unit_amount' => $package->total_price_pence,
                'currency' => 'gbp',
            ]);

            return [
                'success' => true,
                'price_id' => $price->id,
                'price' => $price,
            ];
        } catch (ApiErrorException $e) {
            Log::error('Stripe Price creation failed', [
                'package_id' => $package->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Create or retrieve Stripe Customer for a student.
     */
    public function createOrGetCustomer(User $student): array
    {
        try {
            Log::info('StripeService: Creating or retrieving Stripe customer', [
                'user_id' => $student->id,
                'user_email' => $student->email,
                'existing_stripe_customer_id' => $student->stripe_customer_id,
            ]);

            // If customer already exists, return it
            if ($student->stripe_customer_id) {
                Log::info('StripeService: Retrieving existing Stripe customer', [
                    'stripe_customer_id' => $student->stripe_customer_id,
                ]);

                $customer = $this->stripe->customers->retrieve($student->stripe_customer_id);

                Log::info('StripeService: Existing customer retrieved successfully', [
                    'customer_id' => $customer->id,
                    'customer_email' => $customer->email,
                ]);

                return [
                    'success' => true,
                    'customer_id' => $customer->id,
                    'customer' => $customer,
                ];
            }

            // Create new customer
            Log::info('StripeService: Creating new Stripe customer', [
                'user_id' => $student->id,
                'user_email' => $student->email,
                'user_name' => $student->name,
            ]);

            $studentProfile = $student->student;
            $assignedInstructor = $studentProfile?->instructor;

            $customer = $this->stripe->customers->create([
                'email' => $student->email,
                'name' => $student->name,
                'phone' => $studentProfile?->phone,
                'metadata' => [
                    'user_id' => $student->id,
                    'student_id' => $studentProfile?->id,
                    'instructor_id' => $assignedInstructor?->id,
                    'instructor_name' => $assignedInstructor?->user?->name,
                    'environment' => config('app.env'),
                ],
            ]);

            Log::info('StripeService: New customer created successfully', [
                'customer_id' => $customer->id,
                'customer_email' => $customer->email,
                'user_id' => $student->id,
            ]);

            return [
                'success' => true,
                'customer_id' => $customer->id,
                'customer' => $customer,
            ];
        } catch (ApiErrorException $e) {
            Log::error('StripeService: Customer creation/retrieval failed', [
                'user_id' => $student->id,
                'user_email' => $student->email,
                'error_type' => get_class($e),
                'error_message' => $e->getMessage(),
                'error_code' => $e->getStripeCode(),
                'error_trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Create a Checkout Session for student enrollment.
     *
     * $bookingSource identifies which flow produced the payment
     * ('onboarding', 'mobile_app', 'instructor_booking') for Dashboard triage.
     */
    public function createCheckoutSession(Order $order, Package $package, User $student, ?Instructor $instructor, string $successUrl, string $cancelUrl, string $bookingSource = 'web', ?CarbonInterface $expiresAt = null): array
    {
        if ($order->isWeekly()) {
            return $this->createFirstWeeklyPaymentCheckoutSession($order, $package, $student, $instructor, $successUrl, $cancelUrl, $bookingSource, $expiresAt);
        }

        try {
            // Use total_price_pence (package + booking fee + digital fees) when available,
            // otherwise fall back to package_total_price_pence for legacy orders
            $chargeAmountPence = $order->total_price_pence ?? $order->package_total_price_pence;
            $testPassGuaranteePence = $order->total_price_pence !== null ? (int) $order->test_pass_guarantee_pence : 0;

            $hasDiscount = $order->hasDiscount();
            $hasFeesOrDiscount = $order->total_price_pence !== null || $hasDiscount;

            Log::info('StripeService: Creating checkout session', [
                'order_id' => $order->id,
                'package_id' => $package->id,
                'package_name' => $package->name,
                'student_id' => $student->id,
                'student_email' => $student->email,
                'stripe_customer_id' => $student->stripe_customer_id,
                'stripe_price_id' => $package->stripe_price_id,
                'instructor_id' => $instructor?->id,
                'has_discount' => $hasDiscount,
                'discount_percentage' => $order->discount_percentage,
                'charge_amount_pence' => $chargeAmountPence,
                'booking_fee_pence' => $order->booking_fee_pence,
                'digital_fee_pence' => $order->digital_fee_pence,
            ]);

            // Always use price_data when fees are included or a discount is applied,
            // since the pre-created Stripe Price only reflects the base package price.
            // The guarantee add-on gets its own line below, so the package and fee
            // lines are built from the charge without it.
            $lineItems = $hasFeesOrDiscount
                ? $this->buildCheckoutLineItems($order, $package, $chargeAmountPence - $testPassGuaranteePence)
                : [['price' => $package->stripe_price_id, 'quantity' => 1]];

            // A free guarantee still gets a £0 line so the learner sees what they're getting.
            $includesFreeGuarantee = $testPassGuaranteePence === 0
                && $order->total_price_pence !== null
                && $order->includes_test_pass_guarantee;

            if ($testPassGuaranteePence > 0) {
                $lineItems[] = $this->checkoutLineItem($testPassGuaranteePence, ['product_data' => ['name' => 'Pass Your Test Guarantee']]);
            } elseif ($includesFreeGuarantee) {
                $lineItems[] = $this->checkoutLineItem(0, ['product_data' => [
                    'name' => 'Pass Your Test Guarantee',
                    'description' => 'Usually £'.number_format(TestPassGuarantee::price(), 2).' — included free',
                ]]);
            }

            // Gift credit pays part of the total: Stripe only charges what is left,
            // as one line that shows the full price and the credit taken off.
            if ($order->usesCredit()) {
                $lineItems = [$this->checkoutLineItem($order->amountDueByCardPence(), ['product_data' => [
                    'name' => "{$package->name} — left to pay after gift credit",
                    'description' => 'Total £'.number_format($chargeAmountPence / 100, 2).' (incl. fees), gift credit −£'.number_format($order->credit_applied_pence / 100, 2),
                ]])];
            }

            // Shared between the session and its PaymentIntent. Session metadata is
            // NOT propagated to the PaymentIntent/Charge by Stripe, and the Dashboard
            // payments list shows the PaymentIntent — so both get the full set.
            $metadata = [
                'order_id' => $order->id,
                'package_id' => $package->id,
                'package_name' => $package->name,
                'lessons_count' => $package->lessons_count,
                'student_id' => $student->id,
                'student_name' => $student->name,
                'student_email' => $student->email,
                'instructor_id' => $instructor?->id,
                'instructor_name' => $instructor?->user?->name,
                'payment_mode' => $order->payment_mode?->value,
                'booking_source' => $bookingSource,
                'booking_fee_pence' => $order->booking_fee_pence,
                'digital_fee_pence' => $order->digital_fee_pence,
                'discount_code_id' => $order->discount_code_id,
                'discount_percentage' => $order->discount_percentage,
                'discount_code' => $order->discount_code,
                'discount_pence' => $order->discount_pence,
                'includes_test_pass_guarantee' => $order->includes_test_pass_guarantee ? 'yes' : 'no',
                'test_pass_guarantee_pence' => $testPassGuaranteePence,
                'credit_applied_pence' => (int) $order->credit_applied_pence,
                'card_amount_pence' => $order->amountDueByCardPence(),
                'environment' => config('app.env'),
            ];

            $sessionData = [
                'mode' => 'payment',
                'customer' => $student->stripe_customer_id,
                'client_reference_id' => (string) $order->id,
                'line_items' => $lineItems,
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
                'metadata' => $metadata,
                'expires_at' => BookingPayments::stripeCheckoutExpiresAt($expiresAt ?? $order->payment_hold_expires_at)->getTimestamp(),
                ...$this->checkoutReceiptFields(
                    $order,
                    $student,
                    "Order #{$order->id} — {$package->name} — {$student->name}",
                    $metadata,
                ),
            ];

            Log::info('StripeService: Session data prepared', [
                'session_data' => $sessionData,
                'order_id' => $order->id,
            ]);

            // For instructor packages (not needed in Phase 1 upfront payment, but prepared for future)
            // Note: Platform holds funds and transfers per lesson after completion
            // This is handled in lesson completion, not at checkout

            Log::info('StripeService: Calling Stripe API to create session', [
                'order_id' => $order->id,
            ]);

            $session = $this->stripe->checkout->sessions->create($sessionData);

            Log::info('StripeService: Stripe session created successfully', [
                'session_id' => $session->id,
                'session_url' => $session->url,
                'payment_status' => $session->payment_status,
                'order_id' => $order->id,
            ]);

            return [
                'success' => true,
                'session_id' => $session->id,
                'session' => $session,
                'url' => $session->url,
            ];
        } catch (ApiErrorException $e) {
            Log::error('StripeService: Checkout Session creation failed', [
                'order_id' => $order->id,
                'package_id' => $package->id,
                'student_id' => $student->id,
                'stripe_customer_id' => $student->stripe_customer_id,
                'stripe_price_id' => $package->stripe_price_id,
                'error_type' => get_class($e),
                'error_message' => $e->getMessage(),
                'error_code' => $e->getStripeCode(),
                'error_trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Create a Checkout session for the first payment of a weekly order (the
     * earliest lesson's payment, including any Pass Your Test Guarantee). The
     * line items mirror the weekly invoice breakdown.
     *
     * @return array{success: bool, session_id?: string, session?: Session, url?: string, error?: string}
     */
    protected function createFirstWeeklyPaymentCheckoutSession(Order $order, Package $package, User $student, ?Instructor $instructor, string $successUrl, string $cancelUrl, string $bookingSource, ?CarbonInterface $expiresAt): array
    {
        $lessonPayment = $order->firstLessonPayment();

        if (! $lessonPayment || $lessonPayment->amount_pence <= 0) {
            Log::error('StripeService: Weekly order has no first lesson payment to take at checkout', [
                'order_id' => $order->id,
            ]);

            return ['success' => false, 'error' => 'This booking has no first payment to take.'];
        }

        $lesson = $lessonPayment->lesson;
        $packageName = $order->package_name ?? $package->name;
        $lessonDateLabel = trim(($lesson?->date?->format('d M Y') ?? '').' '.($lesson?->start_time?->format('H:i') ?? ''));
        $amountPence = (int) $lessonPayment->amount_pence;
        $breakdown = LessonPayment::weeklyBreakdown($order, $amountPence, (int) $lessonPayment->test_pass_guarantee_pence);

        $lineItems = array_map(fn (array $item) => [
            'price_data' => [
                'currency' => 'gbp',
                'unit_amount' => $item['amount'],
                'product_data' => ['name' => $item['description']],
            ],
            'quantity' => 1,
        ], $this->buildInvoiceLineItems($amountPence, $breakdown, $packageName, $lessonDateLabel));

        $metadata = [
            'order_id' => $order->id,
            'lesson_id' => $lessonPayment->lesson_id,
            'lesson_payment_id' => $lessonPayment->id,
            'package_id' => $package->id,
            'package_name' => $packageName,
            'lessons_count' => $order->package_lessons_count,
            'student_id' => $student->id,
            'student_name' => $student->name,
            'student_email' => $student->email,
            'instructor_id' => $instructor?->id,
            'instructor_name' => $instructor?->user?->name,
            'payment_mode' => $order->payment_mode?->value,
            'payment_kind' => 'first_weekly_payment',
            'booking_source' => $bookingSource,
            'discount_code' => $order->discount_code,
            'discount_pence' => $order->discount_pence,
            'includes_test_pass_guarantee' => $order->includes_test_pass_guarantee ? 'yes' : 'no',
            'test_pass_guarantee_pence' => (int) $lessonPayment->test_pass_guarantee_pence,
            'environment' => config('app.env'),
        ];

        try {
            $session = $this->stripe->checkout->sessions->create([
                'mode' => 'payment',
                'customer' => $student->stripe_customer_id,
                'client_reference_id' => (string) $order->id,
                'line_items' => $lineItems,
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
                'metadata' => $metadata,
                'expires_at' => BookingPayments::stripeCheckoutExpiresAt($expiresAt ?? $order->payment_hold_expires_at)->getTimestamp(),
                ...$this->checkoutReceiptFields(
                    $order,
                    $student,
                    "Order #{$order->id} — {$packageName} — first weekly payment — {$student->name}",
                    $metadata,
                ),
            ]);

            Log::info('StripeService: First weekly payment checkout session created', [
                'order_id' => $order->id,
                'lesson_payment_id' => $lessonPayment->id,
                'session_id' => $session->id,
                'amount_pence' => $amountPence,
            ]);

            return [
                'success' => true,
                'session_id' => $session->id,
                'session' => $session,
                'url' => $session->url,
            ];
        } catch (ApiErrorException $e) {
            Log::error('StripeService: First weekly payment checkout session failed', [
                'order_id' => $order->id,
                'lesson_payment_id' => $lessonPayment->id,
                'error' => $e->getMessage(),
            ]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Close a Checkout session so it can no longer be paid.
     *
     * Returns `released: true` when nothing can be paid on it any more (it was
     * open and is now expired, or had already expired). Returns `released:
     * false` with `status: open` when the session is still unpaid but Stripe
     * would not close it — the customer can still have the page open, and
     * Stripe will not accept an `expires_at` under 30 minutes. `status: null`
     * means Stripe could not be reached. `payment_status` and `payment_intent`
     * let the caller confirm a session that was paid.
     *
     * @return array{released: bool, status: string|null, payment_status: string|null, payment_intent: string|null}
     */
    public function expireCheckoutSession(string $sessionId): array
    {
        try {
            $session = $this->stripe->checkout->sessions->retrieve($sessionId);
        } catch (ApiErrorException $e) {
            Log::error('StripeService: Failed to expire checkout session', [
                'session_id' => $sessionId,
                'error' => $e->getMessage(),
            ]);

            return ['released' => false, 'status' => null, 'payment_status' => null, 'payment_intent' => null];
        }

        if ($session->status === 'open') {
            try {
                $session = $this->stripe->checkout->sessions->expire($sessionId);
            } catch (ApiErrorException $e) {
                Log::warning('StripeService: Open checkout session could not be expired', [
                    'session_id' => $sessionId,
                    'error' => $e->getMessage(),
                ]);

                return [
                    'released' => false,
                    'status' => 'open',
                    'payment_status' => $session->payment_status ?? null,
                    'payment_intent' => $this->checkoutPaymentIntentId($session),
                ];
            }
        }

        return [
            'released' => $session->status === 'expired',
            'status' => $session->status,
            'payment_status' => $session->payment_status ?? null,
            'payment_intent' => $this->checkoutPaymentIntentId($session),
        ];
    }

    /**
     * Checkout fields that make Stripe email the payer a paid invoice and a receipt
     * once the session is paid. Invoice metadata deliberately has no lesson id:
     * `invoice.paid` is for later weekly lesson invoices, and must not treat this
     * checkout invoice as one of those.
     *
     * @param  array<string, mixed>  $metadata
     * @return array{payment_intent_data: array<string, mixed>, invoice_creation: array<string, mixed>}
     */
    protected function checkoutReceiptFields(Order $order, User $student, string $description, array $metadata): array
    {
        $paymentIntent = [
            'description' => $description,
            'transfer_group' => "order_{$order->id}",
            'metadata' => $metadata,
        ];

        $receiptEmail = $this->checkoutReceiptEmail($order, $student);

        if ($receiptEmail !== null) {
            $paymentIntent['receipt_email'] = $receiptEmail;
        }

        return [
            'payment_intent_data' => $paymentIntent,
            'invoice_creation' => [
                'enabled' => true,
                'invoice_data' => [
                    'description' => $description,
                    'metadata' => [
                        'order_id' => (string) $order->id,
                        'source' => 'checkout',
                    ],
                ],
            ],
        ];
    }

    /**
     * Where Stripe should send the receipt: the contact who booked, otherwise the pupil.
     */
    protected function checkoutReceiptEmail(Order $order, User $student): ?string
    {
        $order->loadMissing('student');
        $profile = $order->student;

        $email = ($profile && ! $profile->owns_account && $profile->contact_email)
            ? $profile->contact_email
            : $student->email;

        $email = is_string($email) ? trim($email) : '';

        return $email !== '' ? $email : null;
    }

    protected function checkoutPaymentIntentId(Session $session): ?string
    {
        $paymentIntent = $session->payment_intent;

        if (is_string($paymentIntent) && $paymentIntent !== '') {
            return $paymentIntent;
        }

        if (is_object($paymentIntent) && isset($paymentIntent->id) && is_string($paymentIntent->id)) {
            return $paymentIntent->id;
        }

        return null;
    }

    /**
     * Build the Checkout line items for an order: the (possibly discounted or
     * uplifted) package price, then the booking fee and digital fee as their
     * own lines so the student sees the breakdown on the Stripe payment page
     * and receipt. Falls back to a single line for the full charge when the
     * stored components do not add up to it (e.g. legacy orders).
     *
     * @return list<array<string, mixed>>
     */
    protected function buildCheckoutLineItems(Order $order, Package $package, int $chargeAmountPence): array
    {
        $packagePence = (int) ($order->package_total_price_pence ?? 0);
        $bookingFeePence = (int) ($order->booking_fee_pence ?? 0);
        $digitalFeePence = (int) ($order->digital_fee_pence ?? 0);

        $packageProduct = $package->stripe_product_id
            ? ['product' => $package->stripe_product_id]
            : ['product_data' => ['name' => $package->name]];

        $isItemised = ($bookingFeePence > 0 || $digitalFeePence > 0)
            && $packagePence > 0
            && ($packagePence + $bookingFeePence + $digitalFeePence) === $chargeAmountPence;

        if (! $isItemised) {
            return [$this->checkoutLineItem($chargeAmountPence, $packageProduct)];
        }

        $lessonsCount = (int) ($order->package_lessons_count ?? $package->lessons_count);

        $lineItems = [$this->checkoutLineItem($packagePence, $packageProduct)];

        if ($bookingFeePence > 0) {
            $lineItems[] = $this->checkoutLineItem($bookingFeePence, ['product_data' => ['name' => 'Booking fee']]);
        }

        if ($digitalFeePence > 0) {
            $lineItems[] = $this->checkoutLineItem($digitalFeePence, ['product_data' => [
                'name' => 'Digital fee',
                'description' => "Digital services fee for {$lessonsCount} ".($lessonsCount === 1 ? 'lesson' : 'lessons'),
            ]]);
        }

        return $lineItems;
    }

    /**
     * @param  array<string, mixed>  $product  Either ['product' => id] or ['product_data' => [...]]
     * @return array<string, mixed>
     */
    protected function checkoutLineItem(int $amountPence, array $product): array
    {
        return [
            'price_data' => [
                'currency' => 'gbp',
                'unit_amount' => $amountPence,
                ...$product,
            ],
            'quantity' => 1,
        ];
    }

    /**
     * Create a Transfer to an instructor's connected account.
     *
     * When $sourceTransaction (a Stripe charge id) is provided, the transfer is tied to
     * that specific charge so Stripe draws against it rather than the general available
     * balance — this permits the transfer even when the platform balance is still pending.
     */
    public function createTransfer(Lesson $lesson, Instructor $instructor, int $amountPence, ?string $sourceTransaction = null): array
    {
        try {
            $order = $lesson->order;
            $studentUser = $order?->student?->user;
            $label = PayoutDescriptions::forLesson($lesson);

            $payload = [
                'amount' => $amountPence,
                'currency' => 'gbp',
                'destination' => $instructor->stripe_account_id,
                'description' => $label['description'],
                'metadata' => [
                    'lesson_id' => $lesson->id,
                    'lesson_date' => $lesson->date?->format('Y-m-d'),
                    'order_id' => $lesson->order_id,
                    'booking_ref' => $label['metadata']['booking_ref'] ?? null,
                    'instructor_id' => $instructor->id,
                    'instructor_name' => $instructor->user?->name,
                    'student_id' => $order?->student_id,
                    'student_name' => $studentUser?->name,
                    'learner_name' => $label['metadata']['learner_name'],
                    'environment' => config('app.env'),
                ],
            ];

            if ($lesson->order_id !== null) {
                $payload['transfer_group'] = "order_{$lesson->order_id}";
            }

            if ($sourceTransaction !== null) {
                $payload['source_transaction'] = $sourceTransaction;
            }

            $transfer = $this->stripe->transfers->create($payload);

            return [
                'success' => true,
                'transfer_id' => $transfer->id,
                'transfer' => $transfer,
            ];
        } catch (ApiErrorException $e) {
            Log::error('Stripe Transfer creation failed', [
                'lesson_id' => $lesson->id,
                'instructor_id' => $instructor->id,
                'amount_pence' => $amountPence,
                'error' => $e->getMessage(),
                'error_code' => $e->getStripeCode(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'error_code' => $e->getStripeCode(),
            ];
        }
    }

    /**
     * The payment a transfer created in the instructor's connected account
     * (`destination_payment`), or null if it can't be found. Never throws.
     */
    public function getTransferDestinationPaymentId(string $transferId): ?string
    {
        try {
            $transfer = $this->stripe->transfers->retrieve($transferId);
            $destinationPayment = $transfer->destination_payment;

            return is_string($destinationPayment) ? $destinationPayment : ($destinationPayment->id ?? null);
        } catch (ApiErrorException $e) {
            Log::warning('Stripe: could not retrieve transfer for payout label', [
                'transfer_id' => $transferId,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Put a description and metadata on the payment a transfer created in the
     * instructor's connected account. Stripe doesn't copy the transfer's own
     * description across, so without this the instructor only sees "Payment
     * from DRIVE+". Text only: never touches amounts. Never throws.
     *
     * @param  array<string, string>  $metadata
     */
    public function labelDestinationPayment(string $destinationPaymentId, string $connectedAccountId, string $description, array $metadata): bool
    {
        try {
            $this->stripe->charges->update(
                $destinationPaymentId,
                ['description' => $description, 'metadata' => $metadata],
                ['stripe_account' => $connectedAccountId],
            );

            return true;
        } catch (ApiErrorException $e) {
            Log::warning('Stripe: could not label instructor payment', [
                'destination_payment' => $destinationPaymentId,
                'connected_account' => $connectedAccountId,
                'error' => $e->getMessage(),
                'error_code' => $e->getStripeCode(),
            ]);

            return false;
        }
    }

    /**
     * Resolve the funding charge id for a PaymentIntent (upfront orders).
     *
     * Returns the PaymentIntent's `latest_charge` or null if it cannot be resolved.
     */
    public function getChargeIdForPaymentIntent(string $paymentIntentId): ?string
    {
        try {
            $paymentIntent = $this->stripe->paymentIntents->retrieve($paymentIntentId);

            return $paymentIntent->latest_charge ?: null;
        } catch (ApiErrorException $e) {
            Log::error('Stripe: Failed to resolve charge id for payment intent', [
                'payment_intent_id' => $paymentIntentId,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Resolve the funding charge id for an Invoice (weekly orders).
     *
     * Prefers the invoice's `charge`, falling back to the invoice's payment
     * intent `latest_charge`. Returns null if it cannot be resolved.
     */
    public function getChargeIdForInvoice(string $invoiceId): ?string
    {
        try {
            $invoice = $this->stripe->invoices->retrieve($invoiceId);

            if ($invoice->charge) {
                return $invoice->charge;
            }

            if ($invoice->payment_intent) {
                return $this->getChargeIdForPaymentIntent($invoice->payment_intent);
            }

            return null;
        } catch (ApiErrorException $e) {
            Log::error('Stripe: Failed to resolve charge id for invoice', [
                'invoice_id' => $invoiceId,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Stop a lesson invoice from being paid because its lesson was cancelled.
     * An open invoice is voided and a draft is deleted; an invoice already void
     * or uncollectible counts as stopped. A paid invoice is reported back so the
     * caller can treat the lesson as paid.
     *
     * @return array{status: 'voided'|'paid'|'failed', charge_id?: string|null}
     */
    public function voidInvoice(string $invoiceId): array
    {
        try {
            $invoice = $this->stripe->invoices->retrieve($invoiceId);

            if ($invoice->status === 'paid') {
                return ['status' => 'paid', 'charge_id' => $this->getChargeIdForInvoice($invoiceId)];
            }

            if ($invoice->status === 'open') {
                $invoice = $this->stripe->invoices->voidInvoice($invoiceId);
            } elseif ($invoice->status === 'draft') {
                $this->stripe->invoices->delete($invoiceId);

                return ['status' => 'voided'];
            }

            if (in_array($invoice->status, ['void', 'uncollectible'], true)) {
                return ['status' => 'voided'];
            }

            Log::warning('Stripe: Invoice could not be voided', [
                'invoice_id' => $invoiceId,
                'status' => $invoice->status,
            ]);

            return ['status' => 'failed'];
        } catch (ApiErrorException $e) {
            Log::error('Stripe: Failed to void invoice', [
                'invoice_id' => $invoiceId,
                'error' => $e->getMessage(),
            ]);

            return ['status' => 'failed'];
        }
    }

    /**
     * Verify Stripe webhook signature.
     */
    public function verifyWebhookSignature(string $payload, string $signature): array
    {
        try {
            $event = Webhook::constructEvent(
                $payload,
                $signature,
                config('services.stripe.webhook_secret')
            );

            return [
                'success' => true,
                'event' => $event,
            ];
        } catch (Exception $e) {
            Log::error('Webhook signature verification failed', [
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Retrieve a Stripe Account (for checking onboarding status).
     */
    public function retrieveAccount(string $accountId): array
    {
        try {
            $account = $this->stripe->accounts->retrieve($accountId);

            return [
                'success' => true,
                'account' => $account,
            ];
        } catch (ApiErrorException $e) {
            Log::error('Stripe Account retrieval failed', [
                'account_id' => $accountId,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Create a Stripe Invoice for a lesson payment.
     *
     * When $breakdown is provided (an array with 'lesson', 'booking_fee' and
     * 'digital_fee' pence integers that sum to $amountPence), separate
     * invoice items are created for each non-zero component so the student
     * sees a proper cost breakdown on the hosted invoice. Otherwise a single
     * line item is used.
     *
     * @param  array{lesson: int, booking_fee: int, digital_fee: int}|null  $breakdown
     */
    public function createInvoice(Lesson $lesson, User $student, int $amountPence, int $lessonPaymentId, ?array $breakdown = null): array
    {
        try {
            if ($amountPence <= 0) {
                Log::error('Cannot create invoice with zero or negative amount', [
                    'lesson_id' => $lesson->id,
                    'amount_pence' => $amountPence,
                ]);

                return ['success' => false, 'error' => 'Invoice amount must be greater than zero'];
            }

            $package = $lesson->order->package;
            $packageName = $lesson->order->package_name ?? ($package->name ?? 'Driving lessons');
            $lessonDateLabel = $lesson->date->format('d M Y').' '.$lesson->start_time->format('H:i');

            // Invoice is due the configured hours before the lesson starts
            // (matching LessonPayment::due_date), so an invoice sent a week
            // ahead is not marked overdue by Stripe after a day. Stripe rejects
            // past due dates, so invoices created inside that window fall back
            // to one hour from now.
            $dueDate = BookingPayments::weeklyPaymentDueAt(
                $lesson->date->toDateString(),
                $lesson->start_time->format('H:i')
            );

            if ($dueDate->isPast()) {
                $dueDate = CarbonImmutable::now()->addHour();
            }

            // Create draft invoice first, then attach the line item(s) to it
            $invoice = $this->stripe->invoices->create([
                'customer' => $student->stripe_customer_id,
                'auto_advance' => true,
                'collection_method' => 'send_invoice',
                'due_date' => $dueDate->getTimestamp(),
                'metadata' => [
                    'lesson_id' => $lesson->id,
                    'lesson_date' => $lesson->date?->format('Y-m-d'),
                    'lesson_payment_id' => $lessonPaymentId,
                    'order_id' => $lesson->order_id,
                    'payment_mode' => 'weekly',
                    'package_id' => $package?->id,
                    'package_name' => $packageName,
                    'student_id' => $lesson->order->student_id,
                    'student_name' => $student->name,
                    'student_email' => $student->email,
                    // The lesson's instructor, not the order's: a transfer moves
                    // the lessons to the new instructor but leaves the order as it was.
                    'instructor_id' => $lesson->instructor_id ?? $lesson->order->instructor_id,
                    'instructor_name' => ($lesson->instructor ?? $lesson->order->instructor)?->user?->name,
                    'environment' => config('app.env'),
                ],
            ]);

            $lineItems = $this->buildInvoiceLineItems(
                $amountPence,
                $breakdown,
                $packageName,
                $lessonDateLabel
            );

            $sharedMetadata = [
                'lesson_id' => $lesson->id,
                'lesson_payment_id' => $lessonPaymentId,
                'order_id' => $lesson->order_id,
                'package_id' => $package?->id,
            ];

            foreach ($lineItems as $lineItem) {
                $this->stripe->invoiceItems->create([
                    'customer' => $student->stripe_customer_id,
                    'invoice' => $invoice->id,
                    'amount' => $lineItem['amount'],
                    'currency' => 'gbp',
                    'description' => $lineItem['description'],
                    'metadata' => array_merge($sharedMetadata, [
                        'component' => $lineItem['component'],
                    ]),
                ]);
            }

            // Finalize the invoice to send it
            $invoice = $this->stripe->invoices->finalizeInvoice($invoice->id);

            return [
                'success' => true,
                'invoice_id' => $invoice->id,
                'invoice' => $invoice,
                'hosted_invoice_url' => $invoice->hosted_invoice_url,
            ];
        } catch (ApiErrorException $e) {
            Log::error('Stripe Invoice creation failed', [
                'lesson_id' => $lesson->id,
                'amount_pence' => $amountPence,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Build the invoice line items for a lesson payment. If a breakdown is
     * provided with non-zero fee components, each becomes its own itemised
     * line so the student sees the cost breakdown on the hosted invoice.
     * If the breakdown is missing or has no fee components, a single
     * "lesson payment" line item is returned.
     *
     * @param  array{lesson: int, booking_fee: int, digital_fee: int, test_pass_guarantee?: int}|null  $breakdown
     * @return list<array{amount: int, description: string, component: string}>
     */
    protected function buildInvoiceLineItems(int $amountPence, ?array $breakdown, string $packageName, string $lessonDateLabel): array
    {
        $lessonComponent = (int) ($breakdown['lesson'] ?? 0);
        $bookingComponent = (int) ($breakdown['booking_fee'] ?? 0);
        $digitalComponent = (int) ($breakdown['digital_fee'] ?? 0);
        $guaranteeComponent = (int) ($breakdown['test_pass_guarantee'] ?? 0);

        $hasBreakdown = $breakdown !== null
            && ($bookingComponent > 0 || $digitalComponent > 0 || $guaranteeComponent > 0)
            && ($lessonComponent + $bookingComponent + $digitalComponent + $guaranteeComponent) === $amountPence;

        if (! $hasBreakdown) {
            return [[
                'amount' => $amountPence,
                'description' => "Lesson payment for {$packageName} - {$lessonDateLabel}",
                'component' => 'lesson_payment',
            ]];
        }

        $items = [];

        if ($lessonComponent > 0) {
            $items[] = [
                'amount' => $lessonComponent,
                'description' => "Lesson cost — {$packageName} on {$lessonDateLabel}",
                'component' => 'lesson',
            ];
        }

        if ($bookingComponent > 0) {
            $items[] = [
                'amount' => $bookingComponent,
                'description' => 'Booking fee (weekly instalment)',
                'component' => 'booking_fee',
            ];
        }

        if ($digitalComponent > 0) {
            $items[] = [
                'amount' => $digitalComponent,
                'description' => 'Digital services fee (weekly instalment)',
                'component' => 'digital_fee',
            ];
        }

        if ($guaranteeComponent > 0) {
            $items[] = [
                'amount' => $guaranteeComponent,
                'description' => 'Pass Your Test Guarantee',
                'component' => 'test_pass_guarantee',
            ];
        }

        return $items;
    }

    /**
     * Check a gift voucher Stripe Price: it must be an active, one-off GBP
     * price for exactly the voucher amount, so the page shows what Stripe charges.
     */
    public function isValidGiftVoucherPrice(string $priceId, int $amountPence): bool
    {
        try {
            $price = $this->stripe->prices->retrieve($priceId);

            return $price->active
                && $price->currency === 'gbp'
                && $price->type === 'one_time'
                && (int) $price->unit_amount === $amountPence;
        } catch (ApiErrorException $e) {
            Log::error('Failed to retrieve gift voucher price', ['price_id' => $priceId, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Create the Checkout session for a gift voucher purchase on the main
     * DRIVE account. No payment method types are forced, so Klarna and other
     * methods appear whenever Stripe's own settings offer them.
     *
     * @param  array<string, scalar|null>  $metadata
     * @return array{success: bool, session_id?: string, url?: string, error?: string}
     */
    public function createGiftVoucherCheckoutSession(string $priceId, string $buyerEmail, string $description, array $metadata, string $successUrl, string $cancelUrl): array
    {
        try {
            $session = $this->stripe->checkout->sessions->create([
                'mode' => 'payment',
                'line_items' => [['price' => $priceId, 'quantity' => 1]],
                'customer_email' => $buyerEmail,
                'client_reference_id' => (string) ($metadata['gift_voucher_purchase_id'] ?? ''),
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
                'metadata' => $metadata,
                'payment_intent_data' => [
                    'description' => $description,
                    'metadata' => $metadata,
                ],
            ]);

            return ['success' => true, 'session_id' => $session->id, 'url' => $session->url];
        } catch (ApiErrorException $e) {
            Log::error('Failed to create gift voucher checkout session', ['error' => $e->getMessage(), 'metadata' => $metadata]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function retrieveCheckoutSession(string $sessionId): ?Session
    {
        try {
            return $this->stripe->checkout->sessions->retrieve($sessionId);
        } catch (ApiErrorException $e) {
            Log::error('Failed to retrieve checkout session', ['session_id' => $sessionId, 'error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Refund part or all of a payment. The idempotency key stops a retried
     * request refunding twice.
     *
     * @param  array<string, scalar|null>  $metadata
     * @return array{success: bool, refund_id?: string, error?: string}
     */
    public function refundPaymentIntent(string $paymentIntentId, int $amountPence, string $idempotencyKey, array $metadata = []): array
    {
        try {
            $refund = $this->stripe->refunds->create([
                'payment_intent' => $paymentIntentId,
                'amount' => $amountPence,
                'metadata' => $metadata,
            ], ['idempotency_key' => $idempotencyKey]);

            if (in_array($refund->status, ['failed', 'canceled'], true)) {
                Log::error('Stripe refund not completed', ['payment_intent' => $paymentIntentId, 'refund' => $refund->id, 'status' => $refund->status]);

                return ['success' => false, 'refund_id' => $refund->id, 'error' => "Refund {$refund->status}"];
            }

            return ['success' => true, 'refund_id' => $refund->id];
        } catch (ApiErrorException $e) {
            Log::error('Stripe refund failed', ['payment_intent' => $paymentIntentId, 'amount_pence' => $amountPence, 'error' => $e->getMessage()]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * The live (not failed or cancelled) refunds Stripe holds for one gift
     * voucher, matched by the `gift_voucher_id` metadata set when refunding.
     * Read-only. Returns null when Stripe cannot be reached, so callers can
     * refuse to refund rather than risk refunding twice.
     *
     * @return list<array{id: string, amount_pence: int, status: string}>|null
     */
    public function listGiftVoucherRefunds(string $paymentIntentId, int $giftVoucherId): ?array
    {
        try {
            $refunds = [];
            $page = $this->stripe->refunds->all(['payment_intent' => $paymentIntentId, 'limit' => 100]);

            foreach ($page->autoPagingIterator() as $refund) {
                if ((string) ($refund->metadata['gift_voucher_id'] ?? '') !== (string) $giftVoucherId) {
                    continue;
                }

                if (in_array($refund->status, ['failed', 'canceled'], true)) {
                    continue;
                }

                $refunds[] = ['id' => (string) $refund->id, 'amount_pence' => (int) $refund->amount, 'status' => (string) $refund->status];
            }

            return $refunds;
        } catch (ApiErrorException $e) {
            Log::error('Failed to list gift voucher refunds', ['payment_intent' => $paymentIntentId, 'gift_voucher_id' => $giftVoucherId, 'error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Get the raw Stripe client for advanced operations.
     */
    public function getClient(): StripeClient
    {
        return $this->stripe;
    }
}
