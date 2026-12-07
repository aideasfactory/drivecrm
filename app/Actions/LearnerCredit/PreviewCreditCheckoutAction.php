<?php

declare(strict_types=1);

namespace App\Actions\LearnerCredit;

use App\Actions\Package\CalculatePackagePricingAction;
use App\Models\LearnerCreditAccount;
use App\Models\Package;
use App\Models\Student;
use App\Support\LearnerCredit;

class PreviewCreditCheckoutAction
{
    public function __construct(
        protected CalculatePackagePricingAction $calculatePackagePricing,
    ) {}

    /**
     * The pay-in-full figures for a package in the app: the fee-inclusive
     * total from the same pricing the order is created with, the learner's
     * spendable balance and the credit / card split. The app sends
     * `credit_to_apply_pence` back as `expected_credit_pence` when booking so
     * a balance that changed in between is refused.
     *
     * @return array{total_pence: int, discount_pence: int, booking_fee_pence: int, digital_fee_pence: int, balance_pence: int, credit_to_apply_pence: int, amount_to_pay_pence: int, credit_left_after_pence: int, use_credit: bool}
     */
    public function __invoke(Student $student, Package $package, bool $useCredit = true): array
    {
        $pricing = ($this->calculatePackagePricing)($package);

        $balance = (int) (LearnerCreditAccount::query()->where('student_id', $student->id)->value('available_pence') ?? 0);

        return [
            ...LearnerCredit::split((int) $pricing['total_pence'], $balance, $useCredit),
            'discount_pence' => 0,
            'booking_fee_pence' => (int) round($pricing['booking_fee'] * 100),
            'digital_fee_pence' => (int) round($pricing['digital_fee_total'] * 100),
            'use_credit' => $useCredit && $balance > 0,
        ];
    }
}
