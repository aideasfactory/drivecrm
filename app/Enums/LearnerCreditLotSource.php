<?php

declare(strict_types=1);

namespace App\Enums;

enum LearnerCreditLotSource: string
{
    case Voucher = 'voucher';
    case Manual = 'manual';
}
