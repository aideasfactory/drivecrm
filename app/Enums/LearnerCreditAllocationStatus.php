<?php

declare(strict_types=1);

namespace App\Enums;

enum LearnerCreditAllocationStatus: string
{
    case Reserved = 'reserved';
    case Spent = 'spent';
    case Released = 'released';
}
