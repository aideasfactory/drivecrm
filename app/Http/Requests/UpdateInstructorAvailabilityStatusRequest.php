<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\InstructorAvailabilityStatus;
use App\Enums\InstructorFullReason;
use App\Models\Instructor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInstructorAvailabilityStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var Instructor|null $instructor */
        $instructor = $this->route('instructor');

        if (! $user || ! $instructor) {
            return false;
        }

        if ($user->isOwner()) {
            return true;
        }

        return $user->isInstructor() && $instructor->user_id === $user->id;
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
