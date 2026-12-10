<?php

declare(strict_types=1);

namespace App\Services;

use App\Actions\GiftVoucher\CancelGiftVoucherAction;
use App\Actions\GiftVoucher\CreateGiftVoucherCheckoutAction;
use App\Actions\GiftVoucher\ExpireGiftVouchersAction;
use App\Actions\GiftVoucher\FulfilGiftVoucherPurchaseAction;
use App\Actions\GiftVoucher\ReconcileGiftVoucherPurchaseAction;
use App\Actions\GiftVoucher\RefundGiftVoucherAction;
use App\Actions\GiftVoucher\RemoveGiftVoucherValueAction;
use App\Actions\GiftVoucher\SendGiftVoucherEmailsAction;
use App\Enums\CreditActorSource;
use App\Enums\GiftVoucherPurchaseStatus;
use App\Enums\GiftVoucherStatus;
use App\Models\GiftVoucher;
use App\Models\GiftVoucherPurchase;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class GiftVoucherService extends BaseService
{
    public function __construct(
        protected CreateGiftVoucherCheckoutAction $createCheckout,
        protected FulfilGiftVoucherPurchaseAction $fulfil,
        protected ReconcileGiftVoucherPurchaseAction $reconcile,
        protected SendGiftVoucherEmailsAction $sendEmails,
        protected CancelGiftVoucherAction $cancel,
        protected RefundGiftVoucherAction $refund,
        protected RemoveGiftVoucherValueAction $removeValue,
        protected ExpireGiftVouchersAction $expire,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{purchase: GiftVoucherPurchase, checkout_url: string}
     */
    public function startPurchase(array $data): array
    {
        return ($this->createCheckout)($data);
    }

    /**
     * Webhook: a voucher Checkout session completed or its delayed payment
     * succeeded (e.g. Klarna).
     */
    public function fulfilFromSession(object $session): ?GiftVoucher
    {
        return ($this->fulfil)($session, CreditActorSource::Stripe);
    }

    /**
     * Webhook: a voucher Checkout session expired unpaid.
     */
    public function expireFromSession(object $session): void
    {
        GiftVoucherPurchase::query()
            ->where('stripe_checkout_session_id', $session->id)
            ->where('status', GiftVoucherPurchaseStatus::Pending)
            ->update(['status' => GiftVoucherPurchaseStatus::Expired, 'expired_at' => now()]);
    }

    /**
     * Success page: confirm with Stripe straight away rather than wait for
     * the webhook.
     */
    public function reconcileSession(string $sessionId): ?GiftVoucherPurchase
    {
        $purchase = GiftVoucherPurchase::query()->where('stripe_checkout_session_id', $sessionId)->first();

        if ($purchase) {
            ($this->reconcile)($purchase, CreditActorSource::System);
        }

        return $purchase?->refresh();
    }

    /**
     * Safety net for missed webhooks: reconcile recent pending purchases and
     * retry any voucher email that failed to send.
     *
     * @return array{checked: int, created: int, emails_retried: int}
     */
    public function reconcilePending(): array
    {
        $since = now()->subDays((int) config('gift_vouchers.reconcile_days', 7));
        $checked = 0;
        $created = 0;

        GiftVoucherPurchase::query()
            ->where('status', GiftVoucherPurchaseStatus::Pending)
            ->whereNotNull('stripe_checkout_session_id')
            ->where('created_at', '>=', $since)
            ->where('created_at', '<=', now()->subMinutes(5))
            ->orderBy('created_at')
            ->each(function (GiftVoucherPurchase $purchase) use (&$checked, &$created): void {
                $checked++;

                if (($this->reconcile)($purchase, CreditActorSource::System)) {
                    $created++;
                }
            });

        $retried = 0;

        GiftVoucher::query()
            ->where('created_at', '>=', $since)
            ->where(fn (Builder $query) => $query->whereNull('voucher_emailed_at')
                ->orWhere(fn (Builder $gift) => $gift->whereNull('receipt_emailed_at')
                    ->whereHas('purchase', fn (Builder $purchase) => $purchase->where('send_as_gift', true))))
            ->with('purchase')
            ->each(function (GiftVoucher $voucher) use (&$retried): void {
                $retried++;
                ($this->sendEmails)($voucher);
            });

        return ['checked' => $checked, 'created' => $created, 'emails_retried' => $retried];
    }

    /**
     * Lapse unclaimed vouchers and learner credit past their end date
     * (12 months from purchase, or from the day credit was added by hand).
     *
     * @return array{vouchers: int, voucher_pence: int, accounts: int, credit_pence: int}
     */
    public function expireLapsed(): array
    {
        return ($this->expire)();
    }

    /**
     * CRM list with search across code, buyer, recipient, emails, learner
     * and Stripe references.
     */
    public function search(?string $search, ?GiftVoucherStatus $status, int $perPage = 25): LengthAwarePaginator
    {
        $term = trim((string) $search);

        return GiftVoucher::query()
            ->with(['purchase', 'claimedBy:id,first_name,surname,email'])
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->when($term !== '', function (Builder $query) use ($term): void {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
                $code = GiftVoucher::normaliseCode($term);

                $query->where(function (Builder $query) use ($like, $code): void {
                    $query->where('stripe_checkout_session_id', 'like', $like)
                        ->orWhere('stripe_payment_intent_id', 'like', $like)
                        ->when($code !== '', fn (Builder $q) => $q->orWhere('code', 'like', '%'.$code.'%'))
                        ->orWhereHas('purchase', fn (Builder $purchase) => $purchase
                            ->where('buyer_name', 'like', $like)
                            ->orWhere('buyer_email', 'like', $like)
                            ->orWhere('recipient_name', 'like', $like)
                            ->orWhere('recipient_email', 'like', $like))
                        ->orWhereHas('claimedBy', fn (Builder $student) => $student
                            ->where('first_name', 'like', $like)
                            ->orWhere('surname', 'like', $like)
                            ->orWhere('email', 'like', $like)
                            ->orWhereRaw("CONCAT(first_name, ' ', surname) like ?", [$like]));
                });
            })
            ->latest('purchased_at')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function unspentPence(GiftVoucher $voucher): int
    {
        return $this->removeValue->unspentPence($voucher);
    }

    /**
     * @param  'voucher'|'receipt'  $email
     * @param  'recipient'|'buyer'|null  $to
     */
    public function resend(GiftVoucher $voucher, string $email, User $actor, ?string $to = null): string
    {
        return $this->sendEmails->resend($voucher->loadMissing('purchase'), $email, $actor, $to);
    }

    public function cancelVoucher(GiftVoucher $voucher, string $reason, User $actor): GiftVoucher
    {
        return ($this->cancel)($voucher, $reason, $actor);
    }

    public function refundVoucher(GiftVoucher $voucher, int $amountPence, string $reason, User $actor): GiftVoucher
    {
        return ($this->refund)($voucher, $amountPence, $reason, $actor);
    }
}
