<?php

declare(strict_types=1);

namespace App\Http\Requests\GiftVoucher;

use Illuminate\Foundation\Http\FormRequest;

class AddManualCreditRequest extends FormRequest
{
    /**
     * GV-31: full-access owners only. Restricted owners (bookings team) can
     * view a learner's credit but not add to it; RestrictOwnerAccess also
     * keeps them off this gift-vouchers route.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasFullOwnerAccess() === true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'amount_pence' => ['required', 'integer', 'min:1', 'max:100000'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount_pence.required' => 'Enter the amount of credit to add.',
            'amount_pence.max' => 'Add no more than £1,000 at a time.',
            'reason.required' => 'Give a reason. It is kept in the learner\'s credit history.',
        ];
    }
}
