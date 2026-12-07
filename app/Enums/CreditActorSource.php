<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Who or what made a voucher or credit change, for the audit log.
 */
enum CreditActorSource: string
{
    case Learner = 'learner';
    case Staff = 'staff';
    case System = 'system';
    case Stripe = 'stripe';
    case Buyer = 'buyer';
}
