<?php

declare(strict_types=1);

namespace App\Http\Requests\GiftVoucher;

use Illuminate\Foundation\Http\FormRequest;

class CancelGiftVoucherRequest extends FormRequest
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
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Give a reason. It is kept in the voucher history.',
        ];
    }
}
