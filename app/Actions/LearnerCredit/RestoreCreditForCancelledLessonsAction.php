<?php

declare(strict_types=1);

namespace App\Actions\LearnerCredit;

use App\Enums\CreditActorSource;
use App\Enums\LearnerCreditAllocationStatus;
use App\Enums\LearnerCreditEntryType;
use App\Models\LearnerCreditAllocation;
use App\Models\LearnerCreditEntry;
use App\Models\Lesson;
use App\Models\Order;
use App\Models\User;
use App\Support\LearnerCredit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RestoreCreditForCancelledLessonsAction
{
    public function __construct(
        protected LockLearnerCreditAccountAction $lockAccount,
        protected RecordLearnerCreditEntryAction $recordEntry,
        protected SyncGiftVoucherBalanceAction $syncVoucher,
    ) {}

    /**
     * Return the credit-paid part of lessons cancelled with enough notice
     * (GV-15) to the learner's balance. Each lesson's credit part is its
     * share of the order total; the card-paid part is left to the normal
     * refund process. A lesson's credit is never restored twice, and the total never exceeds the credit spent on the order.
     *
     * @param  Collection<int, Lesson>  $lessons  the lessons being cancelled
     * @return array<int, int> lesson id => credit restored in pence
     */
    public function __invoke(
        Order $order,
        Collection $lessons,
        string $reason,
        ?User $actor = null,
    ): array {
        if (! $order->usesCredit() || $lessons->isEmpty()) {
            return [];
        }

        return DB::transaction(function () use ($order, $lessons, $reason, $actor): array {
            $account = ($this->lockAccount)($order->student_id);

            $allocations = LearnerCreditAllocation::query()
                ->where('order_id', $order->id)
                ->where('status', LearnerCreditAllocationStatus::Spent)
                ->orderByDesc('id')
                ->with('lot')
                ->lockForUpdate()
                ->get();

            $restorable = (int) $allocations->sum(fn (LearnerCreditAllocation $a): int => $a->amount_pence - $a->restored_pence);

            if ($restorable <= 0) {
                return [];
            }

            $orderLessons = $order->lessons()->with('lessonPayment')->get();
            $shares = LearnerCredit::lessonShares($order, $orderLessons);
            $restored = [];
            $alreadyRestored = LearnerCreditEntry::query()
                ->where('order_id', $order->id)
                ->where('type', LearnerCreditEntryType::Restored)
                ->whereIn('lesson_id', $lessons->pluck('id'))
                ->pluck('lesson_id')
                ->all();

            foreach ($lessons as $lesson) {
                if (in_array($lesson->id, $alreadyRestored, false)) {
                    continue;
                }

                $amount = min($shares[$lesson->id] ?? 0, $restorable);

                if ($amount <= 0) {
                    continue;
                }

                $this->restoreAcrossAllocations($allocations, $amount);
                $restorable -= $amount;
                $restored[$lesson->id] = $amount;

                $account->available_pence += $amount;
                $account->save();

                ($this->recordEntry)(
                    $account,
                    LearnerCreditEntryType::Restored,
                    $amount,
                    $actor ? CreditActorSource::Staff : CreditActorSource::System,
                    $actor,
                    $reason,
                    orderId: $order->id,
                    lessonId: $lesson->id,
                );
            }

            return $restored;
        });
    }

    /**
     * @param  Collection<int, LearnerCreditAllocation>  $allocations
     */
    protected function restoreAcrossAllocations(Collection $allocations, int $amount): void
    {
        foreach ($allocations as $allocation) {
            if ($amount === 0) {
                return;
            }

            $open = $allocation->amount_pence - $allocation->restored_pence;

            if ($open <= 0) {
                continue;
            }

            $take = min($open, $amount);

            $allocation->update(['restored_pence' => $allocation->restored_pence + $take]);
            $allocation->lot->increment('remaining_pence', $take);
            ($this->syncVoucher)($allocation->lot->refresh());

            $amount -= $take;
        }
    }
}
