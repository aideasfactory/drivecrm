<?php

declare(strict_types=1);

namespace App\Actions\Student;

use App\Models\Instructor;
use App\Models\Lesson;
use App\Models\Student;
use App\Models\User;
use App\Notifications\StudentAssignedByAdminNotification;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AssignStudentToInstructorAction
{
    /**
     * Assign an unassigned student to an instructor. Used by admins from the
     * Students index when picking up an orphaned student. Re-assignment of a
     * student who already has an instructor should go through the Transfer
     * flow, which also handles future-lesson migration — this action will
     * refuse that case. The pupil's lessons waiting to be rebooked move to the
     * new instructor with them.
     */
    public function __invoke(Student $student, Instructor $instructor, User $admin): Student
    {
        if ($student->instructor_id !== null) {
            throw new RuntimeException('Student already has an instructor — use the transfer flow to re-assign.');
        }

        if ($instructor->isMarkedFull()) {
            throw new RuntimeException('Selected instructor is currently marked as Full and not accepting new learners.');
        }

        $instructor->loadMissing('user');

        $movedBankedLessonIds = DB::transaction(function () use ($student, $instructor): array {
            $movedBankedLessonIds = $this->moveBankedLessonsTo($student, $instructor);

            $student->update(['instructor_id' => $instructor->id]);

            return $movedBankedLessonIds;
        });

        $studentDisplayName = trim("{$student->first_name} {$student->surname}")
            ?: ($student->email ?? "Student #{$student->id}");
        $instructorName = $instructor->name ?? "Instructor #{$instructor->id}";

        $metadata = [
            'instructor_id' => $instructor->id,
            'assigned_by_user_id' => $admin->id,
            'moved_banked_lesson_ids' => $movedBankedLessonIds,
        ];

        $movedCount = count($movedBankedLessonIds);

        $student->logActivity(
            "Assigned to {$instructorName} by admin"
                .($movedCount > 0 ? " ({$movedCount} ".($movedCount === 1 ? 'lesson' : 'lessons').' to rebook moved to them)' : ''),
            'instructor_assigned',
            $metadata,
        );

        $instructor->logActivity(
            "Student {$studentDisplayName} assigned by admin",
            'student_gained',
            $metadata,
        );

        if ($instructor->user) {
            $instructor->user->notify(new StudentAssignedByAdminNotification($student, $instructor));
        }

        return $student->fresh(['instructor.user']);
    }

    /**
     * Hand the pupil's lessons waiting to be rebooked (banked, no date) to the
     * new instructor, as a transfer does, so they show in that instructor's
     * "To rebook" list and are rebooked into their diary. Lessons in a diary,
     * signed off or paid out are left alone, and no price, payment or invoice
     * changes.
     *
     * @return list<int> The IDs of the lessons moved
     */
    protected function moveBankedLessonsTo(Student $student, Instructor $instructor): array
    {
        $lessonIds = Lesson::query()
            ->banked()
            ->where(fn ($query) => $query->whereNull('instructor_id')->orWhere('instructor_id', '!=', $instructor->id))
            ->whereHas('order', fn ($query) => $query->where('student_id', $student->id))
            ->lockForUpdate()
            ->pluck('id')
            ->all();

        if ($lessonIds !== []) {
            Lesson::query()
                ->whereIn('id', $lessonIds)
                ->update(['instructor_id' => $instructor->id]);
        }

        return $lessonIds;
    }
}
