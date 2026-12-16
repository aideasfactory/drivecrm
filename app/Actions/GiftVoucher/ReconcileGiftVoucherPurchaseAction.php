<?php

declare(strict_types=1);

namespace App\Actions\GiftVoucher;

use App\Enums\CreditActorSource;
use App\Enums\GiftVoucherPurchaseStatus;
use App\Models\GiftVoucher;
use App\Models\GiftVoucherPurchase;
use App\Services\StripeService;

class ReconcileGiftVoucherPurchaseAction
{
    public function __construct(
        protected StripeService $stripeService,
        protected FulfilGiftVoucherPurchaseAction $fulfil,
    ) {}

    /**
     * Ask Stripe for the purchase's Checkout session and act on it: create
     * the voucher if it is paid, mark the purchase expired if the session
     * expired unpaid. Used by the success page and the reconcile command, so
     * a voucher is still created when a webhook is missed or fails.
     */
    public function __invoke(GiftVoucherPurchase $purchase, CreditActorSource $source = CreditActorSource::System): ?GiftVoucher
    {
        if ($purchase->giftVoucher) {
            return $purchase->giftVoucher;
        }

        if (! $purchase->stripe_checkout_session_id) {
            return null;
        }

        $session = $this->stripeService->retrieveCheckoutSession($purchase->stripe_checkout_session_id);

        if (! $session) {
            return null;
        }

        $voucher = ($this->fulfil)($session, $source);

        if (! $voucher && $session->status === 'expired' && $purchase->isPending()) {
            $purchase->update(['status' => GiftVoucherPurchaseStatus::Expired, 'expired_at' => now()]);
        }

        return $voucher;
    }
}
