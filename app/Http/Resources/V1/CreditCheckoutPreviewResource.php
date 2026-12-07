<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Pay-in-full checkout preview: the same figures the booking will use.
 * Send `credit_to_apply_pence` back as `expected_credit_pence` when booking.
 */
class CreditCheckoutPreviewResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'payment_mode' => 'upfront',
            'total_pence' => $this->resource['total_pence'],
            'discount_pence' => $this->resource['discount_pence'],
            'booking_fee_pence' => $this->resource['booking_fee_pence'],
            'digital_fee_pence' => $this->resource['digital_fee_pence'],
            'balance_pence' => $this->resource['balance_pence'],
            'use_credit' => $this->resource['use_credit'],
            'credit_to_apply_pence' => $this->resource['credit_to_apply_pence'],
            'amount_to_pay_pence' => $this->resource['amount_to_pay_pence'],
            'credit_left_after_pence' => $this->resource['credit_left_after_pence'],
            'payment_required' => $this->resource['amount_to_pay_pence'] > 0,
        ];
    }
}
