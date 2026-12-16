<?php

declare(strict_types=1);

namespace App\Actions\Report;

use App\Enums\LessonPaymentMethod;
use App\Enums\LessonStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMode;
use App\Enums\PaymentStatus;
use App\Models\Lesson;
use App\Models\LessonPayment;
use App\Models\Order;
use App\Models\Student;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class GetFeesAndGuaranteesDueReportAction
{
    /**
     * Build a read-only report of Fees (booking fee + digital fee) and Pass Your
     * Test Guarantees currently due, keeping lesson payments in a separate
     * component so platform amounts owed to DRIVE are never mixed with lesson
     * payments owed to instructors.
     *
     * Two sources of due amounts exist in the system:
     *  1. Weekly `LessonPayment` rows with status `due` on active/completed
     *     orders or on pending orders whose payment hold has not expired
     *     (excluding cancelled lessons, voided overdue invoices, and
     *     alternative-payment lessons where fees are waived). Each row is
     *     decomposed via `LessonPayment::weeklyBreakdown()`.
     *  2. Pending pay-in-full (`upfront`) orders still awaiting their first
     *     payment (hold not expired), which do not have `LessonPayment` rows
     *     until payment succeeds. Their amounts come directly from the order
     *     snapshot columns.
     *
     * Cash and imported orders carry no Stripe fees or guarantees and are
     * excluded.
     *
     * @return array{
     *     rows: Collection<int, array{
     *         row_key: string,
     *         source_type: string,
     *         order_id: int,
     *         lesson_id: ?int,
     *         lesson_payment_id: ?int,
     *         student_id: ?int,
     *         instructor_id: ?int,
     *         learner_name: string,
     *         learner_email: ?string,
     *         instructor_name: ?string,
     *         package_name: string,
     *         payment_mode: string,
     *         payment_mode_label: string,
     *         booking_status: string,
     *         booking_status_label: string,
     *         due_date: ?string,
     *         lesson_date: ?string,
     *         booking_fee_pence: int,
     *         digital_fee_pence: int,
     *         test_pass_guarantee_pence: int,
     *         fees_and_guarantee_pence: int,
     *         lesson_pence: int,
     *         total_pence: int,
     *     }>,
     *     totals: array{
     *         items_count: int,
     *         items_with_fees_or_guarantee_count: int,
     *         guarantees_due_count: int,
     *         booking_fee_due_pence: int,
     *         digital_fee_due_pence: int,
     *         test_pass_guarantee_due_pence: int,
     *         fees_and_guarantee_due_pence: int,
     *         lesson_payments_due_pence: int,
     *         combined_total_due_pence: int,
     *     },
     *     generated_at: string,
     * }
     */
    public function __invoke(
        ?string $dueFrom = null,
        ?string $dueTo = null,
        ?string $paymentMode = null,
        ?string $bookingStatus = null,
    ): array {
        $now = CarbonImmutable::now();

        $rows = collect();

        if ($paymentMode === null || $paymentMode === PaymentMode::WEEKLY->value) {
            $rows = $rows->merge($this->dueWeeklyPaymentRows($now, $bookingStatus));
        }

        if (
            ($paymentMode === null || $paymentMode === PaymentMode::UPFRONT->value)
            && ($bookingStatus === null || $bookingStatus === 'pending')
        ) {
            $rows = $rows->merge($this->pendingUpfrontOrderRows($now));
        }

        if ($dueFrom !== null && $dueFrom !== '') {
            $rows = $rows->filter(
                fn (array $row): bool => $row['due_date'] !== null && $row['due_date'] >= $dueFrom
            );
        }

        if ($dueTo !== null && $dueTo !== '') {
            $rows = $rows->filter(
                fn (array $row): bool => $row['due_date'] !== null && $row['due_date'] <= $dueTo
            );
        }

        $rows = $rows
            ->sort(function (array $a, array $b): int {
                $dueA = $a['due_date'] ?? '9999-12-31';
                $dueB = $b['due_date'] ?? '9999-12-31';

                if ($dueA !== $dueB) {
                    return $dueA <=> $dueB;
                }

                $lessonA = $a['lesson_date'] ?? '9999-12-31';
                $lessonB = $b['lesson_date'] ?? '9999-12-31';

                if ($lessonA !== $lessonB) {
                    return $lessonA <=> $lessonB;
                }

                return $a['order_id'] <=> $b['order_id'];
            })
            ->values();

        $bookingFeeDuePence = (int) $rows->sum('booking_fee_pence');
        $digitalFeeDuePence = (int) $rows->sum('digital_fee_pence');
        $testPassGuaranteeDuePence = (int) $rows->sum('test_pass_guarantee_pence');
        $feesAndGuaranteeDuePence = $bookingFeeDuePence + $digitalFeeDuePence + $testPassGuaranteeDuePence;
        $lessonPaymentsDuePence = (int) $rows->sum('lesson_pence');

        return [
            'rows' => $rows,
            'totals' => [
                'items_count' => $rows->count(),
                'items_with_fees_or_guarantee_count' => $rows->filter(
                    fn (array $row): bool => $row['fees_and_guarantee_pence'] > 0
                )->count(),
                'guarantees_due_count' => $rows->filter(
                    fn (array $row): bool => $row['test_pass_guarantee_pence'] > 0
                )->count(),
                'booking_fee_due_pence' => $bookingFeeDuePence,
                'digital_fee_due_pence' => $digitalFeeDuePence,
                'test_pass_guarantee_due_pence' => $testPassGuaranteeDuePence,
                'fees_and_guarantee_due_pence' => $feesAndGuaranteeDuePence,
                'lesson_payments_due_pence' => $lessonPaymentsDuePence,
                'combined_total_due_pence' => $feesAndGuaranteeDuePence + $lessonPaymentsDuePence,
            ],
            'generated_at' => $now->toIso8601String(),
        ];
    }

    /**
     * Due weekly lesson payments, decomposed into booking fee, digital fee,
     * Pass Your Test Guarantee, and lesson payment via `LessonPayment::weeklyBreakdown()`.
     *
     * @return Collection<int, array<string, mixed>>
     */
    protected function dueWeeklyPaymentRows(CarbonImmutable $now, ?string $bookingStatus): Collection
    {
        $payments = LessonPayment::query()
            ->where('status', PaymentStatus::DUE->value)
            ->whereNull('alternative_payment_confirmed_at')
            ->whereNull('invoice_cancelled_at')
            ->where(function (Builder $query): void {
                $query->whereNull('payment_method')
                    ->orWhere('payment_method', LessonPaymentMethod::CARD->value);
            })
            ->whereHas('lesson', function (Builder $query) use ($now, $bookingStatus): void {
                $query->where('status', '!=', LessonStatus::CANCELLED->value)
                    ->whereHas('order', function (Builder $orderQuery) use ($now, $bookingStatus): void {
                        $orderQuery->where('payment_mode', PaymentMode::WEEKLY->value);

                        if ($bookingStatus === 'active') {
                            $orderQuery->whereIn('status', [
                                OrderStatus::ACTIVE->value,
                                OrderStatus::COMPLETED->value,
                            ]);
                        } elseif ($bookingStatus === 'pending') {
                            $orderQuery->where('status', OrderStatus::PENDING->value)
                                ->where(function (Builder $holdQuery) use ($now): void {
                                    $holdQuery->whereNull('payment_hold_expires_at')
                                        ->orWhere('payment_hold_expires_at', '>', $now);
                                });
                        } else {
                            $orderQuery->where(function (Builder $statusQuery) use ($now): void {
                                $statusQuery->whereIn('status', [
                                    OrderStatus::ACTIVE->value,
                                    OrderStatus::COMPLETED->value,
                                ])->orWhere(function (Builder $pendingQuery) use ($now): void {
                                    $pendingQuery->where('status', OrderStatus::PENDING->value)
                                        ->where(function (Builder $holdQuery) use ($now): void {
                                            $holdQuery->whereNull('payment_hold_expires_at')
                                                ->orWhere('payment_hold_expires_at', '>', $now);
                                        });
                                });
                            });
                        }
                    });
            })
            ->with([
                'lesson.order.student',
                'lesson.order.instructor.user',
                'lesson.instructor.user',
            ])
            ->get();

        $firstPaymentIdByPendingOrder = $payments
            ->filter(fn (LessonPayment $payment): bool => $payment->lesson->order->isPending())
            ->groupBy(fn (LessonPayment $payment): int => $payment->lesson->order->id)
            ->map(function (Collection $orderPayments): int {
                /** @var LessonPayment $first */
                $first = $orderPayments->sort(function (LessonPayment $a, LessonPayment $b): int {
                    $dateA = $a->lesson->date?->format('Y-m-d') ?? '9999-12-31';
                    $dateB = $b->lesson->date?->format('Y-m-d') ?? '9999-12-31';

                    if ($dateA !== $dateB) {
                        return $dateA <=> $dateB;
                    }

                    $timeA = (string) ($a->lesson->start_time ?? '');
                    $timeB = (string) ($b->lesson->start_time ?? '');

                    if ($timeA !== $timeB) {
                        return $timeA <=> $timeB;
                    }

                    return $a->id <=> $b->id;
                })->first();

                return $first->id;
            });

        return $payments->map(function (LessonPayment $payment) use ($firstPaymentIdByPendingOrder): array {
            $lesson = $payment->lesson;
            $order = $lesson->order;
            $student = $order->student;
            $contact = $student?->getBookerDetails() ?? [];

            $breakdown = LessonPayment::weeklyBreakdown(
                $order,
                (int) $payment->amount_pence,
                (int) $payment->test_pass_guarantee_pence,
            );

            $bookingFeePence = (int) ($breakdown['booking_fee'] ?? 0);
            $digitalFeePence = (int) ($breakdown['digital_fee'] ?? 0);
            $guaranteePence = (int) ($breakdown['test_pass_guarantee'] ?? 0);
            $feesAndGuaranteePence = $bookingFeePence + $digitalFeePence + $guaranteePence;
            $lessonPence = (int) ($breakdown['lesson'] ?? 0);
            $isPending = $order->isPending();
            $isFirstPendingPayment = $isPending
                && $firstPaymentIdByPendingOrder->get($order->id) === $payment->id;
            $dueDate = $isFirstPendingPayment && $order->payment_hold_expires_at !== null
                ? $order->payment_hold_expires_at->timezone('Europe/London')->format('Y-m-d')
                : ($payment->due_date?->format('Y-m-d') ?? $lesson->date?->format('Y-m-d'));

            return [
                'row_key' => 'payment-'.$payment->id,
                'source_type' => 'weekly_payment',
                'order_id' => $order->id,
                'lesson_id' => $lesson->id,
                'lesson_payment_id' => $payment->id,
                'student_id' => $student?->id,
                'instructor_id' => $student?->instructor_id ?? $lesson->instructor_id ?? $order->instructor_id,
                'learner_name' => $this->studentName($student) ?? 'Unknown learner',
                'learner_email' => $contact['email'] ?? $student?->email,
                'instructor_name' => $lesson->instructor?->user?->name ?? $order->instructor?->user?->name,
                'package_name' => $order->package_name ?? 'Unknown package',
                'payment_mode' => PaymentMode::WEEKLY->value,
                'payment_mode_label' => 'Weekly',
                'booking_status' => $isPending ? 'pending' : 'active',
                'booking_status_label' => $isPending ? 'Awaiting first payment' : 'Active booking',
                'due_date' => $dueDate,
                'lesson_date' => $lesson->date?->format('Y-m-d'),
                'booking_fee_pence' => $bookingFeePence,
                'digital_fee_pence' => $digitalFeePence,
                'test_pass_guarantee_pence' => $guaranteePence,
                'fees_and_guarantee_pence' => $feesAndGuaranteePence,
                'lesson_pence' => $lessonPence,
                'total_pence' => $feesAndGuaranteePence + $lessonPence,
            ];
        });
    }

    /**
     * Pending pay-in-full orders still within their payment hold window.
     * Upfront orders do not have `LessonPayment` rows until payment lands, so
     * their due fees, guarantee, and lesson amounts come from the order snapshot.
     *
     * @return Collection<int, array<string, mixed>>
     */
    protected function pendingUpfrontOrderRows(CarbonImmutable $now): Collection
    {
        $orders = Order::query()
            ->where('payment_mode', PaymentMode::UPFRONT->value)
            ->where('status', OrderStatus::PENDING->value)
            ->where(function (Builder $query) use ($now): void {
                $query->whereNull('payment_hold_expires_at')
                    ->orWhere('payment_hold_expires_at', '>', $now);
            })
            ->whereDoesntHave('lessons.lessonPayment', function (Builder $query): void {
                $query->whereIn('status', [
                    PaymentStatus::PAID->value,
                    PaymentStatus::REFUNDED->value,
                ]);
            })
            ->with([
                'student',
                'instructor.user',
                'lessons' => fn ($query) => $query
                    ->where('status', '!=', LessonStatus::CANCELLED->value)
                    ->whereNotNull('date')
                    ->orderBy('date')
                    ->orderBy('start_time'),
            ])
            ->get();

        return $orders->map(function (Order $order): array {
            $student = $order->student;
            $contact = $student?->getBookerDetails() ?? [];
            /** @var ?Lesson $firstLesson */
            $firstLesson = $order->lessons->first();

            $bookingFeePence = (int) ($order->booking_fee_pence ?? 0);
            $digitalFeePence = (int) ($order->digital_fee_pence ?? 0);
            $guaranteePence = (int) ($order->test_pass_guarantee_pence ?? 0);
            $feesAndGuaranteePence = $bookingFeePence + $digitalFeePence + $guaranteePence;
            $lessonPence = $order->package_total_price_pence !== null
                ? (int) $order->package_total_price_pence
                : max(0, (int) ($order->total_price_pence ?? 0) - $feesAndGuaranteePence);

            $lessonDate = $firstLesson?->date?->format('Y-m-d');
            $dueDate = $order->payment_hold_expires_at
                ? $order->payment_hold_expires_at->timezone('Europe/London')->format('Y-m-d')
                : $lessonDate;

            return [
                'row_key' => 'order-'.$order->id,
                'source_type' => 'pending_upfront_order',
                'order_id' => $order->id,
                'lesson_id' => $firstLesson?->id,
                'lesson_payment_id' => null,
                'student_id' => $student?->id,
                'instructor_id' => $student?->instructor_id ?? $order->instructor_id,
                'learner_name' => $this->studentName($student) ?? 'Unknown learner',
                'learner_email' => $contact['email'] ?? $student?->email,
                'instructor_name' => $order->instructor?->user?->name,
                'package_name' => $order->package_name ?? 'Unknown package',
                'payment_mode' => PaymentMode::UPFRONT->value,
                'payment_mode_label' => 'Pay in full',
                'booking_status' => 'pending',
                'booking_status_label' => 'Awaiting first payment',
                'due_date' => $dueDate,
                'lesson_date' => $lessonDate,
                'booking_fee_pence' => $bookingFeePence,
                'digital_fee_pence' => $digitalFeePence,
                'test_pass_guarantee_pence' => $guaranteePence,
                'fees_and_guarantee_pence' => $feesAndGuaranteePence,
                'lesson_pence' => $lessonPence,
                'total_pence' => $feesAndGuaranteePence + $lessonPence,
            ];
        });
    }

    protected function studentName(?Student $student): ?string
    {
        $name = trim(($student?->first_name ?? '').' '.($student?->surname ?? ''));

        return $name !== '' ? $name : null;
    }
}
