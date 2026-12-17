<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class CreditCheckoutPreviewRequest extends FormRequest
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
            'package_id' => ['required_without:slot_offer_id', 'prohibits:slot_offer_id', 'integer', 'exists:packages,id'],
            'slot_offer_id' => ['required_without:package_id', 'integer', 'exists:slot_offers,id'],
            'use_credit' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'package_id.required_without' => 'Choose a package or a lesson offer to preview.',
            'slot_offer_id.required_without' => 'Choose a package or a lesson offer to preview.',
            'package_id.prohibits' => 'Preview either a package or a lesson offer, not both.',
        ];
    }
}
