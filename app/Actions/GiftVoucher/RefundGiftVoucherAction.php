<?php

declare(strict_types=1);

namespace App\Actions\GiftVoucher;

use App\Enums\CreditActorSource;
use App\Enums\GiftVoucherEventType;
use App\Enums\GiftVoucherStatus;
use App\Enums\LearnerCreditEntryType;
use App\Models\GiftVoucher;
use App\Models\GiftVoucherEvent;
use App\Models\User;
use App\Services\StripeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RefundGiftVoucherAction
{
    public function __construct(
        protected RemoveGiftVoucherValueAction $removeValue,
        protected RecordGiftVoucherEventAction $recordEvent,
        protected StripeService $stripeService,
    ) {}

    /**
     * Refund part or all of a voucher to the buyer's card through Stripe
     * (GV-23). Never more than was paid and is still unspent; the refunded
     * value is taken off the voucher (or the learner's credit from it). A
     * refund that leaves nothing unspent cancels the voucher, so its code
     * stops working. No cooling-off window is enforced in code: staff apply
     * the agreed policy. Reason required; the Stripe refund id is recorded.
     *
     * @throws ValidationException
     */
    public function __invoke(GiftVoucher $voucher, int $amountPence, string $reason, User $actor): GiftVoucher
    {
        if ($amountPence <= 0) {
            throw ValidationException::withMessages(['amount_pence' => 'Enter an amount to refund.']);
        }

        if (! $voucher->stripe_payment_intent_id) {
            throw ValidationException::withMessages(['voucher' => 'This voucher has no Stripe payment to refund.']);
        }

        return DB::transaction(function () use ($voucher, $amountPence, $reason, $actor): GiftVoucher {
            $locked = ($this->removeValue)($voucher, $amountPence, LearnerCreditEntryType::VoucherRefunded, "Voucher {$voucher->code} refunded: {$reason}", $actor);

            $result = $this->unrecordedStripeRefund($locked, $amountPence) ?? $this->stripeService->refundPaymentIntent(
                $locked->stripe_payment_intent_id,
                $amountPence,
                "gift-voucher-{$locked->id}-refund-".Str::uuid(),
                ['gift_voucher_id' => $locked->id, 'code' => $locked->code, 'refunded_by' => $actor->id],
            );

            if (! $result['success']) {
                throw ValidationException::withMessages(['voucher' => 'Stripe could not refund this payment: '.($result['error'] ?? 'unknown error')]);
            }

            $unspentAfter = $this->removeValue->unspentPence($locked);
            $cancel = $unspentAfter === 0;

            $locked->update([
                'refunded_pence' => $locked->refunded_pence + $amountPence,
                ...($cancel ? [
                    'status' => GiftVoucherStatus::Cancelled,
                    'remaining_pence' => 0,
                    'cancelled_at' => now(),
                    'cancelled_by_user_id' => $actor->id,
                    'cancellation_reason' => Str::substr("Refunded: {$reason}", 0, 500),
                ] : []),
            ]);

            ($this->recordEvent)($locked, GiftVoucherEventType::Refunded, CreditActorSource::Staff, $actor, $amountPence, $reason, $result['refund_id'] ?? null);

            return $locked;
        });
    }

    /**
     * Stripe is checked before refunding, so money is never refunded twice.
     * The Stripe call runs inside this transaction: if Stripe refunded but
     * the transaction then failed, the refund exists in Stripe with no record
     * here and the voucher still holds the value. A retry for that same
     * amount adopts the existing refund instead of sending another. Any other
     * unrecorded refund (or Stripe being unreachable) blocks the refund until
     * staff check Stripe.
     *
     * Returns a refund result to record in place of a new Stripe refund, or
     * null when nothing is unrecorded and a new refund can be sent.
     *
     * @return array{success: true, refund_id: string}|null
     *
     * @throws ValidationException
     */
    protected function unrecordedStripeRefund(GiftVoucher $voucher, int $amountPence): ?array
    {
        $stripeRefunds = $this->stripeService->listGiftVoucherRefunds($voucher->stripe_payment_intent_id, $voucher->id);

        if ($stripeRefunds === null) {
            throw ValidationException::withMessages(['voucher' => 'Could not check Stripe for earlier refunds. Nothing was refunded. Try again in a moment.']);
        }

        $recordedIds = GiftVoucherEvent::query()
            ->where('gift_voucher_id', $voucher->id)
            ->where('type', GiftVoucherEventType::Refunded)
            ->whereNotNull('stripe_reference')
            ->pluck('stripe_reference')
            ->all();

        $unrecorded = array_values(array_filter(
            $stripeRefunds,
            fn (array $refund): bool => ! in_array($refund['id'], $recordedIds, true),
        ));

        if ($unrecorded === []) {
            return null;
        }

        if (count($unrecorded) === 1 && $unrecorded[0]['amount_pence'] === $amountPence) {
            Log::warning('Gift voucher refund: adopting a Stripe refund that was never recorded', [
                'gift_voucher_id' => $voucher->id,
                'refund_id' => $unrecorded[0]['id'],
                'amount_pence' => $amountPence,
            ]);

            return ['success' => true, 'refund_id' => $unrecorded[0]['id']];
        }

        Log::critical('Gift voucher refund blocked: Stripe holds refunds not recorded in DRIVE', [
            'gift_voucher_id' => $voucher->id,
            'unrecorded' => $unrecorded,
            'requested_pence' => $amountPence,
        ]);

        $unrecordedPence = array_sum(array_column($unrecorded, 'amount_pence'));

        throw ValidationException::withMessages([
            'voucher' => 'Stripe already shows £'.number_format($unrecordedPence / 100, 2).' refunded on this voucher that is not recorded here. Nothing was refunded. Check the payment in Stripe before trying again.',
        ]);
    }
}
