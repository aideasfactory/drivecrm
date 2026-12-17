<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use App\Enums\InstructorAvailabilityStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InstructorPublicProfileResource extends JsonResource
{
    /**
     * Transform the instructor into a student-facing public profile.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $availabilityStatus = $this->availability_status ?? InstructorAvailabilityStatus::Available;

        return [
            'id' => $this->id,
            'name' => $this->user?->name,
            'bio' => $this->bio,
            'profile_picture_url' => $this->profile_picture_url,
            'phone' => $this->phone,
            'availability_status' => $availabilityStatus->value,
            'availability_status_reason' => $this->availability_status_reason?->value,
            'availability_status_reason_label' => $this->availabilityReasonLabel(),
            'availability_status_notes' => $this->availability_status_notes,
            'availability_status_changed_at' => $this->availability_status_changed_at?->toIso8601String(),
            'is_full' => $this->isMarkedFull(),
        ];
    }
}
