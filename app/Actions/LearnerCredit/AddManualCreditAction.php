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
use App\Support\GiftVouchers;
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
     * existing balance, expires 12 months after it is added and spends like
     * voucher credit.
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
                'expires_at' => GiftVouchers::expiryFrom(now()),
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

            return $account;
        });
    }
}
