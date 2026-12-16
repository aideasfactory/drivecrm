<?php

declare(strict_types=1);

namespace App\Actions\Instructor;

use App\Enums\InstructorAvailabilityStatus;
use App\Enums\InstructorFullReason;
use App\Enums\UserRole;
use App\Models\Instructor;
use App\Models\User;
use App\Notifications\InstructorAvailabilityStatusChangedNotification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

class NotifyOwnersOfAvailabilityStatusChangeAction
{
    /**
     * Email all Owners when an instructor's Full/Available status changes.
     */
    public function __invoke(
        Instructor $instructor,
        InstructorAvailabilityStatus $previousStatus,
        InstructorAvailabilityStatus $newStatus,
        CarbonImmutable $changedAt,
        ?User $changedBy = null,
        ?InstructorFullReason $reason = null,
        ?string $notes = null,
    ): void {
        if ($previousStatus === $newStatus) {
            return;
        }

        $owners = User::query()
            ->where('role', UserRole::OWNER)
            ->where('exclude_from_emails', false)
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->orderBy('id')
            ->get();

        if ($owners->isEmpty()) {
            return;
        }

        try {
            Notification::send(
                $owners,
                new InstructorAvailabilityStatusChangedNotification(
                    instructor: $instructor,
                    previousStatus: $previousStatus,
                    newStatus: $newStatus,
                    changedAt: $changedAt,
                    changedBy: $changedBy,
                    reason: $reason,
                    notes: $notes,
                ),
            );
        } catch (Throwable $e) {
            Log::error('Failed to notify owners of instructor availability status change', [
                'instructor_id' => $instructor->id,
                'previous_status' => $previousStatus->value,
                'new_status' => $newStatus->value,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
