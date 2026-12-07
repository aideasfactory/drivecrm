<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\LessonCancellationReason;
use App\Models\Instructor;
use App\Models\Lesson;
use App\Models\Order;
use App\Models\Student;
use App\Support\BookingPayments;
use App\Support\LearnerCredit;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

/**
 * Emails Head Office when paid lessons are cancelled. Nothing is refunded or
 * paid out automatically: Head Office contacts the pupil and instructor, then
 * refunds the pupil or pays the instructor by hand.
 *
 * Lessons paid by the alternative method (the pupil paid the instructor
 * directly, e.g. a pay-in-full booking the instructor confirmed) are listed
 * apart: Drive never took that money, so there is nothing to refund in Stripe
 * and any refund is owed by the instructor. Signed-off cash lessons deleted by
 * an admin are listed the same way.
 */
class CancelledPaidLessonsReviewNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  Collection<int, Lesson>  $paidLessons  Cancelled lessons that had been paid for.
     * @param  array<int, int|null>  $hoursNotice  Hours' notice given for each lesson, keyed by lesson id (negative once it had started).
     * @param  array<int, int>  $creditRestored  Gift credit returned automatically, keyed by lesson id.
     * @param  bool  $deletedByAdmin  An admin deleted signed-off or past lessons that never took place, so notice and late-cancellation rules do not apply.
     */
    public function __construct(
        public ?Student $student,
        public ?Instructor $instructor,
        public ?Order $order,
        public Collection $paidLessons,
        public LessonCancellationReason $reasonCode,
        public ?string $details,
        public array $hoursNotice = [],
        public ?string $cancelledByName = null,
        public bool $guaranteeRemoved = false,
        public bool $deletedByAdmin = false,
        public array $creditRestored = [],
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
        $studentName = $this->student
            ? trim($this->student->first_name.' '.$this->student->surname)
            : 'Unknown student';
        $instructorName = $this->instructor?->user?->name ?? 'Unknown instructor';
        $paymentMode = $this->order?->payment_mode?->value ?? 'unknown';
        $details = trim((string) $this->details);

        [$alternativeLessons, $cardLessons] = $this->paidLessons
            ->partition(fn (Lesson $lesson): bool => $lesson->lessonPayment?->isPaidByAlternativeMethod() === true
                || ($lesson->order ?? $this->order)?->isCash() === true);
        $alternativeOnly = $cardLessons->isEmpty();

        $message = (new MailMessage)
            ->subject($alternativeOnly
                ? 'Action Required: Review Cancelled Lesson(s) Paid to the Instructor'
                : 'Action Required: Review Cancelled Paid Lesson(s)')
            ->greeting('Cancelled paid lessons to review');

        if ($this->deletedByAdmin) {
            $message->line('An admin has **deleted** one or more paid lessons that **did not take place** (they had been signed off or their time had passed). The pupil has not been emailed.');
        }

        $message
            ->line($alternativeOnly
                ? ($this->deletedByAdmin ? 'The pupil **paid the instructor for them directly** (cash or alternative payment method) and they' : 'A booking has been cancelled and one or more lessons the pupil **paid the instructor for directly** (alternative payment method)').' need a decision. Drive did not take this money, so there is nothing to refund in Stripe.'
                : 'A booking has been cancelled and one or more **paid** lessons need a decision. Nothing has been refunded to the pupil and the instructor has not been paid for these lessons.')
            ->line('')
            ->line("**Student:** {$studentName}")
            ->line("**Instructor:** {$instructorName}")
            ->line('**Order:** #'.($this->order?->id ?? 'n/a'))
            ->line("**Payment mode:** {$paymentMode}")
            ->line('**Cancelled in the system by:** '.($this->cancelledByName ?? 'Unknown'))
            ->line('')
            ->line('**Reason:** '.$this->reasonCode->label())
            ->line('**Who cancelled:** '.$this->reasonCode->cancelledByLabel())
            ->line('**Details:** '.($details === '' ? 'None given' : $details));

        if ($cardLessons->isNotEmpty()) {
            $this->addCardLessons($message, $cardLessons);
        }

        if ($alternativeLessons->isNotEmpty()) {
            $this->addAlternativeLessons($message, $alternativeLessons);
        }

        if ($this->guaranteeRemoved) {
            $message->line('')
                ->line("The Pass Your Test Guarantee has been removed from the pupil's account. Re-grant it if the pupil is not refunded.");
        }

        $message->line('');

        if ($this->deletedByAdmin) {
            $message->line('**What to do:** contact the pupil and the instructor to confirm the lesson did not take place. The pupil is normally owed what they paid, so ask the instructor to return it to them directly. Late-cancellation rules do not apply.');
        } elseif ($cardLessons->isNotEmpty()) {
            $message->line('**What to do:** contact the pupil and the instructor to confirm what happened. If the instructor cancelled, refund the pupil in Stripe. If the pupil cancelled with less than '.BookingPayments::lateCancellationHours().' hours\' notice, decide whether to refund the pupil or pay the instructor for the lesson.');
        }

        if (! $this->deletedByAdmin && $alternativeLessons->isNotEmpty()) {
            $message->line('**'.($cardLessons->isNotEmpty() ? 'For the lessons paid to the instructor' : 'What to do').':** contact the pupil and the instructor to confirm what happened. If the pupil is owed their money back (for example, the instructor cancelled), the instructor must return it to them directly. If the pupil cancelled with less than '.BookingPayments::lateCancellationHours().' hours\' notice, the instructor may keep it.');
        }

        $message->line('')
            ->line('Nothing has been refunded or paid out automatically.')
            ->salutation('— '.config('app.name'));

        return $message;
    }

    /**
     * List the card-paid lessons with the fee split and the Stripe refund.
     *
     * @param  Collection<int, Lesson>  $lessons
     */
    protected function addCardLessons(MailMessage $message, Collection $lessons): void
    {
        $message->line('')
            ->line('**Paid lessons cancelled:**');

        $totals = ['paid' => 0, 'lesson' => 0, 'booking_fee' => 0, 'digital_fee' => 0, 'test_pass_guarantee' => 0];
        foreach ($lessons as $lesson) {
            $breakdown = $this->paidBreakdown($lesson);

            foreach ($totals as $key => $value) {
                $totals[$key] = $value + $breakdown[$key];
            }

            $message->line('• '.$this->formatLesson($lesson, $breakdown).' — '.$this->formatNotice($lesson));
        }

        // A refund returns everything except the booking fee, which is kept.
        // Any gift-credit part is never refunded by card.
        $creditPence = $this->giftCreditPence($lessons);
        $refundPence = max(0, $totals['paid'] - $totals['booking_fee'] - $creditPence);

        $message->line('')
            ->line('**Total paid for cancelled lessons:** '.$this->formatPence($totals['paid']))
            ->line('Lessons: '.$this->formatPence($totals['lesson']))
            ->line('Digital fee: '.$this->formatPence($totals['digital_fee']));

        if ($totals['test_pass_guarantee'] > 0) {
            $message->line('Pass Your Test Guarantee: '.$this->formatPence($totals['test_pass_guarantee']));
        }

        $message->line('Booking fee (retained, not refunded): '.$this->formatPence($totals['booking_fee']))
            ->line('')
            ->line('**Amount to refund'.($creditPence > 0 ? ' by card' : '').' if the pupil is refunded:** '.$this->formatPence($refundPence));

        $this->addGiftCredit($message, $lessons);
    }

    /**
     * The gift-credit part of what was paid for these lessons.
     *
     * @param  Collection<int, Lesson>  $lessons
     */
    protected function giftCreditPence(Collection $lessons): int
    {
        $order = $this->order;

        if (! $order?->usesCredit()) {
            return 0;
        }

        $shares = LearnerCredit::lessonShares($order, $order->lessons()->with('lessonPayment')->get());

        return (int) $lessons->sum(fn (Lesson $lesson): int => $shares[$lesson->id] ?? 0);
    }

    /**
     * Lessons paid partly or fully with gift credit: say how much credit was
     * returned to the pupil automatically (cancelled with enough notice), so
     * only the card-paid part is ever refunded in Stripe, and how much was not
     * (late cancellations), which an owner can add back by hand if owed.
     *
     * @param  Collection<int, Lesson>  $lessons
     */
    protected function addGiftCredit(MailMessage $message, Collection $lessons): void
    {
        $creditPence = $this->giftCreditPence($lessons);
        $restoredPence = (int) array_sum($this->creditRestored);

        if ($creditPence === 0) {
            return;
        }

        $message->line('')
            ->line('**Paid with gift credit:** '.$this->formatPence($creditPence).' of the cancelled lessons was paid with the pupil\'s gift credit.');

        if ($restoredPence > 0) {
            $message->line('**Gift credit returned automatically:** '.$this->formatPence($restoredPence).' has been added back to the pupil\'s credit balance. Do not add it back by hand or refund it in Stripe — only the card-paid part follows the normal refund process.');
        }

        if ($creditPence > $restoredPence) {
            $message->line('**Gift credit not returned:** '.$this->formatPence($creditPence - $restoredPence).' (late cancellation). If the pupil is owed it, an owner can add it back as credit from Gift Vouchers.');
        }
    }

    /**
     * List the lessons the pupil paid the instructor for directly. No fees
     * were charged and Drive holds none of the money.
     *
     * @param  Collection<int, Lesson>  $lessons
     */
    protected function addAlternativeLessons(MailMessage $message, Collection $lessons): void
    {
        $message->line('')
            ->line('**Lessons paid to the instructor directly (cash or alternative payment method) cancelled:**');

        $totalPence = 0;
        foreach ($lessons as $lesson) {
            $paidPence = (int) ($lesson->lessonPayment?->amount_pence ?? 0);
            $totalPence += $paidPence;
            $confirmedBy = $lesson->lessonPayment?->alternativePaymentConfirmedBy?->name;

            $message->line('• '.$this->formatLessonTime($lesson).' — paid '.$this->formatPence($paidPence).' to the instructor'
                .($confirmedBy ? " (confirmed by {$confirmedBy})" : '')
                .' — '.$this->formatNotice($lesson));
        }

        $message->line('')
            ->line('**Total paid to the instructor for cancelled lessons:** '.$this->formatPence($totalPence).' (no booking or digital fees)')
            ->line('**Amount the instructor returns if the pupil is refunded:** '.$this->formatPence($totalPence));
    }

    /**
     * How much notice was given for a lesson, flagged when it was late.
     */
    protected function formatNotice(Lesson $lesson): string
    {
        if ($this->deletedByAdmin) {
            return 'deleted after the lesson time — it did not take place';
        }

        $hours = $this->hoursNotice[$lesson->id] ?? null;

        if ($hours === null) {
            return 'notice unknown';
        }

        if ($hours < 0) {
            return '**LATE** — cancelled after the lesson started';
        }

        $notice = $hours === 1 ? "1 hour's notice" : "{$hours} hours' notice";

        return $hours < BookingPayments::lateCancellationHours() ? "**LATE** — {$notice}" : $notice;
    }

    /**
     * What the student paid for a lesson, keyed for totalling.
     *
     * @return array{paid: int, lesson: int, booking_fee: int, digital_fee: int, test_pass_guarantee: int}
     */
    protected function paidBreakdown(Lesson $lesson): array
    {
        if ($this->order && ! $lesson->relationLoaded('order')) {
            $lesson->setRelation('order', $this->order);
        }

        $breakdown = $lesson->paymentBreakdown();

        return [
            'paid' => $breakdown['total_pence'],
            'lesson' => $breakdown['lesson_pence'],
            'booking_fee' => $breakdown['booking_fee_pence'],
            'digital_fee' => $breakdown['digital_fee_pence'],
            'test_pass_guarantee' => $breakdown['test_pass_guarantee_pence'],
        ];
    }

    /**
     * Format a single paid lesson with its date, amount paid and fee split.
     *
     * @param  array{paid: int, lesson: int, booking_fee: int, digital_fee: int, test_pass_guarantee: int}  $breakdown
     */
    protected function formatLesson(Lesson $lesson, array $breakdown): string
    {
        $line = $this->formatLessonTime($lesson).' — paid '.$this->formatPence($breakdown['paid']);

        if ($breakdown['booking_fee'] > 0 || $breakdown['digital_fee'] > 0 || $breakdown['test_pass_guarantee'] > 0) {
            $parts = [
                'lesson '.$this->formatPence($breakdown['lesson']),
                'booking fee '.$this->formatPence($breakdown['booking_fee']),
                'digital fee '.$this->formatPence($breakdown['digital_fee']),
            ];

            if ($breakdown['test_pass_guarantee'] > 0) {
                $parts[] = 'Pass Your Test Guarantee '.$this->formatPence($breakdown['test_pass_guarantee']);
            }

            $line .= ' ('.implode(', ', $parts).')';
        }

        return $line;
    }

    protected function formatLessonTime(Lesson $lesson): string
    {
        $date = $lesson->date?->format('l, j F Y') ?? 'Date unknown';
        $time = ($lesson->start_time && $lesson->end_time)
            ? ' at '.$lesson->start_time->format('H:i').' - '.$lesson->end_time->format('H:i')
            : '';

        return $date.$time;
    }

    protected function formatPence(int $pence): string
    {
        return '£'.number_format($pence / 100, 2);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'student_id' => $this->student?->id,
            'instructor_id' => $this->instructor?->id,
            'order_id' => $this->order?->id,
            'paid_lesson_ids' => $this->paidLessons->pluck('id')->all(),
            'reason_code' => $this->reasonCode->value,
            'details' => $this->details,
            'hours_notice' => $this->hoursNotice,
        ];
    }
}
