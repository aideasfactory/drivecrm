<?php

declare(strict_types=1);

namespace App\Actions\GiftVoucher;

use App\Enums\CreditActorSource;
use App\Enums\GiftVoucherEventType;
use App\Enums\GiftVoucherStatus;
use App\Enums\LearnerCreditEntryType;
use App\Models\GiftVoucher;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CancelGiftVoucherAction
{
    public function __construct(
        protected RemoveGiftVoucherValueAction $removeValue,
        protected RecordGiftVoucherEventAction $recordEvent,
        protected ExpireGiftVouchersAction $expireVouchers,
    ) {}

    /**
     * Cancel a voucher without refunding (GV-22). Unclaimed: the code stops
     * working. Claimed: the unspent credit from it is removed from the
     * learner's balance; anything already spent stays spent. No money moves
     * in Stripe — use a refund for that. Reason required and recorded.
     */
    public function __invoke(GiftVoucher $voucher, string $reason, User $actor): GiftVoucher
    {
        return DB::transaction(function () use ($voucher, $reason, $actor): GiftVoucher {
            if ($voucher->status === GiftVoucherStatus::Unclaimed && $voucher->isExpired()) {
                $this->expireVouchers->expireUnclaimedVoucher($voucher->id);
                $voucher->refresh();
            }

            $unspent = $this->removeValue->unspentPence($voucher);

            $locked = ($this->removeValue)($voucher, $unspent, LearnerCreditEntryType::VoucherCancelled, "Voucher {$voucher->code} cancelled: {$reason}", $actor);

            $locked->update([
                'status' => GiftVoucherStatus::Cancelled,
                'remaining_pence' => 0,
                'cancelled_at' => now(),
                'cancelled_by_user_id' => $actor->id,
                'cancellation_reason' => $reason,
            ]);

            ($this->recordEvent)($locked, GiftVoucherEventType::Cancelled, CreditActorSource::Staff, $actor, $unspent, $reason);

            return $locked;
        });
    }
}
