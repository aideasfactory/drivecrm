<?php

declare(strict_types=1);

namespace App\Actions\Lesson;

use App\Actions\Shared\LogActivityAction;
use App\Models\Lesson;
use App\Models\User;
use App\Notifications\InstructorLessonBookedByOfficeNotification;
use App\Services\PushNotificationService;
use Illuminate\Support\Facades\Log;
use Throwable;

class NotifyInstructorOfOfficeBookingAction
{
    public function __construct(
        protected PushNotificationService $pushNotificationService,
        protected LogActivityAction $logActivity,
    ) {}

    /**
     * Tell the instructor that Head Office has booked one of their pupil's
     * unscheduled lessons into their diary: an email, plus an app push when
     * they have the app. Runs after the booking is saved, so it never throws.
     */
    public function __invoke(Lesson $lesson, User $bookedBy): void
    {
        $lesson->loadMissing(['order.student', 'instructor.user']);

        $instructor = $lesson->instructor;
        $student = $lesson->order?->student;
        $user = $instructor?->user;

        if (! $instructor || ! $student || ! $user) {
            return;
        }

        $studentName = trim("{$student->first_name} {$student->surname}") ?: 'Your pupil';
        $when = InstructorLessonBookedByOfficeNotification::lessonWhen($lesson, 'D j M');

        try {
            $user->notify(new InstructorLessonBookedByOfficeNotification($lesson, $student, $instructor, $bookedBy));
        } catch (Throwable $e) {
            Log::error('Failed to email instructor about a lesson booked by Head Office', [
                'lesson_id' => $lesson->id,
                'instructor_id' => $instructor->id,
                'error' => $e->getMessage(),
            ]);
        }

        try {
            $this->pushNotificationService->queueIfHasToken(
                $user,
                'New lesson booked',
                "Head Office has booked {$studentName} in with you on {$when}.",
                [
                    'type' => 'lesson_booked_by_office',
                    'lesson_id' => $lesson->id,
                    'student_id' => $student->id,
                ],
            );

            ($this->logActivity)(
                $instructor,
                "Head Office ({$bookedBy->name}) booked {$studentName} in for {$when}",
                'booking',
                [
                    'lesson_id' => $lesson->id,
                    'student_id' => $student->id,
                    'booked_by_user_id' => $bookedBy->id,
                ],
            );
        } catch (Throwable $e) {
            Log::error('Failed to push instructor about a lesson booked by Head Office', [
                'lesson_id' => $lesson->id,
                'instructor_id' => $instructor->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
