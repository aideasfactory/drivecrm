<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\GiftVoucherStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class GiftVoucher extends Model
{
    protected $fillable = [
        'gift_voucher_purchase_id',
        'code',
        'amount_pence',
        'remaining_pence',
        'refunded_pence',
        'expired_pence',
        'status',
        'stripe_checkout_session_id',
        'stripe_payment_intent_id',
        'claimed_by_student_id',
        'claimed_at',
        'cancelled_at',
        'cancelled_by_user_id',
        'cancellation_reason',
        'voucher_emailed_at',
        'receipt_emailed_at',
        'purchased_at',
        'expires_at',
        'expired_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_pence' => 'integer',
            'remaining_pence' => 'integer',
            'refunded_pence' => 'integer',
            'expired_pence' => 'integer',
            'status' => GiftVoucherStatus::class,
            'claimed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'voucher_emailed_at' => 'datetime',
            'receipt_emailed_at' => 'datetime',
            'purchased_at' => 'datetime',
            'expires_at' => 'datetime',
            'expired_at' => 'datetime',
        ];
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(GiftVoucherPurchase::class, 'gift_voucher_purchase_id');
    }

    public function claimedBy(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'claimed_by_student_id')->withTrashed();
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by_user_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(GiftVoucherEvent::class);
    }

    public function creditLot(): HasOne
    {
        return $this->hasOne(LearnerCreditLot::class);
    }

    public function isClaimable(): bool
    {
        return $this->status === GiftVoucherStatus::Unclaimed && $this->remaining_pence > 0 && ! $this->isExpired();
    }

    /**
     * Past its end date (12 months from purchase), whether or not the
     * hourly `gift-vouchers:expire` run has marked it yet.
     */
    public function isExpired(): bool
    {
        return $this->status === GiftVoucherStatus::Expired
            || ($this->expires_at !== null && $this->expires_at->isPast());
    }

    public function isCancelled(): bool
    {
        return $this->status === GiftVoucherStatus::Cancelled;
    }

    /**
     * Look a voucher up by a code as typed (any case, spaces or dashes).
     *
     * @param  Builder<GiftVoucher>  $query
     * @return Builder<GiftVoucher>
     */
    public function scopeByCode(Builder $query, string $code): Builder
    {
        return $query->where('code', self::normaliseCode($code));
    }

    public static function normaliseCode(string $code): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $code));
    }
}
