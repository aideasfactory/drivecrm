<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CreditActorSource;
use App\Enums\LearnerCreditEntryType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearnerCreditEntry extends Model
{
    protected $fillable = [
        'learner_credit_account_id',
        'type',
        'amount_pence',
        'available_after_pence',
        'reserved_after_pence',
        'gift_voucher_id',
        'order_id',
        'lesson_id',
        'actor_user_id',
        'actor_source',
        'reason',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'type' => LearnerCreditEntryType::class,
            'actor_source' => CreditActorSource::class,
            'amount_pence' => 'integer',
            'available_after_pence' => 'integer',
            'reserved_after_pence' => 'integer',
            'metadata' => 'array',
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

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
