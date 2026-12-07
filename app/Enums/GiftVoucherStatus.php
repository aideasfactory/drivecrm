<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * A paid gift voucher's state. There is no expired state: codes and credit
 * never expire.
 */
enum GiftVoucherStatus: string
{
    case Unclaimed = 'unclaimed';
    case Claimed = 'claimed';
    case Spent = 'spent';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Unclaimed => 'Unclaimed',
            self::Claimed => 'Claimed / partly spent',
            self::Spent => 'Spent',
            self::Cancelled => 'Cancelled',
        };
    }
}
