<?php

declare(strict_types=1);

namespace App\Actions\GiftVoucher;

use App\Actions\LearnerCredit\LockLearnerCreditAccountAction;
use App\Actions\LearnerCredit\RecordLearnerCreditEntryAction;
use App\Actions\LearnerCredit\SyncGiftVoucherBalanceAction;
use App\Enums\CreditActorSource;
use App\Enums\GiftVoucherStatus;
use App\Enums\LearnerCreditAllocationStatus;
use App\Enums\LearnerCreditEntryType;
use App\Models\GiftVoucher;
use App\Models\LearnerCreditLot;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class RemoveGiftVoucherValueAction
{
    public function __construct(
        protected LockLearnerCreditAccountAction $lockAccount,
        protected RecordLearnerCreditEntryAction $recordEntry,
        protected SyncGiftVoucherBalanceAction $syncVoucher,
    ) {}

    /**
     * Take unspent value off a voucher for a cancellation or refund, and
     * lock the voucher row for the caller. For a claimed voucher the value
     * is taken from the learner's spendable credit that came from it (never
     * from spent credit, and never while some of it is set aside for a
     * checkout in progress), so the balance can never go below zero.
     *
     * Must run inside a transaction. Locks the credit account before the
     * voucher, the same order as checkouts, so they cannot deadlock.
     *
     * @return GiftVoucher the locked, updated voucher
     *
     * @throws ValidationException
     */
    public function __invoke(GiftVoucher $voucher, int $amountPence, LearnerCreditEntryType $entryType, string $reason, User $actor): GiftVoucher
    {
        $account = $voucher->claimed_by_student_id ? ($this->lockAccount)($voucher->claimed_by_student_id) : null;

        $locked = GiftVoucher::query()->whereKey($voucher->id)->lockForUpdate()->firstOrFail();

        if ($locked->claimed_by_student_id !== $voucher->claimed_by_student_id) {
            throw ValidationException::withMessages(['voucher' => 'This voucher has just been claimed. Refresh and try again.']);
        }

        if ($locked->isCancelled()) {
            throw ValidationException::withMessages(['voucher' => 'This voucher has already been cancelled.']);
        }

        $refundable = $this->unspentPence($locked);

        if ($amountPence < 0 || $amountPence > $refundable) {
            throw ValidationException::withMessages([
                'amount_pence' => 'The most that can be taken off this voucher is £'.number_format($refundable / 100, 2).' (paid and still unspent).',
            ]);
        }

        if ($account === null) {
            $locked->update(['remaining_pence' => $locked->remaining_pence - $amountPence]);

            return $locked;
        }

        $lot = LearnerCreditLot::query()->where('gift_voucher_id', $locked->id)->lockForUpdate()->firstOrFail();

        $hasReserved = $lot->allocations()->where('status', LearnerCreditAllocationStatus::Reserved)->exists();

        if ($hasReserved) {
            throw ValidationException::withMessages([
                'voucher' => 'Some of this credit is set aside for a checkout in progress. Try again once that payment completes or expires.',
            ]);
        }

        if ($amountPence > 0) {
            $lot->update(['remaining_pence' => $lot->remaining_pence - $amountPence]);
            $account->update(['available_pence' => max(0, $account->available_pence - $amountPence)]);

            ($this->recordEntry)(
                $account,
                $entryType,
                $amountPence,
                CreditActorSource::Staff,
                $actor,
                $reason,
                giftVoucherId: $locked->id,
            );
        }

        ($this->syncVoucher)($lot->refresh());

        return $locked->refresh();
    }

    /**
     * What is paid and still unspent on a voucher: its whole remaining value
     * if unclaimed, otherwise the learner's spendable credit from it. Nothing
     * once the voucher has expired: lapsed value is not refunded.
     */
    public function unspentPence(GiftVoucher $voucher): int
    {
        if ($voucher->status === GiftVoucherStatus::Cancelled || $voucher->isExpired()) {
            return 0;
        }

        if (! $voucher->claimed_by_student_id) {
            return $voucher->remaining_pence;
        }

        return (int) (LearnerCreditLot::query()->where('gift_voucher_id', $voucher->id)->value('remaining_pence') ?? 0);
    }
}
