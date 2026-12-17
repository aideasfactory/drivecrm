<?php

declare(strict_types=1);

namespace App\Http\Requests\GiftVoucher;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResendGiftVoucherEmailRequest extends FormRequest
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
            'email' => ['required', Rule::in(['voucher', 'receipt'])],
            'to' => ['nullable', Rule::in(['recipient', 'buyer'])],
        ];
    }
}
