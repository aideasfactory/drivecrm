<?php

declare(strict_types=1);

namespace App\Actions\GiftVoucher;

use App\Actions\LearnerCredit\LockLearnerCreditAccountAction;
use App\Actions\LearnerCredit\RecordLearnerCreditEntryAction;
use App\Enums\CreditActorSource;
use App\Enums\GiftVoucherEventType;
use App\Enums\GiftVoucherStatus;
use App\Enums\LearnerCreditEntryType;
use App\Enums\LearnerCreditLotSource;
use App\Exceptions\LearnerCreditException;
use App\Models\GiftVoucher;
use App\Models\LearnerCreditLot;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ClaimGiftVoucherAction
{
    public function __construct(
        protected LockLearnerCreditAccountAction $lockAccount,
        protected RecordLearnerCreditEntryAction $recordEntry,
        protected RecordGiftVoucherEventAction $recordEvent,
    ) {}

    /**
     * Claim a voucher code onto a learner's account: its full remaining
     * value is added to their single credit balance and the code can never
     * be claimed again. The voucher row is locked, so two people entering the
     * same code at once cannot both claim it.
     *
     * The credit keeps the voucher's end date (12 months from purchase).
     *
     * @throws LearnerCreditException not_found, already_claimed, cancelled or expired
     */
    public function __invoke(Student $student, string $code, CreditActorSource $actorSource = CreditActorSource::Learner, ?User $actor = null): GiftVoucher
    {
        $normalised = GiftVoucher::normaliseCode($code);

        if (strlen($normalised) !== 8) {
            throw LearnerCreditException::notFound();
        }

        return DB::transaction(function () use ($student, $normalised, $actorSource, $actor): GiftVoucher {
            $voucher = GiftVoucher::query()->where('code', $normalised)->lockForUpdate()->first();

            if (! $voucher) {
                throw LearnerCreditException::notFound();
            }

            if ($voucher->isCancelled()) {
                throw LearnerCreditException::cancelled();
            }

            if ($voucher->claimed_by_student_id === null && $voucher->isExpired()) {
                throw LearnerCreditException::expired($voucher->expires_at);
            }

            if (! $voucher->isClaimable()) {
                throw LearnerCreditException::alreadyClaimed();
            }

            $account = ($this->lockAccount)($student);
            $value = $voucher->remaining_pence;

            LearnerCreditLot::create([
                'learner_credit_account_id' => $account->id,
                'source' => LearnerCreditLotSource::Voucher,
                'gift_voucher_id' => $voucher->id,
                'original_pence' => $value,
                'remaining_pence' => $value,
                'expires_at' => $voucher->expires_at,
            ]);

            $account->update(['available_pence' => $account->available_pence + $value]);

            $voucher->update([
                'status' => GiftVoucherStatus::Claimed,
                'claimed_by_student_id' => $student->id,
                'claimed_at' => now(),
            ]);

            ($this->recordEntry)(
                $account,
                LearnerCreditEntryType::Claimed,
                $value,
                $actorSource,
                $actor,
                "Voucher {$voucher->code} claimed",
                giftVoucherId: $voucher->id,
            );

            ($this->recordEvent)(
                $voucher,
                GiftVoucherEventType::Claimed,
                $actorSource,
                $actor,
                $value,
                metadata: ['student_id' => $student->id],
            );

            return $voucher;
        });
    }
}
