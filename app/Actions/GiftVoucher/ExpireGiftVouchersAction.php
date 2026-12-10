<?php

declare(strict_types=1);

namespace App\Actions\GiftVoucher;

use App\Actions\LearnerCredit\ExpireLearnerCreditAction;
use App\Actions\LearnerCredit\LockLearnerCreditAccountAction;
use App\Enums\CreditActorSource;
use App\Enums\GiftVoucherEventType;
use App\Enums\GiftVoucherStatus;
use App\Models\GiftVoucher;
use App\Models\LearnerCreditAccount;
use App\Models\LearnerCreditLot;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ExpireGiftVouchersAction
{
    public function __construct(
        protected LockLearnerCreditAccountAction $lockAccount,
        protected ExpireLearnerCreditAction $expireCredit,
        protected RecordGiftVoucherEventAction $recordEvent,
    ) {}

    /**
     * Lapse everything past its end date: unclaimed vouchers (their whole
     * value) and learner credit (each account's lapsed lots). Each voucher
     * and each account is its own transaction, so one failure does not stop
     * the rest. Safe to run any number of times.
     *
     * @return array{vouchers: int, voucher_pence: int, accounts: int, credit_pence: int}
     */
    public function __invoke(): array
    {
        $result = ['vouchers' => 0, 'voucher_pence' => 0, 'accounts' => 0, 'credit_pence' => 0];

        GiftVoucher::query()
            ->where('status', GiftVoucherStatus::Unclaimed)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->pluck('id')
            ->each(function ($voucherId) use (&$result): void {
                $lapsed = $this->expireUnclaimedVoucher((int) $voucherId);

                if ($lapsed !== null) {
                    $result['vouchers']++;
                    $result['voucher_pence'] += $lapsed;
                }
            });

        LearnerCreditLot::query()
            ->lapsed()
            ->distinct()
            ->pluck('learner_credit_account_id')
            ->each(function ($accountId) use (&$result): void {
                $studentId = LearnerCreditAccount::query()->whereKey($accountId)->value('student_id');

                if (! $studentId) {
                    return;
                }

                try {
                    $lapsed = DB::transaction(fn (): int => ($this->expireCredit)(($this->lockAccount)((int) $studentId)));
                } catch (\Throwable $e) {
                    Log::error('Failed to expire learner credit', ['learner_credit_account_id' => $accountId, 'error' => $e->getMessage()]);

                    return;
                }

                if ($lapsed > 0) {
                    $result['accounts']++;
                    $result['credit_pence'] += $lapsed;
                }
            });

        return $result;
    }

    /**
     * Returns the value lapsed, or null if the voucher was claimed, cancelled
     * or already expired in the meantime.
     */
    protected function expireUnclaimedVoucher(int $voucherId): ?int
    {
        return DB::transaction(function () use ($voucherId): ?int {
            $voucher = GiftVoucher::query()->whereKey($voucherId)->lockForUpdate()->first();

            if (! $voucher || $voucher->status !== GiftVoucherStatus::Unclaimed || ! $voucher->expires_at?->isPast()) {
                return null;
            }

            $lapsed = $voucher->remaining_pence;

            $voucher->update([
                'status' => GiftVoucherStatus::Expired,
                'remaining_pence' => 0,
                'expired_pence' => $voucher->expired_pence + $lapsed,
                'expired_at' => now(),
            ]);

            ($this->recordEvent)(
                $voucher,
                GiftVoucherEventType::Expired,
                CreditActorSource::System,
                amountPence: $lapsed,
                reason: 'Not claimed within '.config('gift_vouchers.validity_months', 12).' months',
            );

            return $lapsed;
        });
    }
}
