<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Actions\Instructor\GetInstructorListAction;
use App\Enums\InstructorAvailabilityStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExportInstructorsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isOwner() === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'setup' => ['nullable', Rule::in([
                GetInstructorListAction::SETUP_COMPLETE,
                GetInstructorListAction::SETUP_INCOMPLETE,
            ])],
            'onboarding_email' => ['nullable', Rule::in([
                GetInstructorListAction::ONBOARDING_EMAIL_SENT,
                GetInstructorListAction::ONBOARDING_EMAIL_NOT_SENT,
            ])],
            'signed_up' => ['nullable', Rule::in([
                GetInstructorListAction::SIGNED_UP,
                GetInstructorListAction::NOT_SIGNED_UP,
            ])],
            'stripe' => ['nullable', Rule::in([
                GetInstructorListAction::STRIPE_CONNECTED,
                GetInstructorListAction::STRIPE_NOT_CONNECTED,
            ])],
            'availability' => ['nullable', Rule::in([
                GetInstructorListAction::AVAILABILITY_ADDED,
                GetInstructorListAction::AVAILABILITY_NOT_ADDED,
            ])],
            'low_availability' => ['nullable', Rule::in([
                GetInstructorListAction::LOW_AVAILABILITY,
                GetInstructorListAction::NOT_LOW_AVAILABILITY,
            ])],
            'needs_leads' => ['nullable', Rule::in([
                GetInstructorListAction::NEEDS_LEADS,
                GetInstructorListAction::DOES_NOT_NEED_LEADS,
            ])],
            'availability_status' => ['nullable', Rule::in(InstructorAvailabilityStatus::values())],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'setup.in' => 'The setup filter must be complete or incomplete.',
            'onboarding_email.in' => 'The onboarding email filter must be sent or not_sent.',
            'signed_up.in' => 'The signed up filter must be signed_up or not_signed_up.',
            'stripe.in' => 'The Stripe filter must be connected or not_connected.',
            'availability.in' => 'The availability filter must be added or not_added.',
            'low_availability.in' => 'The low availability filter must be low or not_low.',
            'needs_leads.in' => 'The needs leads filter must be yes or no.',
            'availability_status.in' => 'The availability status filter must be available or full.',
        ];
    }
}
