<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Lesson;
use App\Models\Order;
use Illuminate\Support\Collection;

/**
 * Gift credit arithmetic, in whole pence. Used by the checkout preview and by
 * the booking itself so both always show the same figures.
 */
class LearnerCredit
{
    /**
     * Stripe's smallest GBP card charge. Credit never leaves less than this
     * to pay by card: it is reduced so the card pays exactly this instead.
     */
    public const STRIPE_MINIMUM_CHARGE_PENCE = 30;

    /**
     * Split a pay-in-full total between credit and card. Credit pays as much
     * of the total (fees included) as the balance allows.
     *
     * @return array{total_pence: int, balance_pence: int, credit_to_apply_pence: int, amount_to_pay_pence: int, credit_left_after_pence: int}
     */
    public static function split(int $totalPence, int $balancePence, bool $useCredit = true, ?int $maxCreditPence = null): array
    {
        $totalPence = max(0, $totalPence);
        $balancePence = max(0, $balancePence);
        $creditToApply = $useCredit ? min($totalPence, $balancePence) : 0;

        if ($maxCreditPence !== null) {
            $creditToApply = min($creditToApply, max(0, $maxCreditPence));
        }

        $left = $totalPence - $creditToApply;

        if ($creditToApply > 0 && $left > 0 && $left < self::STRIPE_MINIMUM_CHARGE_PENCE) {
            $creditToApply = max(0, $totalPence - self::STRIPE_MINIMUM_CHARGE_PENCE);
        }

        return [
            'total_pence' => $totalPence,
            'balance_pence' => $balancePence,
            'credit_to_apply_pence' => $creditToApply,
            'amount_to_pay_pence' => $totalPence - $creditToApply,
            'credit_left_after_pence' => $balancePence - $creditToApply,
        ];
    }

    /**
     * Each lesson's share of the credit spent on an order, in proportion to
     * its share of the order total (its PAID payment row). Shares always add
     * up to the credit applied; leftover rounding pence go to the earliest
     * lessons without taking any lesson's share above its payment.
     *
     * @param  Collection<int, Lesson>  $lessons  every lesson on the order, with lessonPayment loaded
     * @return array<int, int> lesson id => credit pence
     */
    public static function lessonShares(Order $order, Collection $lessons): array
    {
        $credit = (int) $order->credit_applied_pence;
        $total = (int) $order->total_price_pence;

        if ($credit <= 0 || $total <= 0 || $lessons->isEmpty()) {
            return [];
        }

        $sorted = $lessons->sortBy('id')->values();
        $shares = [];
        $lessonPence = [];

        foreach ($sorted as $lesson) {
            $lessonPence[$lesson->id] = (int) ($lesson->lessonPayment?->amount_pence ?? 0);
            $shares[$lesson->id] = intdiv($credit * $lessonPence[$lesson->id], $total);
        }

        $leftover = $credit - array_sum($shares);

        foreach ($shares as $lessonId => $share) {
            if ($leftover <= 0) {
                break;
            }

            $extra = min($leftover, max(0, $lessonPence[$lessonId] - $share));
            $shares[$lessonId] += $extra;
            $leftover -= $extra;
        }

        $shares[$sorted->first()->id] += $leftover;

        return $shares;
    }

    public static function formatPence(int $pence): string
    {
        return '£'.number_format($pence / 100, 2);
    }
}
