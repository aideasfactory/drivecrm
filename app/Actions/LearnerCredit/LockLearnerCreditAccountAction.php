<?php

declare(strict_types=1);

namespace App\Actions\LearnerCredit;

use App\Models\LearnerCreditAccount;
use App\Models\Student;

class LockLearnerCreditAccountAction
{
    /**
     * Get the learner's credit account, creating it on first use, and lock
     * its row for the rest of the current transaction. Every balance change
     * goes through this lock, so two checkouts (or a checkout and a claim) on
     * different devices are applied one after the other, never both at once.
     *
     * Must be called inside a database transaction.
     */
    public function __invoke(Student|int $student): LearnerCreditAccount
    {
        $studentId = $student instanceof Student ? $student->id : $student;

        $account = LearnerCreditAccount::query()->createOrFirst(['student_id' => $studentId]);

        return LearnerCreditAccount::query()->whereKey($account->id)->lockForUpdate()->firstOrFail();
    }
}
