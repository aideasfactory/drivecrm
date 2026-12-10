<?php

declare(strict_types=1);

namespace App\Enums;

enum LearnerCreditLotSource: string
{
    case Voucher = 'voucher';
    case Manual = 'manual';

    /**
     * Credit returned after a cancellation when the credit that paid for the
     * lesson had expired or was about to (30 days' grace).
     */
    case Restored = 'restored';

    public function label(): string
    {
        return match ($this) {
            self::Voucher => 'Gift voucher',
            self::Manual => 'Added by DRIVE',
            self::Restored => 'Returned after cancellation',
        };
    }
}
