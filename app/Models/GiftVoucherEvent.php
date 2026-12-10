<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CreditActorSource;
use App\Enums\GiftVoucherEventType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GiftVoucherEvent extends Model
{
    protected $fillable = [
        'gift_voucher_id',
        'type',
        'amount_pence',
        'actor_user_id',
        'actor_source',
        'reason',
        'stripe_reference',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'type' => GiftVoucherEventType::class,
            'actor_source' => CreditActorSource::class,
            'amount_pence' => 'integer',
            'metadata' => 'array',
        ];
    }

    public function giftVoucher(): BelongsTo
    {
        return $this->belongsTo(GiftVoucher::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
