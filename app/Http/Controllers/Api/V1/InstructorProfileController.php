<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\Instructor\UpdateInstructorAvailabilityStatusAction;
use App\Enums\InstructorAvailabilityStatus;
use App\Enums\InstructorFullReason;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateInstructorAvailabilityStatusRequest;
use App\Http\Requests\Api\V1\UpdateInstructorProfilePictureRequest;
use App\Http\Requests\Api\V1\UpdateInstructorProfileRequest;
use App\Http\Resources\V1\InstructorProfileResource;
use App\Services\InstructorService;
use Illuminate\Support\Facades\Gate;

class InstructorProfileController extends Controller
{
    public function __construct(
        protected InstructorService $instructorService
    ) {}

    /**
     * Update the authenticated instructor's profile.
     */
    public function update(UpdateInstructorProfileRequest $request): InstructorProfileResource
    {
        $instructor = $request->user()->instructor;

        Gate::authorize('update', $instructor);

        $instructor = $this->instructorService->updateProfile($instructor, $request->validated());

        return new InstructorProfileResource($instructor);
    }

    /**
     * Upload or replace the authenticated instructor's profile picture.
     */
    public function updateProfilePicture(UpdateInstructorProfilePictureRequest $request): InstructorProfileResource
    {
        $instructor = $request->user()->instructor;

        Gate::authorize('update', $instructor);

        $instructor = $this->instructorService->updateProfilePicture(
            $instructor,
            $request->file('profile_picture')
        );

        return new InstructorProfileResource($instructor);
    }

    /**
     * Delete the authenticated instructor's profile picture.
     */
    public function deleteProfilePicture(): InstructorProfileResource
    {
        $instructor = request()->user()->instructor;

        Gate::authorize('update', $instructor);

        $instructor = $this->instructorService->deleteProfilePicture($instructor);

        return new InstructorProfileResource($instructor);
    }

    /**
     * Toggle the authenticated instructor between Available and Full.
     */
    public function updateAvailabilityStatus(
        UpdateInstructorAvailabilityStatusRequest $request,
        UpdateInstructorAvailabilityStatusAction $action,
    ): InstructorProfileResource {
        $instructor = $request->user()->instructor;

        Gate::authorize('update', $instructor);

        $validated = $request->validated();
        $newStatus = InstructorAvailabilityStatus::from($validated['availability_status']);
        $reason = isset($validated['reason']) && $validated['reason'] !== ''
            ? InstructorFullReason::from($validated['reason'])
            : null;

        $instructor = $action(
            instructor: $instructor,
            newStatus: $newStatus,
            actor: $request->user(),
            reason: $reason,
            notes: $validated['notes'] ?? null,
        );

        return new InstructorProfileResource($instructor);
    }
}
