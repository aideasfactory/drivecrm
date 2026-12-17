<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\InstructorAvailabilityStatus;
use App\Enums\InstructorFullReason;
use App\Models\Instructor;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;

/**
 * Tells Owners when an instructor switches between Available and Full so they
 * know straight away who can take new learners.
 */
class InstructorAvailabilityStatusChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Instructor $instructor,
        public InstructorAvailabilityStatus $previousStatus,
        public InstructorAvailabilityStatus $newStatus,
        public CarbonImmutable $changedAt,
        public ?User $changedBy = null,
        public ?InstructorFullReason $reason = null,
        public ?string $notes = null,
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
        $instructor = $this->instructor->loadMissing(['user']);
        $instructorName = $instructor->user?->name ?? 'Unknown instructor';
        $previousLabel = $this->previousStatus->label();
        $newLabel = $this->newStatus->label();
        $when = $this->changedAt
            ->timezone('Europe/London')
            ->format('l, j F Y \a\t H:i T');

        $recipientName = $notifiable instanceof User && filled($notifiable->name)
            ? $notifiable->name
            : 'there';

        $changedBySelf = $this->changedBy !== null && $this->changedBy->id === $instructor->user_id;
        $summary = $changedBySelf
            ? "{$instructorName} changed their availability status from **{$previousLabel}** to **{$newLabel}**."
            : "{$instructorName}'s availability status was changed from **{$previousLabel}** to **{$newLabel}**.";

        $message = (new MailMessage)
            ->subject("Instructor status changed: {$instructorName} is now {$newLabel}")
            ->greeting("Hello {$recipientName},")
            ->line($summary)
            ->line('')
            ->line("**Instructor:** {$instructorName}")
            ->line("**Previous status:** {$previousLabel}")
            ->line("**New status:** {$newLabel}");

        if ($this->newStatus === InstructorAvailabilityStatus::Full && $this->reason !== null) {
            $message->line("**Reason:** {$this->reason->label()}");
        }

        if ($this->newStatus === InstructorAvailabilityStatus::Full && filled($this->notes)) {
            $escapedNotes = str_replace(["\r\n", "\r", "\n"], "<br>\n", e($this->notes));
            $message->line(new HtmlString("<p><strong>Notes:</strong> {$escapedNotes}</p>"));
        }

        $message->line("**Changed at:** {$when}");

        if ($this->changedBy !== null) {
            $message->line("**Changed by:** {$this->changedBy->name}");
        }

        return $message
            ->action('View instructor', route('instructors.show', $instructor->id))
            ->salutation('— '.config('app.name'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'instructor_id' => $this->instructor->id,
            'previous_status' => $this->previousStatus->value,
            'new_status' => $this->newStatus->value,
            'reason' => $this->reason?->value,
            'notes' => $this->notes,
            'changed_by_user_id' => $this->changedBy?->id,
            'changed_at' => $this->changedAt->toIso8601String(),
        ];
    }
}
