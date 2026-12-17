<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\GiftVoucherPurchaseStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class GiftVoucherPurchase extends Model
{
    use HasUuids;

    protected $fillable = [
        'amount_pence',
        'stripe_price_id',
        'buyer_name',
        'buyer_email',
        'send_as_gift',
        'recipient_name',
        'recipient_email',
        'message',
        'status',
        'stripe_checkout_session_id',
        'stripe_payment_intent_id',
        'paid_at',
        'expired_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_pence' => 'integer',
            'send_as_gift' => 'boolean',
            'status' => GiftVoucherPurchaseStatus::class,
            'paid_at' => 'datetime',
            'expired_at' => 'datetime',
        ];
    }

    public function giftVoucher(): HasOne
    {
        return $this->hasOne(GiftVoucher::class);
    }

    public function isPending(): bool
    {
        return $this->status === GiftVoucherPurchaseStatus::Pending;
    }

    /**
     * Who the voucher email goes to: the recipient for a gift, otherwise the buyer.
     *
     * @return array{name: string, email: string}
     */
    public function voucherRecipient(): array
    {
        if ($this->send_as_gift && $this->recipient_email) {
            return ['name' => (string) $this->recipient_name, 'email' => $this->recipient_email];
        }

        return ['name' => $this->buyer_name, 'email' => $this->buyer_email];
    }
}
