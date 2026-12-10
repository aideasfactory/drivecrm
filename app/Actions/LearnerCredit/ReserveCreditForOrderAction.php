<?php

declare(strict_types=1);

namespace App\Actions\LearnerCredit;

use App\Enums\CreditActorSource;
use App\Enums\LearnerCreditAllocationStatus;
use App\Enums\LearnerCreditEntryType;
use App\Exceptions\LearnerCreditException;
use App\Models\LearnerCreditAllocation;
use App\Models\LearnerCreditLot;
use App\Models\Order;
use App\Models\User;
use App\Support\LearnerCredit;
use Illuminate\Support\Facades\DB;

class ReserveCreditForOrderAction
{
    public function __construct(
        protected LockLearnerCreditAccountAction $lockAccount,
        protected RecordLearnerCreditEntryAction $recordEntry,
        protected SyncGiftVoucherBalanceAction $syncVoucher,
        protected ExpireLearnerCreditAction $expireCredit,
    ) {}

    /**
     * Set aside credit for a pending pay-in-full order: it moves from the
     * spendable balance to "set aside", drawn from the credit that expires
     * soonest first (or only from `$preferredLotId`, e.g. the voucher typed
     * at web checkout), and the order records how much credit it uses. The card is only asked
     * for what is left.
     *
     * With `$expectedCreditPence` (the figure the learner was shown) the
     * booking is refused if the credit that would apply now differs, e.g. the
     * balance was spent on another device. Runs in the caller's transaction
     * so the booking and the set-aside commit or roll back together.
     *
     * Returns the credit applied in pence (0 when there is no balance).
     */
    public function __invoke(
        Order $order,
        ?int $expectedCreditPence = null,
        ?int $maxCreditPence = null,
        CreditActorSource $actorSource = CreditActorSource::Learner,
        ?User $actor = null,
        ?int $preferredLotId = null,
    ): int {
        return DB::transaction(function () use ($order, $expectedCreditPence, $maxCreditPence, $actorSource, $actor, $preferredLotId): int {
            $account = ($this->lockAccount)($order->student_id);
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->usesCredit() || ! $lockedOrder->isUpfront() || ! $lockedOrder->isPending()) {
                return (int) $lockedOrder->credit_applied_pence;
            }

            // Credit past its end date is lapsed first, so it is never spent.
            ($this->expireCredit)($account);

            if ($preferredLotId !== null) {
                $preferredLotPence = (int) LearnerCreditLot::query()
                    ->where('learner_credit_account_id', $account->id)
                    ->whereKey($preferredLotId)
                    ->spendable()
                    ->value('remaining_pence');
                $maxCreditPence = min($maxCreditPence ?? $preferredLotPence, $preferredLotPence);
            }

            $split = LearnerCredit::split((int) $lockedOrder->total_price_pence, $account->available_pence, true, $maxCreditPence);
            $creditPence = $split['credit_to_apply_pence'];

            if ($expectedCreditPence !== null && $expectedCreditPence !== $creditPence) {
                throw LearnerCreditException::balanceChanged($expectedCreditPence, $creditPence);
            }

            if ($creditPence === 0) {
                return 0;
            }

            $this->allocateFromLots($account->id, $lockedOrder->id, $creditPence, $preferredLotId);

            $account->update([
                'available_pence' => $account->available_pence - $creditPence,
                'reserved_pence' => $account->reserved_pence + $creditPence,
            ]);

            $lockedOrder->update(['credit_applied_pence' => $creditPence]);
            $order->setAttribute('credit_applied_pence', $creditPence);

            ($this->recordEntry)(
                $account,
                LearnerCreditEntryType::Reserved,
                $creditPence,
                $actorSource,
                $actor,
                'Set aside for checkout',
                orderId: $lockedOrder->id,
            );

            return $creditPence;
        });
    }

    protected function allocateFromLots(int $accountId, int $orderId, int $creditPence, ?int $preferredLotId = null): void
    {
        $lots = LearnerCreditLot::query()
            ->where('learner_credit_account_id', $accountId)
            ->spendable()
            ->when($preferredLotId, fn ($query) => $query->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [$preferredLotId]))
            ->soonestExpiringFirst()
            ->lockForUpdate()
            ->get();

        $left = $creditPence;

        foreach ($lots as $lot) {
            if ($left === 0) {
                break;
            }

            $take = min($left, $lot->remaining_pence);

            $lot->update(['remaining_pence' => $lot->remaining_pence - $take]);

            LearnerCreditAllocation::create([
                'order_id' => $orderId,
                'learner_credit_lot_id' => $lot->id,
                'amount_pence' => $take,
                'status' => LearnerCreditAllocationStatus::Reserved,
            ]);

            ($this->syncVoucher)($lot);

            $left -= $take;
        }

        if ($left !== 0) {
            throw new \LogicException("Credit lots for account {$accountId} do not cover its balance.");
        }
    }
}
