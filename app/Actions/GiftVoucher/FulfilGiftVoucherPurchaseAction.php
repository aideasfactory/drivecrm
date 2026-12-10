<?php

declare(strict_types=1);

namespace App\Actions\GiftVoucher;

use App\Enums\CreditActorSource;
use App\Enums\GiftVoucherEventType;
use App\Enums\GiftVoucherPurchaseStatus;
use App\Enums\GiftVoucherStatus;
use App\Models\GiftVoucher;
use App\Models\GiftVoucherPurchase;
use App\Support\GiftVouchers;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FulfilGiftVoucherPurchaseAction
{
    public function __construct(
        protected RecordGiftVoucherEventAction $recordEvent,
        protected SendGiftVoucherEmailsAction $sendEmails,
    ) {}

    /**
     * Create the voucher for a Stripe Checkout session once Stripe says it is
     * paid, then email it. Idempotent: the purchase row is locked and the
     * voucher's purchase id and session id are unique, so the webhook, the
     * success page and the reconcile command can all call this, any number
     * of times, and only one voucher is ever created. Emails are only sent
     * once (tracked on the voucher) and retried later if they failed.
     *
     * Returns the voucher, or null when the session is not paid (yet).
     */
    public function __invoke(object $session, CreditActorSource $source): ?GiftVoucher
    {
        $purchaseId = (string) ($session->metadata->gift_voucher_purchase_id ?? '');

        if ($purchaseId === '' || ($session->metadata->type ?? null) !== GiftVouchers::STRIPE_METADATA_TYPE) {
            return null;
        }

        if (($session->payment_status ?? null) !== 'paid') {
            Log::info('Gift voucher session not paid yet', ['session_id' => $session->id, 'payment_status' => $session->payment_status ?? null]);

            return null;
        }

        try {
            $voucher = DB::transaction(fn (): ?GiftVoucher => $this->createVoucher($purchaseId, $session, $source));
        } catch (UniqueConstraintViolationException) {
            $voucher = GiftVoucher::query()->where('stripe_checkout_session_id', $session->id)->first();
        }

        if ($voucher) {
            ($this->sendEmails)($voucher);
        }

        return $voucher;
    }

    protected function createVoucher(string $purchaseId, object $session, CreditActorSource $source): ?GiftVoucher
    {
        $purchase = GiftVoucherPurchase::query()->whereKey($purchaseId)->lockForUpdate()->first();

        if (! $purchase || ($purchase->stripe_checkout_session_id && $purchase->stripe_checkout_session_id !== $session->id)) {
            Log::warning('Gift voucher session does not match its purchase', ['session_id' => $session->id, 'purchase_id' => $purchaseId]);

            return null;
        }

        $existing = GiftVoucher::query()->where('gift_voucher_purchase_id', $purchase->id)->first();

        if ($existing) {
            return $existing;
        }

        $paidPence = (int) ($session->amount_total ?? $purchase->amount_pence);

        if ($paidPence !== $purchase->amount_pence) {
            Log::critical('Gift voucher paid amount differs from the chosen amount — voucher created for the amount paid', [
                'purchase_id' => $purchase->id,
                'session_id' => $session->id,
                'chosen_pence' => $purchase->amount_pence,
                'paid_pence' => $paidPence,
            ]);
        }

        $paymentIntentId = is_string($session->payment_intent ?? null)
            ? $session->payment_intent
            : ($session->payment_intent->id ?? null);

        $purchase->update([
            'status' => GiftVoucherPurchaseStatus::Paid,
            'stripe_checkout_session_id' => $session->id,
            'stripe_payment_intent_id' => $paymentIntentId,
            'paid_at' => now(),
        ]);

        $purchasedAt = now();

        $voucher = GiftVoucher::create([
            'gift_voucher_purchase_id' => $purchase->id,
            'code' => $this->uniqueCode(),
            'amount_pence' => $paidPence,
            'remaining_pence' => $paidPence,
            'status' => GiftVoucherStatus::Unclaimed,
            'stripe_checkout_session_id' => $session->id,
            'stripe_payment_intent_id' => $paymentIntentId,
            'purchased_at' => $purchasedAt,
            'expires_at' => GiftVouchers::expiryFrom($purchasedAt),
        ]);

        ($this->recordEvent)(
            $voucher,
            GiftVoucherEventType::Purchased,
            $source,
            amountPence: $paidPence,
            stripeReference: $paymentIntentId ?? $session->id,
            metadata: ['checkout_session_id' => $session->id, 'confirmed_by' => $source->value],
        );

        Log::info('Gift voucher created', ['gift_voucher_id' => $voucher->id, 'purchase_id' => $purchase->id, 'source' => $source->value]);

        return $voucher;
    }

    protected function uniqueCode(): string
    {
        do {
            $code = GiftVouchers::generateCode();
        } while (GiftVoucher::query()->where('code', $code)->exists());

        return $code;
    }
}
