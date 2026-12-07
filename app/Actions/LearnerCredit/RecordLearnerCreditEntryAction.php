<?php

declare(strict_types=1);

namespace App\Actions\LearnerCredit;

use App\Enums\CreditActorSource;
use App\Enums\LearnerCreditEntryType;
use App\Models\LearnerCreditAccount;
use App\Models\LearnerCreditEntry;
use App\Models\User;
use Illuminate\Support\Str;

class RecordLearnerCreditEntryAction
{
    /**
     * Write one ledger line for a balance change (GV-24): what happened, how
     * much, who or what did it, why, and the balance afterwards. Call after
     * the locked account has been updated.
     *
     * @param  array<string, mixed>|null  $metadata
     */
    public function __invoke(
        LearnerCreditAccount $account,
        LearnerCreditEntryType $type,
        int $amountPence,
        CreditActorSource $actorSource,
        ?User $actor = null,
        ?string $reason = null,
        ?int $giftVoucherId = null,
        ?int $orderId = null,
        ?int $lessonId = null,
        ?array $metadata = null,
    ): LearnerCreditEntry {
        return LearnerCreditEntry::create([
            'learner_credit_account_id' => $account->id,
            'type' => $type,
            'amount_pence' => $amountPence,
            'available_after_pence' => $account->available_pence,
            'reserved_after_pence' => $account->reserved_pence,
            'gift_voucher_id' => $giftVoucherId,
            'order_id' => $orderId,
            'lesson_id' => $lessonId,
            'actor_user_id' => $actor?->id,
            'actor_source' => $actorSource,
            'reason' => $reason === null ? null : Str::limit($reason, 500, ''),
            'metadata' => $metadata,
        ]);
    }
}
