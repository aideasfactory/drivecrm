<?php

declare(strict_types=1);

namespace App\Actions\LearnerCredit;

use App\Enums\CreditActorSource;
use App\Enums\LearnerCreditAllocationStatus;
use App\Enums\LearnerCreditEntryType;
use App\Enums\LearnerCreditLotSource;
use App\Models\LearnerCreditAllocation;
use App\Models\LearnerCreditEntry;
use App\Models\LearnerCreditLot;
use App\Models\Lesson;
use App\Models\Order;
use App\Models\User;
use App\Support\GiftVouchers;
use App\Support\LearnerCredit;
use Carbon\CarbonImmutable;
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
     * Credit goes back onto the lot it came from, keeping that lot's end
     * date. If that lot has expired, or would expire within the grace period
     * (30 days), the value comes back as a new "returned after cancellation"
     * lot valid for the grace period instead, so the learner always has at
     * least that long to use it.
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

                $graceExpiry = GiftVouchers::restoreGraceExpiry();
                $gracePence = $this->restoreAcrossAllocations($allocations, $amount, $graceExpiry);
                $graceLot = $gracePence > 0 ? $this->createGraceLot($account->id, $gracePence, $graceExpiry, $lesson->id, $actor) : null;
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
                    metadata: $graceLot ? [
                        'grace_lot_id' => $graceLot->id,
                        'grace_pence' => $gracePence,
                        'expires_at' => $graceExpiry->toIso8601String(),
                    ] : null,
                );
            }

            return $restored;
        });
    }

    /**
     * Put `$amount` back across the order's spent allocations. Value from a
     * lot ending before `$graceExpiry` is not put back on that lot; it is
     * returned for the caller to add as a grace lot.
     *
     * @param  Collection<int, LearnerCreditAllocation>  $allocations
     * @return int pence to restore as a grace lot
     */
    protected function restoreAcrossAllocations(Collection $allocations, int $amount, CarbonImmutable $graceExpiry): int
    {
        $gracePence = 0;

        foreach ($allocations as $allocation) {
            if ($amount === 0) {
                break;
            }

            $open = $allocation->amount_pence - $allocation->restored_pence;

            if ($open <= 0) {
                continue;
            }

            $take = min($open, $amount);

            $allocation->update(['restored_pence' => $allocation->restored_pence + $take]);
            $amount -= $take;

            $lot = $allocation->lot;

            if ($lot->expires_at !== null && $lot->expires_at->lt($graceExpiry)) {
                $gracePence += $take;

                continue;
            }

            $lot->increment('remaining_pence', $take);
            ($this->syncVoucher)($lot->refresh());
        }

        return $gracePence;
    }

    protected function createGraceLot(int $accountId, int $pence, CarbonImmutable $expiresAt, int $lessonId, ?User $actor): LearnerCreditLot
    {
        return LearnerCreditLot::create([
            'learner_credit_account_id' => $accountId,
            'source' => LearnerCreditLotSource::Restored,
            'original_pence' => $pence,
            'remaining_pence' => $pence,
            'created_by_user_id' => $actor?->id,
            'reason' => "Lesson #{$lessonId} cancelled; original credit expired or due to expire",
            'expires_at' => $expiresAt,
        ]);
    }
}
