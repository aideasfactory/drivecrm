<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * A voucher checkout attempt: waiting for Stripe, paid (a voucher exists),
 * or expired/abandoned (nothing was created).
 */
enum GiftVoucherPurchaseStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Expired = 'expired';
}
