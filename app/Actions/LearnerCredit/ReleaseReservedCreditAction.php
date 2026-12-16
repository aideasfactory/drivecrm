<?php

declare(strict_types=1);

namespace App\Actions\LearnerCredit;

use App\Enums\CreditActorSource;
use App\Enums\LearnerCreditAllocationStatus;
use App\Enums\LearnerCreditEntryType;
use App\Models\LearnerCreditAllocation;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReleaseReservedCreditAction
{
    public function __construct(
        protected LockLearnerCreditAccountAction $lockAccount,
        protected RecordLearnerCreditEntryAction $recordEntry,
        protected SyncGiftVoucherBalanceAction $syncVoucher,
        protected ExpireLearnerCreditAction $expireCredit,
    ) {}

    /**
     * Give back credit set aside for an order that was never paid (payment
     * failed or abandoned, hold ran out, or the booking was cancelled before
     * payment). Spent credit is never touched. Safe to call more than once.
     * Credit whose end date passed while it was set aside lapses straight
     * after it is returned.
     *
     * Returns the credit returned in pence.
     */
    public function __invoke(
        Order $order,
        string $reason,
        CreditActorSource $actorSource = CreditActorSource::System,
        ?User $actor = null,
    ): int {
        if (! $order->usesCredit()) {
            return 0;
        }

        return DB::transaction(function () use ($order, $reason, $actorSource, $actor): int {
            $account = ($this->lockAccount)($order->student_id);

            $allocations = LearnerCreditAllocation::query()
                ->where('order_id', $order->id)
                ->where('status', LearnerCreditAllocationStatus::Reserved)
                ->with('lot')
                ->lockForUpdate()
                ->get();

            $released = (int) $allocations->sum('amount_pence');

            if ($released === 0) {
                return 0;
            }

            foreach ($allocations as $allocation) {
                $allocation->update(['status' => LearnerCreditAllocationStatus::Released]);
                $allocation->lot->increment('remaining_pence', $allocation->amount_pence);
                ($this->syncVoucher)($allocation->lot->refresh());
            }

            $account->update([
                'available_pence' => $account->available_pence + $released,
                'reserved_pence' => max(0, $account->reserved_pence - $released),
            ]);

            ($this->recordEntry)(
                $account,
                LearnerCreditEntryType::Released,
                $released,
                $actorSource,
                $actor,
                $reason,
                orderId: $order->id,
            );

            ($this->expireCredit)($account);

            return $released;
        });
    }
}
