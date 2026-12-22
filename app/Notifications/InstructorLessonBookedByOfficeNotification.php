<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\EmailTemplateKey;
use App\Mail\RendersTemplatedMail;
use App\Models\Instructor;
use App\Models\Lesson;
use App\Models\Student;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InstructorLessonBookedByOfficeNotification extends Notification implements ShouldQueue
{
    use Queueable;
    use RendersTemplatedMail;

    public function __construct(
        public Lesson $lesson,
        public Student $student,
        public Instructor $instructor,
        public User $bookedBy,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->templatedMail(
            EmailTemplateKey::InstructorLessonBookedByOffice,
            [
                'recipient_name' => $this->instructor->first_name ?? 'there',
                'student_name' => trim("{$this->student->first_name} {$this->student->surname}") ?: 'Your pupil',
                'lesson_when' => self::lessonWhen($this->lesson, 'l, j F Y'),
                'package_name' => $this->lesson->order?->package_name ?? 'lesson',
                'booked_by_name' => $this->bookedBy->name ?? 'Head Office',
                'app_name' => config('app.name'),
            ],
        );
    }

    /**
     * The lesson's date and time, e.g. "Monday, 8 December 2026, 20:00 – 22:00".
     */
    public static function lessonWhen(Lesson $lesson, string $dateFormat): string
    {
        $when = $lesson->date?->format($dateFormat) ?? 'a date to be confirmed';

        if ($lesson->start_time && $lesson->end_time) {
            $when .= ', '.$lesson->start_time->format('H:i').' – '.$lesson->end_time->format('H:i');
        }

        return $when;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'lesson_id' => $this->lesson->id,
            'student_id' => $this->student->id,
            'instructor_id' => $this->instructor->id,
            'booked_by_user_id' => $this->bookedBy->id,
        ];
    }
}
