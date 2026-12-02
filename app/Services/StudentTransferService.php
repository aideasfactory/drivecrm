<?php

declare(strict_types=1);

namespace App\Services;

use App\Actions\Instructor\GetInstructorFreeSlotsAction;
use App\Actions\Lesson\BookUnscheduledLessonIntoSlotAction;
use App\Actions\Student\Lesson\GetUnscheduledLessonsSummaryAction;
use App\Actions\Student\Transfer\ExecuteStudentTransferAction;
use App\Actions\Student\Transfer\GetOnboardedInstructorsAction;
use App\Actions\Student\Transfer\GetTransferableStudentsAction;
use App\Actions\Student\Transfer\PreviewStudentTransferAction;
use App\Enums\TransferLessonDecision;
use App\Enums\TransferReason;
use App\Models\CalendarItem;
use App\Models\Instructor;
use App\Models\Lesson;
use App\Models\Order;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class StudentTransferService extends BaseService
{
    public function __construct(
        protected GetTransferableStudentsAction $getTransferableStudents,
        protected GetOnboardedInstructorsAction $getOnboardedInstructors,
        protected PreviewStudentTransferAction $previewTransfer,
        protected ExecuteStudentTransferAction $executeTransfer,
        protected GetInstructorFreeSlotsAction $getInstructorFreeSlots,
        protected GetUnscheduledLessonsSummaryAction $getUnscheduledLessonsSummary,
        protected BookUnscheduledLessonIntoSlotAction $bookUnscheduledLessonIntoSlot,
    ) {}

    /**
     * @return EloquentCollection<int, Student>
     */
    public function getTransferableStudents(?string $search = null, ?int $limit = null): EloquentCollection
    {
        return ($this->getTransferableStudents)($search, $limit);
    }

    /**
     * @return EloquentCollection<int, Instructor>
     */
    public function getOnboardedInstructors(?string $search = null, ?int $limit = null): EloquentCollection
    {
        return ($this->getOnboardedInstructors)($search, $limit);
    }

    /**
     * @return array{
     *     source: Instructor,
     *     destination: Instructor,
     *     past_unsigned: Collection<int, Lesson>,
     *     future_free: Collection<int, Lesson>,
     *     future_clashes: Collection<int, array{lesson: Lesson, clashes_with: string, can_unschedule: bool}>,
     *     unscheduled: Collection<int, Lesson>,
     *     pending_orders: Collection<int, Order>,
     * }
     */
    public function previewTransfer(Student $student, Instructor $destination): array
    {
        return ($this->previewTransfer)($student, $destination);
    }

    /**
     * @param  array<int, TransferLessonDecision>  $pastLessonDecisions
     * @return array{
     *     student: Student,
     *     source_instructor: Instructor,
     *     destination_instructor: Instructor,
     *     moved_lessons: Collection<int, Lesson>,
     *     clashing_lessons: Collection<int, Lesson>,
     *     unscheduled_lessons: Collection<int, Lesson>,
     *     missed_lessons: Collection<int, Lesson>,
     *     cancelled_orders: Collection<int, Order>,
     *     problems: list<string>,
     * }
     */
    public function transferStudent(
        Student $student,
        Instructor $destination,
        User $admin,
        TransferReason $reason,
        ?string $notes = null,
        array $pastLessonDecisions = [],
    ): array {
        return ($this->executeTransfer)($student, $destination, $admin, $reason, $notes, $pastLessonDecisions);
    }

    /**
     * The instructor's free 2-hour slots for the next 4 weeks, and the pupil's
     * unscheduled lessons that can be booked into them: only lessons already
     * with this instructor (after the transfer) on an active booking. Before
     * the transfer that list is empty, so the slots are shown to look at only.
     *
     * @return array{slots: Collection<int, CalendarItem>, lessons: Collection<int, Lesson>}
     */
    public function getFreeSlotsForTransfer(Instructor $instructor, ?Student $student = null): array
    {
        $lessons = $student
            ? ($this->getUnscheduledLessonsSummary)($student)['lessons']
                ->filter(fn (Lesson $lesson): bool => (int) $lesson->instructor_id === $instructor->id
                    && (int) $student->instructor_id === $instructor->id
                    && $lesson->order?->isActive() === true)
                ->values()
            : collect();

        return [
            'slots' => ($this->getInstructorFreeSlots)($instructor),
            'lessons' => $lessons,
        ];
    }

    /**
     * Book one of the pupil's unscheduled lessons into a free slot.
     */
    public function bookUnscheduledLessonIntoSlot(Lesson $lesson, CalendarItem $slot, User $actor): Lesson
    {
        return ($this->bookUnscheduledLessonIntoSlot)($lesson, $slot, $actor);
    }
}
