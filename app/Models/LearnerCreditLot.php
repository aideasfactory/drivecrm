<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LearnerCreditLotSource;
use Illuminate\Database\Eloquent\Builder;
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
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'source' => LearnerCreditLotSource::class,
            'original_pence' => 'integer',
            'remaining_pence' => 'integer',
            'expires_at' => 'datetime',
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

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Lots that can still be spent: value left and not past their end date.
     *
     * @param  Builder<LearnerCreditLot>  $query
     * @return Builder<LearnerCreditLot>
     */
    public function scopeSpendable(Builder $query): Builder
    {
        return $query->where('remaining_pence', '>', 0)
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /**
     * Lots past their end date that still hold spendable value, waiting to
     * be lapsed by `ExpireLearnerCreditAction`.
     *
     * @param  Builder<LearnerCreditLot>  $query
     * @return Builder<LearnerCreditLot>
     */
    public function scopeLapsed(Builder $query): Builder
    {
        return $query->where('remaining_pence', '>', 0)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now());
    }

    /**
     * Soonest end date first; credit that never expires last.
     *
     * @param  Builder<LearnerCreditLot>  $query
     * @return Builder<LearnerCreditLot>
     */
    public function scopeSoonestExpiringFirst(Builder $query): Builder
    {
        return $query->orderByRaw('expires_at IS NULL')->orderBy('expires_at')->orderBy('id');
    }
}
