<?php

declare(strict_types=1);

namespace App\Actions\Student\Payment;

use App\Enums\PaymentMode;
use App\Enums\PaymentStatus;
use App\Models\LessonPayment;
use App\Models\Order;
use App\Models\Student;
use App\Support\LearnerCredit;
use Illuminate\Support\Collection;

class GetStudentPaymentsAction
{
    public function __invoke(Student $student): Collection
    {
        $orderIds = $student->orders()->pluck('id');
        $creditSharesByOrder = [];

        // Backfill missing LessonPayment records for upfront orders that were paid but never had records created
        $this->backfillUpfrontPayments($orderIds);

        return LessonPayment::whereHas('lesson', function ($query) use ($orderIds) {
            $query->whereIn('order_id', $orderIds);
        })
            ->with([
                'lesson:id,order_id,date,start_time,end_time',
                'lesson.order:id,package_name,payment_mode,total_price_pence,credit_applied_pence',
                'lesson.payout:id,lesson_id,instructor_id,status,failure_code,failure_message,stripe_transfer_id,manual_payment_reference,paid_at',
            ])
            ->orderByDesc('created_at')
            ->get()
            ->map(function (LessonPayment $payment) use (&$creditSharesByOrder) {
                $lesson = $payment->lesson;
                $order = $lesson?->order;
                $payout = $lesson?->payout;
                $giftCreditPence = 0;

                if ($order?->usesCredit()) {
                    $creditSharesByOrder[$order->id] ??= LearnerCredit::lessonShares($order, $order->lessons()->with('lessonPayment')->get());
                    $giftCreditPence = $creditSharesByOrder[$order->id][$payment->lesson_id] ?? 0;
                }

                return [
                    'id' => $payment->id,
                    'lesson_id' => $payment->lesson_id,
                    'lesson_date' => $lesson?->date?->format('Y-m-d'),
                    'lesson_time' => $lesson?->start_time?->format('H:i'),
                    'package_name' => $order?->package_name ?? 'Unknown',
                    'payment_mode' => $order?->payment_mode?->value ?? 'weekly',
                    'amount_pence' => $payment->amount_pence,
                    'order_id' => $order?->id,
                    'gift_credit_pence' => $giftCreditPence,
                    'card_pence' => max(0, $payment->amount_pence - $giftCreditPence),
                    'status' => $payment->status->value,
                    'due_date' => $payment->due_date?->format('Y-m-d'),
                    'paid_at' => $payment->paid_at?->toIso8601String(),
                    'created_at' => $payment->created_at?->toIso8601String(),
                    'transferred' => $payout !== null && $payout->status->value === 'paid',
                    'transferred_at' => $payout?->paid_at?->toIso8601String(),
                    'payout_id' => $payout?->id,
                    'payout_instructor_id' => $payout?->instructor_id,
                    'payout_status' => $payout?->status?->value,
                    'payout_paid_manually' => $payout?->wasPaidManually() ?? false,
                    'payout_manual_payment_reference' => $payout?->manual_payment_reference,
                    'payout_failure_message' => $payout?->isFailed() ? $payout->failure_message : null,
                    'failure_code' => $payout?->failure_code,
                ];
            });
    }

    /**
     * Create missing LessonPayment records for upfront orders that were paid but never had records created.
     */
    protected function backfillUpfrontPayments(Collection $orderIds): void
    {
        $upfrontOrders = Order::whereIn('id', $orderIds)
            ->where('payment_mode', PaymentMode::UPFRONT)
            ->whereNotNull('stripe_payment_intent_id')
            ->get();

        foreach ($upfrontOrders as $order) {
            $lessons = $order->lessons()
                ->withExists('lessonPayment')
                ->orderBy('date')
                ->orderBy('start_time')
                ->get();

            foreach ($lessons->values() as $index => $lesson) {
                if ($lesson->lesson_payment_exists) {
                    continue;
                }

                LessonPayment::create([
                    'lesson_id' => $lesson->id,
                    'amount_pence' => LessonPayment::orderShareForLesson($order, $lesson, $index, $lessons->count()),
                    'test_pass_guarantee_pence' => LessonPayment::guaranteeShareForLesson($order, $index),
                    'status' => PaymentStatus::PAID,
                    'due_date' => $lesson->date,
                    'paid_at' => $order->updated_at,
                ]);
            }
        }
    }
}
