<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use App\Models\LearnerCreditEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin LearnerCreditEntry
 */
class LearnerCreditEntryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'label' => $this->type->label(),
            'direction' => $this->type->direction(),
            'amount_pence' => $this->amount_pence,
            'balance_after_pence' => $this->available_after_pence,
            'reason' => $this->reason,
            'voucher_code' => $this->giftVoucher?->code,
            'order_id' => $this->order_id,
            'package_name' => $this->order?->package_name,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
