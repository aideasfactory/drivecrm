<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use App\Enums\InstructorAvailabilityStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InstructorProfileResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $availabilityStatus = $this->availability_status ?? InstructorAvailabilityStatus::Available;

        return [
            'id' => $this->id,
            'bio' => $this->bio,
            'transmission_type' => $this->transmission_type,
            'status' => $this->status,
            'availability_status' => $availabilityStatus->value,
            'availability_status_reason' => $this->availability_status_reason?->value,
            'availability_status_reason_label' => $this->availabilityReasonLabel(),
            'availability_status_notes' => $this->availability_status_notes,
            'availability_status_changed_at' => $this->availability_status_changed_at?->toIso8601String(),
            'phone' => $this->phone,
            'address' => $this->address,
            'postcode' => $this->postcode,
            'pin' => $this->pin,
            'onboarding_complete' => $this->onboarding_complete,
            'charges_enabled' => $this->charges_enabled,
            'payouts_enabled' => $this->payouts_enabled,
            'app_onboarding_step' => $this->app_onboarding_step,
            'app_onboarding_complete' => $this->hasCompletedAppOnboarding(),
            'profile_picture_url' => $this->profile_picture_url,
        ];
    }
}
