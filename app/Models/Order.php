<?php

namespace App\Models;

use App\Enums\LessonStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMode;
use App\Enums\PaymentStatus;
use App\Support\LearnerCredit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    /**
     * Shown to an instructor who tries to cancel a lesson Head Office booked.
     */
    public const HEAD_OFFICE_RESCHEDULE_ONLY_MESSAGE = 'This lesson can only be rearranged, to cancel please contact support.';

    protected $fillable = [
        'student_id',
        'instructor_id',
        'package_id',
        'package_name',
        'package_total_price_pence',
        'package_lesson_price_pence',
        'package_lessons_count',
        'price_uplift_pence',
        'booking_fee_pence',
        'digital_fee_pence',
        'total_price_pence',
        'payment_mode',
        'status',
        'stripe_payment_intent_id',
        'stripe_charge_id',
        'stripe_subscription_id',
        'discount_code_id',
        'discount_percentage',
        'discount_code',
        'discount_pence',
        'credit_applied_pence',
        'includes_test_pass_guarantee',
        'test_pass_guarantee_pence',
        'payment_hold_expires_at',
        'invoice_sent_at',
        'purchase_tracked_at',
        'booked_by_user_id',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'payment_mode' => PaymentMode::class,
            'status' => OrderStatus::class,
            'source' => OrderSource::class,
            'package_total_price_pence' => 'integer',
            'package_lesson_price_pence' => 'integer',
            'package_lessons_count' => 'integer',
            'price_uplift_pence' => 'integer',
            'booking_fee_pence' => 'integer',
            'digital_fee_pence' => 'integer',
            'total_price_pence' => 'integer',
            'discount_percentage' => 'integer',
            'discount_pence' => 'integer',
            'credit_applied_pence' => 'integer',
            'includes_test_pass_guarantee' => 'boolean',
            'test_pass_guarantee_pence' => 'integer',
            'payment_hold_expires_at' => 'datetime',
            'invoice_sent_at' => 'datetime',
            'purchase_tracked_at' => 'datetime',
        ];
    }

    /**
     * Get the student who enrolled.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    /**
     * Get the assigned instructor.
     */
    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Instructor::class);
    }

    /**
     * The bookings-team user who booked this order on the student's behalf.
     */
    public function bookedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'booked_by_user_id');
    }

    /**
     * Get the package.
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * Get the discount code used for this order.
     */
    public function discountCode(): BelongsTo
    {
        return $this->belongsTo(DiscountCode::class, 'discount_code_id');
    }

    /**
     * Whether a discount code was taken off this order's package price.
     * Older orders only carry the percentage; newer ones the amount too.
     */
    public function hasDiscount(): bool
    {
        return (int) $this->discount_pence > 0 || (int) $this->discount_percentage > 0;
    }

    /**
     * Gift credit set aside for, or spent on, this order.
     */
    public function creditAllocations(): HasMany
    {
        return $this->hasMany(LearnerCreditAllocation::class);
    }

    /**
     * Whether gift credit pays for some or all of this order.
     */
    public function usesCredit(): bool
    {
        return (int) $this->credit_applied_pence > 0;
    }

    /**
     * What is left to pay by card once gift credit is taken off. The order's
     * price itself is never changed by credit.
     */
    public function amountDueByCardPence(): int
    {
        return max(0, (int) $this->total_price_pence - (int) $this->credit_applied_pence);
    }

    /**
     * Receipt lines showing how a pay-in-full order was split between gift
     * credit and card. Empty when no credit was applied.
     *
     * @return list<string>
     */
    public function giftCreditReceiptLines(): array
    {
        if (! $this->usesCredit()) {
            return [];
        }

        return [
            '**Paid with gift credit:** '.LearnerCredit::formatPence((int) $this->credit_applied_pence),
            '**Paid by card:** '.LearnerCredit::formatPence($this->amountDueByCardPence()),
        ];
    }

    /**
     * Get lessons for this order.
     */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class);
    }

    /**
     * Get lesson payments for this order.
     */
    public function lessonPayments(): HasMany
    {
        return $this->hasManyThrough(LessonPayment::class, Lesson::class);
    }

    /**
     * The payment for the earliest lesson on a weekly order — the one taken at booking.
     */
    public function firstLessonPayment(): ?LessonPayment
    {
        return LessonPayment::query()
            ->join('lessons', 'lessons.id', '=', 'lesson_payments.lesson_id')
            ->where('lessons.order_id', $this->id)
            ->orderBy('lessons.date')
            ->orderBy('lessons.start_time')
            ->orderBy('lesson_payments.id')
            ->select('lesson_payments.*')
            ->first();
    }

    /**
     * The first payment the student makes, worked out from the order snapshot so
     * it is available even after a released booking's payment records are gone:
     * the full total for upfront orders, or the first weekly instalment plus any
     * Pass Your Test Guarantee for weekly orders.
     */
    public function firstPaymentPence(): int
    {
        $totalPence = (int) ($this->total_price_pence ?? $this->package_total_price_pence ?? 0);

        if (! $this->isWeekly()) {
            return $totalPence;
        }

        $guaranteePence = $this->firstPaymentGuaranteePence();

        return LessonPayment::weeklyAmountForIndex($totalPence - $guaranteePence, (int) $this->package_lessons_count, 0)
            + $guaranteePence;
    }

    /**
     * The first payment itemised into lessons, booking fee, digital fee and any
     * Pass Your Test Guarantee. Uses the stored first weekly payment when there
     * is one, otherwise the order snapshot. The parts sum to `total_pence`.
     *
     * @return array{total_pence: int, lesson_pence: int, booking_fee_pence: int, digital_fee_pence: int, test_pass_guarantee_pence: int}
     */
    public function firstPaymentBreakdown(): array
    {
        $payment = $this->isWeekly() ? $this->firstLessonPayment() : null;

        $totalPence = $payment ? (int) $payment->amount_pence : $this->firstPaymentPence();
        $guaranteePence = $payment ? (int) $payment->test_pass_guarantee_pence : $this->firstPaymentGuaranteePence();

        $split = LessonPayment::weeklyBreakdown($this, $totalPence, $guaranteePence);

        return [
            'total_pence' => $totalPence,
            'lesson_pence' => $split['lesson'],
            'booking_fee_pence' => $split['booking_fee'],
            'digital_fee_pence' => $split['digital_fee'],
            'test_pass_guarantee_pence' => $split['test_pass_guarantee'] ?? 0,
        ];
    }

    /**
     * The Pass Your Test Guarantee charge included in the first payment.
     */
    public function firstPaymentGuaranteePence(): int
    {
        return $this->total_price_pence === null ? 0 : (int) ($this->test_pass_guarantee_pence ?? 0);
    }

    /**
     * Check if order is active.
     */
    public function isActive(): bool
    {
        return $this->status === OrderStatus::ACTIVE;
    }

    /**
     * Whether the order was released because its first payment never arrived
     * before the hold ran out.
     */
    public function isExpired(): bool
    {
        return $this->status === OrderStatus::EXPIRED;
    }

    /**
     * Whether the order is closed without going ahead: cancelled, or expired
     * unpaid. A payment that lands on a closed order must be refunded.
     */
    public function isClosed(): bool
    {
        return in_array($this->status, [OrderStatus::CANCELLED, OrderStatus::EXPIRED], true);
    }

    /**
     * Whether the bookings team booked this order on the student's behalf.
     */
    public function isStaffBooking(): bool
    {
        return $this->booked_by_user_id !== null;
    }

    /**
     * Whether Head Office (the bookings team) booked this order on the
     * student's behalf, rather than the instructor or the learner.
     */
    public function wasBookedByHeadOffice(): bool
    {
        return $this->source === OrderSource::BOOKINGS_TEAM || $this->isStaffBooking();
    }

    /**
     * Whether the user may cancel lessons in this order. Instructors can only
     * rearrange lessons Head Office booked; owners can still cancel them.
     */
    public function canBeCancelledBy(?User $user): bool
    {
        return ! ($user?->isInstructor() === true && $this->wasBookedByHeadOffice());
    }

    /**
     * Whether an instructor booked this order: in the instructor app, or from
     * the CRM while signed in as an instructor.
     */
    public function wasBookedByInstructor(): bool
    {
        return $this->source === OrderSource::INSTRUCTOR_APP
            || ($this->source === OrderSource::CRM && $this->bookedBy?->isInstructor() === true);
    }

    /**
     * Check if order is pending.
     */
    public function isPending(): bool
    {
        return $this->status === OrderStatus::PENDING;
    }

    /**
     * Whether the order is still waiting for its first payment and its slot
     * hold has not yet run out.
     */
    public function isAwaitingFirstPayment(): bool
    {
        return $this->isPending()
            && ! $this->isImported()
            && ! $this->hasPaymentHoldExpired();
    }

    /**
     * Whether the order had a slot hold that has now passed.
     */
    public function hasPaymentHoldExpired(): bool
    {
        return $this->payment_hold_expires_at !== null && $this->payment_hold_expires_at->isPast();
    }

    /**
     * Check if payment is upfront.
     */
    public function isUpfront(): bool
    {
        return $this->payment_mode === PaymentMode::UPFRONT;
    }

    /**
     * Check if payment is weekly.
     */
    public function isWeekly(): bool
    {
        return $this->payment_mode === PaymentMode::WEEKLY;
    }

    /**
     * Check if the order holds lessons imported from another system.
     * Imported orders have no Stripe payment and never create payouts.
     */
    public function isImported(): bool
    {
        return $this->payment_mode === PaymentMode::IMPORTED;
    }

    /**
     * Check if the pupil pays the instructor in cash at each lesson. Cash
     * orders never touch Stripe: no checkout, invoices, fees or payouts.
     */
    public function isCash(): bool
    {
        return $this->payment_mode === PaymentMode::CASH;
    }

    /**
     * Whether the booking was ever paid for. Confirmation records the payment
     * (paid lesson payments, or the upfront payment intent on older orders), so
     * a cancelled order with none of these was cancelled before it was paid.
     */
    public function wasPaidBeforeClosing(): bool
    {
        return $this->stripe_payment_intent_id !== null
            || LessonPayment::query()
                ->whereHas('lesson', fn ($query) => $query->where('order_id', $this->id))
                ->whereIn('status', [PaymentStatus::PAID, PaymentStatus::REFUNDED])
                ->exists();
    }

    /**
     * Whether lessons on this order count as paid without a per-lesson
     * payment row: a confirmed upfront order, an imported order (settled
     * outside the platform), or a cash order (paid to the instructor at the
     * lesson; its payment row is only recorded at sign-off).
     */
    public function isPrepaid(): bool
    {
        return ($this->isUpfront() && $this->isActive()) || $this->isImported() || $this->isCash();
    }

    /**
     * Get formatted total price from snapshot (e.g., "£500.00").
     */
    public function getFormattedPackageTotalPriceAttribute(): string
    {
        return '£'.number_format(($this->package_total_price_pence ?? 0) / 100, 2);
    }

    /**
     * Get the actual amount charged for the order, including booking and digital
     * fees (e.g., "£612.50"). Mirrors the amount Stripe charges at checkout,
     * falling back to the package total for legacy orders without a stored total.
     */
    public function getFormattedAmountPaidAttribute(): string
    {
        $amountPence = $this->total_price_pence ?? $this->package_total_price_pence ?? 0;

        return '£'.number_format($amountPence / 100, 2);
    }

    /**
     * Get the formatted booking fee (e.g., "£9.99").
     */
    public function getFormattedBookingFeeAttribute(): string
    {
        return '£'.number_format(($this->booking_fee_pence ?? 0) / 100, 2);
    }

    /**
     * Get the formatted one-off digital fee (e.g., "£39.90").
     */
    public function getFormattedDigitalFeeAttribute(): string
    {
        return '£'.number_format(($this->digital_fee_pence ?? 0) / 100, 2);
    }

    /**
     * Get the formatted Pass Your Test Guarantee charge (e.g., "£50.00").
     */
    public function getFormattedTestPassGuaranteeAttribute(): string
    {
        return '£'.number_format(($this->test_pass_guarantee_pence ?? 0) / 100, 2);
    }

    /**
     * Whether the order carries anything on top of the lessons: a booking fee,
     * a digital fee or the Pass Your Test Guarantee (paid or included free).
     */
    public function hasFees(): bool
    {
        return ($this->booking_fee_pence ?? 0) > 0
            || ($this->digital_fee_pence ?? 0) > 0
            || (bool) $this->includes_test_pass_guarantee;
    }

    /**
     * Get the regular weekly instalment the student pays, including their share
     * of the booking and digital fees (e.g., "£65.99"). Any paid Pass Your Test
     * Guarantee is charged on top of the first instalment only, so it is left
     * out here. The last instalment absorbs any rounding remainder.
     */
    public function getFormattedWeeklyInstalmentAttribute(): string
    {
        $lessonsCount = (int) ($this->package_lessons_count ?? 0);
        $totalPence = (int) ($this->total_price_pence ?? $this->package_total_price_pence ?? 0)
            - (int) ($this->test_pass_guarantee_pence ?? 0);

        return '£'.number_format(LessonPayment::weeklyAmountForIndex($totalPence, $lessonsCount, 0) / 100, 2);
    }

    /**
     * Lines itemising the order cost for student-facing emails: the lessons,
     * each non-zero fee and the Pass Your Test Guarantee when included. The
     * total is left to the caller so each email can label it ("Total",
     * "Total paid").
     *
     * @return list<string>
     */
    public function costBreakdownLines(): array
    {
        $lines = ["Lessons: {$this->formatted_package_total_price}"];

        if ($this->booking_fee_pence > 0) {
            $lines[] = "Booking fee: {$this->formatted_booking_fee}";
        }

        if ($this->digital_fee_pence > 0) {
            $lines[] = "Digital fee: {$this->formatted_digital_fee}";
        }

        if ($this->includes_test_pass_guarantee) {
            $lines[] = $this->test_pass_guarantee_pence > 0
                ? "Pass Your Test Guarantee: {$this->formatted_test_pass_guarantee}"
                : 'Pass Your Test Guarantee: Included free';
        }

        return $lines;
    }

    /**
     * The order's cost components as individual email placeholder values.
     * Amounts are blank when zero so templates can wrap each line in
     * `{{#if booking_fee}}…{{/if}}`.
     *
     * @return array{lesson_cost: string, booking_fee: string, digital_fee: string, guarantee_fee: string, guarantee_included_free: bool, has_fees: bool}
     */
    public function costBreakdownPlaceholders(): array
    {
        $hasPaidGuarantee = $this->includes_test_pass_guarantee && $this->test_pass_guarantee_pence > 0;

        return [
            'lesson_cost' => $this->formatted_package_total_price,
            'booking_fee' => $this->booking_fee_pence > 0 ? $this->formatted_booking_fee : '',
            'digital_fee' => $this->digital_fee_pence > 0 ? $this->formatted_digital_fee : '',
            'guarantee_fee' => $hasPaidGuarantee ? $this->formatted_test_pass_guarantee : '',
            'guarantee_included_free' => (bool) $this->includes_test_pass_guarantee && ! $hasPaidGuarantee,
            'has_fees' => $this->hasFees(),
        ];
    }

    /**
     * The order's lessons that have not been cancelled, in date order, as one
     * email line each (e.g. "Lesson 1: Tuesday, October 27, 2026 at 10:00 AM").
     */
    public function bookedLessonsList(): string
    {
        return $this->lessons()
            ->where('status', '!=', LessonStatus::CANCELLED)
            ->orderBy('date')
            ->orderBy('start_time')
            ->get()
            ->values()
            ->map(fn (Lesson $lesson, int $index): string => 'Lesson '.($index + 1).': '
                .$lesson->date->format('l, F j, Y')
                .($lesson->start_time ? ' at '.$lesson->start_time->format('g:i A') : ''))
            ->implode("\n");
    }

    /**
     * The order's dated lessons that have not been cancelled, in date order,
     * as one email line each with the instructor, start time, duration and
     * the learner's pickup point, e.g. "Lesson 1: Tuesday, 27 October 2026
     * at 10:00 (2 hours) with Sam Taylor. Pickup: 1 High Street, AB1 2CD".
     * Banked lessons have no date and are left out, as are parts with no value.
     */
    public function lessonDetailsList(): string
    {
        $pickup = $this->pickupLocationLine();
        $orderInstructorName = $this->instructor?->user?->name;

        return $this->lessons()
            ->with('instructor.user')
            ->where('status', '!=', LessonStatus::CANCELLED)
            ->whereNotNull('date')
            ->orderBy('date')
            ->orderBy('start_time')
            ->get()
            ->values()
            ->map(function (Lesson $lesson, int $index) use ($pickup, $orderInstructorName): string {
                $duration = $lesson->start_time && $lesson->end_time
                    ? self::formatLessonDuration((int) round($lesson->start_time->diffInMinutes($lesson->end_time)))
                    : null;
                $instructorName = $lesson->instructor?->user?->name ?? $orderInstructorName;

                return 'Lesson '.($index + 1).': '
                    .$lesson->date->format('l, j F Y')
                    .($lesson->start_time ? ' at '.$lesson->start_time->format('H:i') : '')
                    .($duration ? " ({$duration})" : '')
                    .($instructorName ? " with {$instructorName}" : '')
                    .($pickup ? ". Pickup: {$pickup}" : '');
            })
            ->implode("\n");
    }

    /**
     * The learner's default pickup point (or their first one) as a single
     * line, or null when they have none.
     */
    protected function pickupLocationLine(): ?string
    {
        $pickupPoint = $this->student?->pickupPoints()
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();

        if (! $pickupPoint) {
            return null;
        }

        $address = trim((string) preg_replace('/\s+/', ' ', (string) $pickupPoint->address));
        $postcode = trim((string) preg_replace('/\s+/', ' ', (string) $pickupPoint->postcode));

        if ($postcode !== '' && str_contains(strtoupper(str_replace(' ', '', $address)), strtoupper(str_replace(' ', '', $postcode)))) {
            $postcode = '';
        }

        $line = implode(', ', array_filter([$address, $postcode], fn (string $part): bool => $part !== ''));

        return $line !== '' ? $line : null;
    }

    /**
     * e.g. "45 minutes", "1 hour", "1 hour 30 minutes", "2 hours".
     */
    protected static function formatLessonDuration(int $minutes): ?string
    {
        if ($minutes <= 0) {
            return null;
        }

        $hours = intdiv($minutes, 60);
        $remainder = $minutes % 60;

        return trim(
            ($hours > 0 ? $hours.' '.($hours === 1 ? 'hour' : 'hours') : '')
            .($remainder > 0 ? ' '.$remainder.' minutes' : '')
        );
    }

    /**
     * Get formatted lesson price from snapshot (e.g., "£50.00").
     */
    public function getFormattedPackageLessonPriceAttribute(): string
    {
        return '£'.number_format(($this->package_lesson_price_pence ?? 0) / 100, 2);
    }

    /**
     * Get formatted weekly payment from snapshot data.
     * Uses the stored lesson price, not the live package calculation.
     */
    public function getFormattedWeeklyPaymentAttribute(): string
    {
        if (! $this->package_lesson_price_pence || ! $this->package_lessons_count) {
            return '£0.00';
        }

        return '£'.number_format($this->package_lesson_price_pence / 100, 2);
    }
}
