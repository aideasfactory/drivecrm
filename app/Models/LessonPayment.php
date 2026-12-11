<?php

namespace App\Models;

use App\Enums\LessonPaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'lesson_id',
        'amount_pence',
        'test_pass_guarantee_pence',
        'status',
        'payment_method',
        'alternative_payment_confirmed_at',
        'alternative_payment_confirmed_by',
        'due_date',
        'paid_at',
        'stripe_invoice_id',
        'invoice_cancelled_at',
        'stripe_charge_id',
    ];

    protected function casts(): array
    {
        return [
            'amount_pence' => 'integer',
            'test_pass_guarantee_pence' => 'integer',
            'status' => PaymentStatus::class,
            'payment_method' => LessonPaymentMethod::class,
            'alternative_payment_confirmed_at' => 'datetime',
            'due_date' => 'date',
            'paid_at' => 'datetime',
            'invoice_cancelled_at' => 'datetime',
        ];
    }

    /**
     * Get the lesson this payment belongs to.
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /**
     * The user (instructor or staff) who confirmed the pupil pays this lesson
     * by an alternative method.
     */
    public function alternativePaymentConfirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'alternative_payment_confirmed_by');
    }

    /**
     * True once the lesson has been recorded as paid outside Stripe.
     */
    public function isPaidByAlternativeMethod(): bool
    {
        return $this->isPaid() && $this->payment_method === LessonPaymentMethod::ALTERNATIVE;
    }

    /**
     * True when this lesson payment uses an alternative payment method,
     * whether it is still unpaid (due) or has been marked paid.
     */
    public function isAlternativePayment(): bool
    {
        return $this->payment_method === LessonPaymentMethod::ALTERNATIVE
            || $this->hasAlternativePaymentConfirmed();
    }

    /**
     * True when this lesson is marked as alternative payment and still unpaid.
     */
    public function isUnpaidAlternativePayment(): bool
    {
        return $this->isDue() && $this->isAlternativePayment();
    }

    /**
     * True when an instructor has confirmed this lesson is paid by an
     * alternative method. It is then never invoiced or chased.
     */
    public function hasAlternativePaymentConfirmed(): bool
    {
        return $this->alternative_payment_confirmed_at !== null;
    }

    /**
     * True when the lesson's invoice was voided because it was still unpaid a
     * week after the lesson (`lessons:cancel-overdue-invoices`).
     */
    public function hasInvoiceCancelled(): bool
    {
        return $this->invoice_cancelled_at !== null;
    }

    /**
     * Check if payment is paid.
     */
    public function isPaid(): bool
    {
        return $this->status === PaymentStatus::PAID;
    }

    /**
     * Check if payment is due.
     */
    public function isDue(): bool
    {
        return $this->status === PaymentStatus::DUE;
    }

    /**
     * Check if payment is refunded.
     */
    public function isRefunded(): bool
    {
        return $this->status === PaymentStatus::REFUNDED;
    }

    /**
     * Get formatted amount (e.g., "£50.00").
     */
    public function getFormattedAmountAttribute(): string
    {
        return '£'.number_format($this->amount_pence / 100, 2);
    }

    /**
     * The lesson fee the instructor is paid for this lesson, in pence.
     *
     * Booking fees, digital fees and any Pass Your Test Guarantee stay with
     * the platform. The payout uses the lesson price, so that is what
     * instructor payment emails show.
     */
    public function instructorLessonFeePence(): int
    {
        $this->loadMissing('lesson');

        return (int) ($this->lesson?->amount_pence ?? 0);
    }

    /**
     * Formatted lesson fee the instructor receives (e.g., "£30.00").
     */
    public function getFormattedInstructorLessonFeeAttribute(): string
    {
        return self::formatPence($this->instructorLessonFeePence());
    }

    /**
     * Calculate a single weekly payment amount (in pence) for the lesson at the
     * given index, spreading the order total — base lesson cost plus booking and
     * digital fees — evenly across every lesson. Any rounding remainder lands on
     * the final payment so the sum of all payments equals the order total exactly.
     */
    public static function weeklyAmountForIndex(int $orderTotalPence, int $lessonsCount, int $index): int
    {
        if ($lessonsCount < 1) {
            return 0;
        }

        $perPaymentPence = (int) round($orderTotalPence / $lessonsCount);

        if ($index >= $lessonsCount - 1) {
            return $orderTotalPence - ($perPaymentPence * ($lessonsCount - 1));
        }

        return $perPaymentPence;
    }

    /**
     * The share of an order's fee-inclusive total attributable to the lesson at
     * `$index` (in date order). Used for upfront orders so each paid lesson
     * record reflects what the student actually paid, matching weekly orders:
     * the lessons and fees are spread evenly and any paid Pass Your Test
     * Guarantee sits on the first lesson. Legacy orders without a stored total
     * fall back to the lesson price.
     */
    public static function orderShareForLesson(Order $order, Lesson $lesson, int $index, int $lessonsCount): int
    {
        if ($order->total_price_pence === null) {
            return (int) $lesson->amount_pence;
        }

        $guaranteePence = self::guaranteeShareForLesson($order, $index);
        $spreadTotalPence = (int) $order->total_price_pence - (int) ($order->test_pass_guarantee_pence ?? 0);

        return self::weeklyAmountForIndex($spreadTotalPence, $lessonsCount, $index) + $guaranteePence;
    }

    /**
     * The Pass Your Test Guarantee charge carried by the lesson at `$index`:
     * the full charge on the first lesson, nothing on the rest.
     */
    public static function guaranteeShareForLesson(Order $order, int $index): int
    {
        if ($order->total_price_pence === null || $index !== 0) {
            return 0;
        }

        return (int) ($order->test_pass_guarantee_pence ?? 0);
    }

    /**
     * Markdown lines itemising this payment (lesson cost, booking fee share,
     * digital fee share) for student-facing emails. Returns an empty array when
     * the order carries no fees.
     *
     * @return list<string>
     */
    public function costBreakdownLines(): array
    {
        $order = $this->lesson?->order;

        if (! $order) {
            return [];
        }

        return self::breakdownLines(self::weeklyBreakdown($order, (int) $this->amount_pence, (int) $this->test_pass_guarantee_pence));
    }

    /**
     * Format a payment breakdown as markdown lines, ending with a blank line so
     * the amount line that follows in the template stays separated. Returns an
     * empty array when there are no fee components.
     *
     * @param  array{lesson?: int, booking_fee?: int, digital_fee?: int, test_pass_guarantee?: int}  $breakdown
     * @return list<string>
     */
    public static function breakdownLines(array $breakdown): array
    {
        $lesson = (int) ($breakdown['lesson'] ?? 0);
        $bookingFee = (int) ($breakdown['booking_fee'] ?? 0);
        $digitalFee = (int) ($breakdown['digital_fee'] ?? 0);
        $testPassGuarantee = (int) ($breakdown['test_pass_guarantee'] ?? 0);

        if ($bookingFee <= 0 && $digitalFee <= 0 && $testPassGuarantee <= 0) {
            return [];
        }

        $lines = ['**Cost breakdown:**'];

        if ($lesson > 0) {
            $lines[] = 'Lesson cost: '.self::formatPence($lesson);
        }

        if ($bookingFee > 0) {
            $lines[] = 'Booking fee (weekly instalment): '.self::formatPence($bookingFee);
        }

        if ($digitalFee > 0) {
            $lines[] = 'Digital services fee (weekly instalment): '.self::formatPence($digitalFee);
        }

        if ($testPassGuarantee > 0) {
            $lines[] = 'Pass Your Test Guarantee: '.self::formatPence($testPassGuarantee);
        }

        $lines[] = '';

        return $lines;
    }

    /**
     * This payment's cost components as individual email placeholder values.
     *
     * @return array{lesson_cost: string, booking_fee: string, digital_fee: string, guarantee_fee: string, has_fees: bool}
     */
    public function costBreakdownPlaceholders(): array
    {
        $order = $this->lesson?->order;

        if (! $order) {
            return self::breakdownPlaceholders([]);
        }

        return self::breakdownPlaceholders(self::weeklyBreakdown($order, (int) $this->amount_pence, (int) $this->test_pass_guarantee_pence));
    }

    /**
     * A payment breakdown as individual email placeholder values. Amounts are
     * blank when zero so templates can wrap each line in `{{#if booking_fee}}…{{/if}}`;
     * `has_fees` matches when {@see breakdownLines()} would print a breakdown.
     *
     * @param  array{lesson?: int, booking_fee?: int, digital_fee?: int, test_pass_guarantee?: int}  $breakdown
     * @return array{lesson_cost: string, booking_fee: string, digital_fee: string, guarantee_fee: string, has_fees: bool}
     */
    public static function breakdownPlaceholders(array $breakdown): array
    {
        $lesson = (int) ($breakdown['lesson'] ?? 0);
        $bookingFee = (int) ($breakdown['booking_fee'] ?? 0);
        $digitalFee = (int) ($breakdown['digital_fee'] ?? 0);
        $testPassGuarantee = (int) ($breakdown['test_pass_guarantee'] ?? 0);

        return [
            'lesson_cost' => $lesson > 0 ? self::formatPence($lesson) : '',
            'booking_fee' => $bookingFee > 0 ? self::formatPence($bookingFee) : '',
            'digital_fee' => $digitalFee > 0 ? self::formatPence($digitalFee) : '',
            'guarantee_fee' => $testPassGuarantee > 0 ? self::formatPence($testPassGuarantee) : '',
            'has_fees' => $bookingFee > 0 || $digitalFee > 0 || $testPassGuarantee > 0,
        ];
    }

    protected static function formatPence(int $pence): string
    {
        return '£'.number_format($pence / 100, 2);
    }

    /**
     * Decompose a single weekly payment amount into its constituent cost
     * components — the lesson portion, the booking fee portion, and the
     * digital fee portion — based on the ratios stored on the order.
     *
     * The split is proportional to the order's own totals. The digital fee
     * component absorbs any rounding remainder so the three parts always
     * sum to $amountPence exactly. If the order has no meaningful totals
     * (legacy / zero-value), the entire amount is treated as the lesson
     * component.
     *
     * When the payment carries the Pass Your Test Guarantee add-on
     * ($testPassGuaranteePence), that amount is split out first and returned
     * under `test_pass_guarantee`; the rest is split as above.
     *
     * @return array{lesson: int, booking_fee: int, digital_fee: int, test_pass_guarantee?: int}
     */
    public static function weeklyBreakdown(Order $order, int $amountPence, int $testPassGuaranteePence = 0): array
    {
        $testPassGuaranteePence = max(0, min($testPassGuaranteePence, $amountPence));
        $spreadAmountPence = $amountPence - $testPassGuaranteePence;

        $packagePence = (int) ($order->package_total_price_pence ?? 0);
        $bookingPence = (int) ($order->booking_fee_pence ?? 0);
        $digitalPence = (int) ($order->digital_fee_pence ?? 0);
        $orderTotal = (int) ($order->total_price_pence ?? ($packagePence + $bookingPence + $digitalPence))
            - (int) ($order->test_pass_guarantee_pence ?? 0);

        if ($orderTotal <= 0 || $spreadAmountPence <= 0) {
            $breakdown = [
                'lesson' => $spreadAmountPence,
                'booking_fee' => 0,
                'digital_fee' => 0,
            ];
        } else {
            $lessonComponent = (int) round($spreadAmountPence * ($packagePence / $orderTotal));
            $bookingComponent = (int) round($spreadAmountPence * ($bookingPence / $orderTotal));
            $digitalComponent = $spreadAmountPence - $lessonComponent - $bookingComponent;

            $breakdown = [
                'lesson' => $lessonComponent,
                'booking_fee' => $bookingComponent,
                'digital_fee' => $digitalComponent,
            ];
        }

        if ($testPassGuaranteePence > 0) {
            $breakdown['test_pass_guarantee'] = $testPassGuaranteePence;
        }

        return $breakdown;
    }
}
