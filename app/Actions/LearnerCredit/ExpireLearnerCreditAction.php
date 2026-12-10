<?php

declare(strict_types=1);

namespace App\Actions\LearnerCredit;

use App\Enums\CreditActorSource;
use App\Enums\GiftVoucherStatus;
use App\Enums\LearnerCreditAllocationStatus;
use App\Enums\LearnerCreditEntryType;
use App\Models\GiftVoucher;
use App\Models\LearnerCreditAccount;
use App\Models\LearnerCreditLot;

class ExpireLearnerCreditAction
{
    public function __construct(
        protected RecordLearnerCreditEntryAction $recordEntry,
        protected SyncGiftVoucherBalanceAction $syncVoucher,
    ) {}

    /**
     * Take spendable credit that is past its end date off the learner's
     * balance, one "Expired" history line per lapsed lot. Credit set aside
     * for a checkout in progress is not touched; if that checkout is later
     * released, the release calls this again and it lapses then. A voucher
     * with nothing left on the learner's account becomes Expired.
     *
     * The caller must hold the account lock (`LockLearnerCreditAccountAction`)
     * inside a transaction. Returns the credit lapsed in pence.
     */
    public function __invoke(LearnerCreditAccount $lockedAccount): int
    {
        $lots = LearnerCreditLot::query()
            ->where('learner_credit_account_id', $lockedAccount->id)
            ->lapsed()
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $lapsedTotal = 0;

        foreach ($lots as $lot) {
            $amount = $lot->remaining_pence;

            $lot->update(['remaining_pence' => 0]);

            $lockedAccount->update(['available_pence' => max(0, $lockedAccount->available_pence - $amount)]);
            $lapsedTotal += $amount;

            $voucher = $lot->gift_voucher_id ? GiftVoucher::query()->whereKey($lot->gift_voucher_id)->first() : null;

            ($this->recordEntry)(
                $lockedAccount,
                LearnerCreditEntryType::Expired,
                $amount,
                CreditActorSource::System,
                reason: $voucher
                    ? "Voucher {$voucher->code} expired"
                    : 'Credit expired',
                giftVoucherId: $voucher?->id,
                metadata: [
                    'learner_credit_lot_id' => $lot->id,
                    'expires_at' => $lot->expires_at?->toIso8601String(),
                ],
            );

            if ($voucher) {
                $this->markVoucherExpired($voucher, $lot, $amount);
            }
        }

        return $lapsedTotal;
    }

    protected function markVoucherExpired(GiftVoucher $voucher, LearnerCreditLot $lot, int $amount): void
    {
        ($this->syncVoucher)($lot->refresh());

        $voucher->refresh();

        $stillReserved = $lot->allocations()->where('status', LearnerCreditAllocationStatus::Reserved)->exists();

        $voucher->update([
            'expired_pence' => $voucher->expired_pence + $amount,
            'status' => $voucher->isCancelled() || $stillReserved ? $voucher->status : GiftVoucherStatus::Expired,
            'expired_at' => $voucher->expired_at ?? now(),
        ]);
    }
}
