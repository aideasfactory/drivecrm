<?php

declare(strict_types=1);

namespace App\Enums;

enum GiftVoucherEventType: string
{
    case Purchased = 'purchased';
    case VoucherEmailSent = 'voucher_email_sent';
    case ReceiptEmailSent = 'receipt_email_sent';
    case VoucherEmailResent = 'voucher_email_resent';
    case ReceiptEmailResent = 'receipt_email_resent';
    case Claimed = 'claimed';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Purchased => 'Purchased',
            self::VoucherEmailSent => 'Voucher email sent',
            self::ReceiptEmailSent => 'Receipt sent',
            self::VoucherEmailResent => 'Voucher email resent',
            self::ReceiptEmailResent => 'Receipt resent',
            self::Claimed => 'Claimed',
            self::Cancelled => 'Cancelled',
            self::Refunded => 'Refunded',
            self::Expired => 'Expired unclaimed',
        };
    }
}
