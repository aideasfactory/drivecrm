<?php

declare(strict_types=1);

namespace App\Enums;

enum LearnerCreditEntryType: string
{
    case Claimed = 'claimed';
    case ManualAdded = 'manual_added';
    case Reserved = 'reserved';
    case Released = 'released';
    case Spent = 'spent';
    case Restored = 'restored';
    case VoucherCancelled = 'voucher_cancelled';
    case VoucherRefunded = 'voucher_refunded';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Claimed => 'Voucher claimed',
            self::ManualAdded => 'Credit added by DRIVE',
            self::Reserved => 'Set aside for checkout',
            self::Released => 'Returned from checkout',
            self::Spent => 'Spent on lessons',
            self::Restored => 'Returned after cancellation',
            self::VoucherCancelled => 'Removed: voucher cancelled',
            self::VoucherRefunded => 'Removed: voucher refunded',
            self::Expired => 'Expired',
        };
    }

    /**
     * Whether the change adds to (+1) or takes from (-1) the learner's
     * spendable balance. Set-aside credit is not spendable.
     */
    public function direction(): int
    {
        return match ($this) {
            self::Claimed, self::ManualAdded, self::Released, self::Restored => 1,
            self::Reserved, self::VoucherCancelled, self::VoucherRefunded, self::Expired => -1,
            self::Spent => 0,
        };
    }

    /**
     * Entries shown in the learner's own history (claimed, spent, restored,
     * added by hand, removals and expiry). Set-aside and release are internal steps
     * of a checkout and only appear in the CRM audit log.
     *
     * @return list<self>
     */
    public static function learnerFacing(): array
    {
        return [
            self::Claimed,
            self::ManualAdded,
            self::Spent,
            self::Restored,
            self::VoucherCancelled,
            self::VoucherRefunded,
            self::Expired,
        ];
    }
}
