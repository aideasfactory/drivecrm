<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LearnerCreditAllocationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearnerCreditAllocation extends Model
{
    protected $fillable = [
        'order_id',
        'learner_credit_lot_id',
        'amount_pence',
        'restored_pence',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'amount_pence' => 'integer',
            'restored_pence' => 'integer',
            'status' => LearnerCreditAllocationStatus::class,
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(LearnerCreditLot::class, 'learner_credit_lot_id');
    }
}
