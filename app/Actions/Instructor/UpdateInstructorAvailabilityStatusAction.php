<?php

declare(strict_types=1);

namespace App\Actions\Instructor;

use App\Enums\InstructorAvailabilityStatus;
use App\Enums\InstructorFullReason;
use App\Models\Instructor;
use App\Models\InstructorAvailabilityStatusLog;
use App\Models\Student;
use App\Models\User;
use App\Services\StudentService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class UpdateInstructorAvailabilityStatusAction
{
    public function __construct(
        protected StudentService $studentService,
        protected NotifyOwnersOfAvailabilityStatusChangeAction $notifyOwnersOfAvailabilityStatusChange,
    ) {}

    /**
     * Toggle an instructor between Available and Full, recording a history
     * entry whenever the status changes (or when the Full reason/notes change).
     *
     * Does not alter open slots, existing bookings, lessons, or payments.
     */
    public function __invoke(
        Instructor $instructor,
        InstructorAvailabilityStatus $newStatus,
        ?User $actor = null,
        ?InstructorFullReason $reason = null,
        ?string $notes = null,
    ): Instructor {
        $normalizedNotes = $newStatus === InstructorAvailabilityStatus::Full
            ? ($notes !== null && trim($notes) !== '' ? trim($notes) : null)
            : null;
        $normalizedReason = $newStatus === InstructorAvailabilityStatus::Full
            ? ($reason ?? InstructorFullReason::Full)
            : null;

        $previousStatus = $instructor->availability_status ?? InstructorAvailabilityStatus::Available;
        $previousReason = $instructor->availability_status_reason;
        $previousNotes = $instructor->availability_status_notes;
        $previousChangedAt = $instructor->availability_status_changed_at;

        $statusChanged = $previousStatus !== $newStatus;
        $reasonOrNotesChanged = $newStatus === InstructorAvailabilityStatus::Full
            && ($previousReason !== $normalizedReason || $previousNotes !== $normalizedNotes);

        if (! $statusChanged && ! $reasonOrNotesChanged) {
            return $instructor;
        }

        $now = CarbonImmutable::now();

        $updatedInstructor = DB::transaction(function () use (
            $instructor,
            $previousStatus,
            $newStatus,
            $normalizedReason,
            $normalizedNotes,
            $previousChangedAt,
            $statusChanged,
            $actor,
            $now,
        ): Instructor {
            $durationFullSeconds = null;

            if ($statusChanged && $previousStatus === InstructorAvailabilityStatus::Full && $newStatus === InstructorAvailabilityStatus::Available) {
                $fullSince = $previousChangedAt;

                if ($fullSince === null) {
                    $lastFullLog = $instructor->availabilityStatusLogs()
                        ->where('new_status', InstructorAvailabilityStatus::Full->value)
                        ->latest('changed_at')
                        ->first();
                    $fullSince = $lastFullLog?->changed_at;
                }

                if ($fullSince !== null) {
                    $durationFullSeconds = max(0, (int) $fullSince->diffInSeconds($now));
                }
            }

            $instructor->forceFill([
                'availability_status' => $newStatus->value,
                'availability_status_reason' => $normalizedReason?->value,
                'availability_status_notes' => $normalizedNotes,
                'availability_status_changed_at' => $statusChanged ? $now : ($previousChangedAt ?? $now),
            ])->save();

            if ($statusChanged) {
                InstructorAvailabilityStatusLog::create([
                    'instructor_id' => $instructor->id,
                    'previous_status' => $previousStatus->value,
                    'new_status' => $newStatus->value,
                    'reason' => $normalizedReason?->value,
                    'notes' => $normalizedNotes,
                    'changed_by_user_id' => $actor?->id,
                    'changed_at' => $now,
                    'duration_full_seconds' => $durationFullSeconds,
                ]);
            }

            $actorLabel = $actor ? $actor->name : 'System';

            if ($newStatus === InstructorAvailabilityStatus::Full) {
                $reasonLabel = $normalizedReason?->label() ?? 'Full';
                $detail = $normalizedNotes ? "{$reasonLabel} ({$normalizedNotes})" : $reasonLabel;
                $message = $statusChanged
                    ? "{$actorLabel} marked instructor as Full ({$detail})"
                    : "{$actorLabel} updated Full reason to {$detail}";
            } else {
                $message = "{$actorLabel} marked instructor as Available for new learners";
            }

            $instructor->logActivity($message, 'availability_status', [
                'previous_status' => $previousStatus->value,
                'new_status' => $newStatus->value,
                'reason' => $normalizedReason?->value,
                'notes' => $normalizedNotes,
                'changed_by_user_id' => $actor?->id,
                'duration_full_seconds' => $durationFullSeconds,
            ]);

            return $instructor->fresh(['user']);
        });

        $instructor->students()
            ->select('id')
            ->chunkById(100, function ($students): void {
                foreach ($students as $student) {
                    /** @var Student $student */
                    $this->studentService->invalidateStudentDashboardCache($student);
                }
            });

        if ($statusChanged) {
            ($this->notifyOwnersOfAvailabilityStatusChange)(
                instructor: $updatedInstructor,
                previousStatus: $previousStatus,
                newStatus: $newStatus,
                changedAt: $now,
                changedBy: $actor,
                reason: $normalizedReason,
                notes: $normalizedNotes,
            );
        }

        return $updatedInstructor;
    }
}
