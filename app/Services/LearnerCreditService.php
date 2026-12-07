<?php

declare(strict_types=1);

namespace App\Services;

use App\Actions\GiftVoucher\ClaimGiftVoucherAction;
use App\Actions\LearnerCredit\AddManualCreditAction;
use App\Actions\LearnerCredit\PreviewCreditCheckoutAction;
use App\Enums\CreditActorSource;
use App\Enums\LearnerCreditEntryType;
use App\Exceptions\LearnerCreditException;
use App\Models\GiftVoucher;
use App\Models\LearnerCreditAccount;
use App\Models\LearnerCreditEntry;
use App\Models\Package;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;

class LearnerCreditService extends BaseService
{
    public function __construct(
        protected ClaimGiftVoucherAction $claimGiftVoucher,
        protected AddManualCreditAction $addManualCredit,
        protected PreviewCreditCheckoutAction $previewCreditCheckout,
    ) {}

    /**
     * The learner's credit account, or an empty one if they have never had
     * credit (not saved).
     */
    public function getAccount(Student $student): LearnerCreditAccount
    {
        return LearnerCreditAccount::query()->where('student_id', $student->id)->first()
            ?? new LearnerCreditAccount(['student_id' => $student->id, 'available_pence' => 0, 'reserved_pence' => 0]);
    }

    /**
     * Credit history, newest first. Learners see claims, spends, restores,
     * manual additions and staff removals; staff also see set-asides and
     * releases.
     *
     * @return Collection<int, LearnerCreditEntry>
     */
    public function getHistory(Student $student, bool $learnerFacing = true, int $limit = 100): Collection
    {
        $accountId = LearnerCreditAccount::query()->where('student_id', $student->id)->value('id');

        if (! $accountId) {
            return collect();
        }

        return LearnerCreditEntry::query()
            ->where('learner_credit_account_id', $accountId)
            ->when($learnerFacing, fn ($query) => $query->whereIn('type', LearnerCreditEntryType::learnerFacing()))
            ->with(['giftVoucher:id,code', 'order:id,package_name', 'actor:id,name'])
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Claim a code for a learner (GV-06, GV-07, GV-28). Attempts that fail
     * count towards a short block per learner and per device/IP (GV-09); a
     * successful claim does not.
     *
     * @throws LearnerCreditException
     */
    public function redeem(Student $student, string $code, string $clientKey, CreditActorSource $source = CreditActorSource::Learner, ?User $actor = null): GiftVoucher
    {
        $keys = ['gift-voucher-redeem:student:'.$student->id, 'gift-voucher-redeem:client:'.sha1($clientKey)];
        $maxAttempts = (int) config('gift_vouchers.redeem_max_attempts', 5);
        $decay = (int) config('gift_vouchers.redeem_decay_seconds', 900);

        foreach ($keys as $key) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                throw LearnerCreditException::tooManyAttempts(RateLimiter::availableIn($key));
            }
        }

        try {
            return ($this->claimGiftVoucher)($student, $code, $source, $actor);
        } catch (LearnerCreditException $e) {
            foreach ($keys as $key) {
                RateLimiter::hit($key, $decay);
            }

            throw $e;
        }
    }

    /**
     * Pay-in-full preview for a package in the app.
     *
     * @return array<string, int|bool>
     */
    public function previewPackage(Student $student, Package $package, bool $useCredit = true): array
    {
        return ($this->previewCreditCheckout)($student, $package, $useCredit);
    }

    /**
     * GV-31: add credit by hand. Owner role is enforced by the route
     * middleware and the form request; reason is required.
     */
    public function addManualCredit(Student $student, int $amountPence, string $reason, User $owner): LearnerCreditAccount
    {
        return ($this->addManualCredit)($student, $amountPence, $reason, $owner);
    }
}
