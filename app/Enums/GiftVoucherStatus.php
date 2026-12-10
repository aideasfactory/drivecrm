<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * A paid gift voucher's state. A voucher expires 12 months after purchase:
 * unclaimed, or with credit left on the learner's balance, it becomes
 * Expired and the value left lapses.
 */
enum GiftVoucherStatus: string
{
    case Unclaimed = 'unclaimed';
    case Claimed = 'claimed';
    case Spent = 'spent';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Unclaimed => 'Unclaimed',
            self::Claimed => 'Claimed / partly spent',
            self::Spent => 'Spent',
            self::Cancelled => 'Cancelled',
            self::Expired => 'Expired',
        };
    }
}
