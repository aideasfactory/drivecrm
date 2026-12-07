<?php

declare(strict_types=1);

namespace App\Actions\GiftVoucher;

use App\Enums\CreditActorSource;
use App\Enums\GiftVoucherEventType;
use App\Enums\GiftVoucherStatus;
use App\Enums\LearnerCreditEntryType;
use App\Models\GiftVoucher;
use App\Models\User;
use App\Services\StripeService;
use Illuminate\Support\Facades\DB;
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

            $result = $this->stripeService->refundPaymentIntent(
                $locked->stripe_payment_intent_id,
                $amountPence,
                "gift-voucher-{$locked->id}-refund-{$locked->refunded_pence}-{$amountPence}",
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
                    'cancellation_reason' => Str::limit("Refunded: {$reason}", 500, ''),
                ] : []),
            ]);

            ($this->recordEvent)($locked, GiftVoucherEventType::Refunded, CreditActorSource::Staff, $actor, $amountPence, $reason, $result['refund_id'] ?? null);

            return $locked;
        });
    }
}
