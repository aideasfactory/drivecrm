<?php

declare(strict_types=1);

namespace App\Actions\LearnerCredit;

use App\Enums\CreditActorSource;
use App\Enums\LearnerCreditAllocationStatus;
use App\Enums\LearnerCreditEntryType;
use App\Models\LearnerCreditAllocation;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class SpendReservedCreditAction
{
    public function __construct(
        protected LockLearnerCreditAccountAction $lockAccount,
        protected RecordLearnerCreditEntryAction $recordEntry,
        protected SyncGiftVoucherBalanceAction $syncVoucher,
    ) {}

    /**
     * Take the credit set aside for an order now that the booking is
     * confirmed. Runs inside the confirmation transaction, so the order
     * becomes paid and the credit is spent together. Safe to call twice:
     * only still-reserved allocations are spent.
     *
     * Returns the credit spent in pence.
     */
    public function __invoke(Order $order, CreditActorSource $actorSource = CreditActorSource::System): int
    {
        if (! $order->usesCredit()) {
            return 0;
        }

        return DB::transaction(function () use ($order, $actorSource): int {
            $account = ($this->lockAccount)($order->student_id);

            $allocations = LearnerCreditAllocation::query()
                ->where('order_id', $order->id)
                ->where('status', LearnerCreditAllocationStatus::Reserved)
                ->with('lot')
                ->lockForUpdate()
                ->get();

            $spent = (int) $allocations->sum('amount_pence');

            if ($spent === 0) {
                return 0;
            }

            foreach ($allocations as $allocation) {
                $allocation->update(['status' => LearnerCreditAllocationStatus::Spent]);
                ($this->syncVoucher)($allocation->lot);
            }

            $account->update(['reserved_pence' => max(0, $account->reserved_pence - $spent)]);

            ($this->recordEntry)(
                $account,
                LearnerCreditEntryType::Spent,
                $spent,
                $actorSource,
                reason: "Order #{$order->id}: {$order->package_name}",
                orderId: $order->id,
            );

            return $spent;
        });
    }
}
