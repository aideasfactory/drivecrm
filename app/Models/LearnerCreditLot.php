<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LearnerCreditLotSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearnerCreditLot extends Model
{
    protected $fillable = [
        'learner_credit_account_id',
        'source',
        'gift_voucher_id',
        'original_pence',
        'remaining_pence',
        'created_by_user_id',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'source' => LearnerCreditLotSource::class,
            'original_pence' => 'integer',
            'remaining_pence' => 'integer',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(LearnerCreditAccount::class, 'learner_credit_account_id');
    }

    public function giftVoucher(): BelongsTo
    {
        return $this->belongsTo(GiftVoucher::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(LearnerCreditAllocation::class);
    }
}
