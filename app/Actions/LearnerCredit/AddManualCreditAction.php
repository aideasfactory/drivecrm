<?php

declare(strict_types=1);

namespace App\Actions\LearnerCredit;

use App\Enums\CreditActorSource;
use App\Enums\LearnerCreditEntryType;
use App\Enums\LearnerCreditLotSource;
use App\Models\LearnerCreditAccount;
use App\Models\LearnerCreditLot;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AddManualCreditAction
{
    public function __construct(
        protected LockLearnerCreditAccountAction $lockAccount,
        protected RecordLearnerCreditEntryAction $recordEntry,
    ) {}

    /**
     * Add credit to a learner's balance by hand (GV-31, owner only — checked
     * by the `add-learner-credit` gate before this runs). It stacks with any
     * existing balance, never expires and spends like voucher credit.
     */
    public function __invoke(Student $student, int $amountPence, string $reason, User $owner): LearnerCreditAccount
    {
        return DB::transaction(function () use ($student, $amountPence, $reason, $owner): LearnerCreditAccount {
            $account = ($this->lockAccount)($student);

            $lot = LearnerCreditLot::create([
                'learner_credit_account_id' => $account->id,
                'source' => LearnerCreditLotSource::Manual,
                'original_pence' => $amountPence,
                'remaining_pence' => $amountPence,
                'created_by_user_id' => $owner->id,
                'reason' => $reason,
            ]);

            $account->update(['available_pence' => $account->available_pence + $amountPence]);

            ($this->recordEntry)(
                $account,
                LearnerCreditEntryType::ManualAdded,
                $amountPence,
                CreditActorSource::Staff,
                $owner,
                $reason,
                metadata: ['learner_credit_lot_id' => $lot->id],
            );

            $student->logActivity(
                'Gift credit of £'.number_format($amountPence / 100, 2)." added by {$owner->name}: {$reason}",
                'payment',
                ['type' => 'learner_credit_manual_added', 'amount_pence' => $amountPence, 'user_id' => $owner->id],
                'Gift credit added'
            );

            return $account;
        });
    }
}
