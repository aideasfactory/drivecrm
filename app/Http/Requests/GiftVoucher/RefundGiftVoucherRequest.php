<?php

declare(strict_types=1);

namespace App\Http\Requests\GiftVoucher;

use Illuminate\Foundation\Http\FormRequest;

class RefundGiftVoucherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'amount_pence' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount_pence.required' => 'Enter the amount to refund.',
            'amount_pence.min' => 'Enter the amount to refund.',
            'reason.required' => 'Give a reason. It is kept in the voucher history.',
        ];
    }
}
