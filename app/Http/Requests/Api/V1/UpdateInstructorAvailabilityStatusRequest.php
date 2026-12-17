<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Enums\InstructorAvailabilityStatus;
use App\Enums\InstructorFullReason;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInstructorAvailabilityStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isInstructor() === true && $this->user()?->instructor !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'availability_status' => ['required', 'string', Rule::in(InstructorAvailabilityStatus::values())],
            'reason' => ['nullable', 'string', Rule::in(InstructorFullReason::values())],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'availability_status.required' => 'Please choose an availability status.',
            'availability_status.in' => 'Availability status must be either available or full.',
            'reason.in' => 'Please select a valid reason.',
            'notes.max' => 'Notes must be 500 characters or fewer.',
        ];
    }
}
