<?php

declare(strict_types=1);

namespace App\Http\Requests\GiftVoucher;

use App\Support\GiftVouchers;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StartGiftVoucherPurchaseRequest extends FormRequest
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
            'amount_pence' => ['required', 'integer', Rule::in(array_keys(GiftVouchers::offeredPrices()))],
            'buyer_name' => ['required', 'string', 'max:255'],
            'buyer_email' => ['required', 'string', 'email:rfc', 'max:255'],
            'send_as_gift' => ['sometimes', 'boolean'],
            'recipient_name' => ['nullable', 'required_if_accepted:send_as_gift', 'string', 'max:255'],
            'recipient_email' => ['nullable', 'required_if_accepted:send_as_gift', 'string', 'email:rfc', 'max:255'],
            'message' => ['nullable', 'string', 'max:'.GiftVouchers::messageMaxLength()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount_pence.required' => 'Choose a voucher amount.',
            'amount_pence.in' => 'Choose one of the voucher amounts shown.',
            'buyer_name.required' => 'Enter your name.',
            'buyer_email.required' => 'Enter your email address.',
            'buyer_email.email' => 'Enter a valid email address.',
            'recipient_name.required_if_accepted' => "Enter the recipient's name.",
            'recipient_email.required_if_accepted' => "Enter the recipient's email address.",
            'recipient_email.email' => 'Enter a valid email address for the recipient.',
            'message.max' => 'Keep the message to '.GiftVouchers::messageMaxLength().' characters or fewer.',
        ];
    }
}
