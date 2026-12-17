<?php

declare(strict_types=1);

namespace App\Actions\GiftVoucher;

use App\Enums\CreditActorSource;
use App\Enums\GiftVoucherEventType;
use App\Models\GiftVoucher;
use App\Models\GiftVoucherEvent;
use App\Models\User;
use Illuminate\Support\Str;

class RecordGiftVoucherEventAction
{
    /**
     * Add a line to the voucher's audit trail (GV-24).
     *
     * @param  array<string, mixed>|null  $metadata
     */
    public function __invoke(
        GiftVoucher $voucher,
        GiftVoucherEventType $type,
        CreditActorSource $actorSource,
        ?User $actor = null,
        ?int $amountPence = null,
        ?string $reason = null,
        ?string $stripeReference = null,
        ?array $metadata = null,
    ): GiftVoucherEvent {
        return GiftVoucherEvent::create([
            'gift_voucher_id' => $voucher->id,
            'type' => $type,
            'amount_pence' => $amountPence,
            'actor_user_id' => $actor?->id,
            'actor_source' => $actorSource,
            'reason' => $reason === null ? null : Str::substr($reason, 0, 500),
            'stripe_reference' => $stripeReference,
            'metadata' => $metadata,
        ]);
    }
}
