<?php

declare(strict_types=1);

namespace App\Actions\LearnerCredit;

use App\Enums\GiftVoucherStatus;
use App\Enums\LearnerCreditAllocationStatus;
use App\Models\GiftVoucher;
use App\Models\LearnerCreditLot;

class SyncGiftVoucherBalanceAction
{
    /**
     * Mirror a voucher lot's unspent value (spendable plus set aside) onto
     * its voucher, and move it between Claimed and Spent. Cancelled and
     * expired vouchers keep their status. Run inside the transaction that changed the lot.
     */
    public function __invoke(LearnerCreditLot $lot): void
    {
        if (! $lot->gift_voucher_id) {
            return;
        }

        $voucher = GiftVoucher::query()->whereKey($lot->gift_voucher_id)->first();

        if (! $voucher) {
            return;
        }

        $reserved = (int) $lot->allocations()
            ->where('status', LearnerCreditAllocationStatus::Reserved)
            ->sum('amount_pence');

        $unspent = (int) $lot->remaining_pence + $reserved;

        $status = $voucher->status;

        if (! in_array($status, [GiftVoucherStatus::Cancelled, GiftVoucherStatus::Expired], true)) {
            $status = $unspent > 0 ? GiftVoucherStatus::Claimed : GiftVoucherStatus::Spent;
        }

        $voucher->update(['remaining_pence' => $unspent, 'status' => $status]);
    }
}
