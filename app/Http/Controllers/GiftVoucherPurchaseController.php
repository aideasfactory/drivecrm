<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\GiftVoucher\StartGiftVoucherPurchaseRequest;
use App\Services\GiftVoucherService;
use App\Support\GiftVouchers;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public gift voucher page (GV-01, GV-02, GV-26, GV-03). No account needed;
 * shareable as a marketing link.
 */
class GiftVoucherPurchaseController extends Controller
{
    public function __construct(
        protected GiftVoucherService $giftVoucherService,
    ) {}

    public function show(Request $request): Response
    {
        return Inertia::render('GiftVouchers/Buy', [
            'appName' => config('app.name'),
            'amounts' => collect(GiftVouchers::offeredPrices())
                ->keys()
                ->map(fn (int $pence): array => ['amount_pence' => $pence, 'label' => GiftVouchers::formatPence($pence)])
                ->values(),
            'messageMaxLength' => GiftVouchers::messageMaxLength(),
            'cancelled' => $request->boolean('cancelled'),
            'onboardingUrl' => route('onboarding.start'),
        ]);
    }

    /**
     * Start Stripe Checkout for the chosen amount.
     */
    public function store(StartGiftVoucherPurchaseRequest $request): HttpResponse
    {
        $result = $this->giftVoucherService->startPurchase($request->validated());

        return Inertia::location($result['checkout_url']);
    }

    /**
     * Stripe success redirect. Confirms with Stripe directly so the voucher
     * is created even if the webhook is late; refreshing is safe.
     */
    public function success(Request $request): Response
    {
        $sessionId = $request->query('session_id');
        $purchase = is_string($sessionId) && $sessionId !== ''
            ? $this->giftVoucherService->reconcileSession($sessionId)
            : null;

        $voucher = $purchase?->giftVoucher;

        return Inertia::render('GiftVouchers/Success', [
            'appName' => config('app.name'),
            'found' => $purchase !== null,
            'paid' => $voucher !== null,
            'amount' => $purchase ? GiftVouchers::formatPence($purchase->amount_pence) : null,
            'expiresOn' => $voucher ? GiftVouchers::formatDate($voucher->expires_at) : null,
            'sentTo' => $purchase?->voucherRecipient()['email'],
            'isGift' => (bool) $purchase?->send_as_gift,
            'buyerEmail' => $purchase?->buyer_email,
            'buyUrl' => route('gift-vouchers.show'),
        ]);
    }
}
