<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\LessonPaymentMethod;
use App\Enums\PaymentMode;
use App\Enums\PaymentStatus;
use App\Models\Enquiry;
use App\Models\LessonPayment;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GetDashboardDateRangeMetricsAction
{
    /**
     * Build read-only volume and revenue metrics for the selected date range,
     * split into Total, New (pupil's first paid checkout) and Rebooked (any
     * subsequent paid checkout).
     *
     * Refunds are intentionally ignored per business rules: originally paid
     * amounts are counted even if a payment or booking was later refunded.
     *
     * @return array{
     *     volume: array{
     *         totalLeads: array{total: int, new: null, rebooked: null},
     *         totalBookings: array{total: int, new: int, rebooked: int},
     *         blockBookings: array{
     *             total: array{count: int, percentage: float},
     *             new: array{count: int, percentage: float},
     *             rebooked: array{count: int, percentage: float}
     *         },
     *         singleLessons: array{
     *             total: array{count: int, percentage: float},
     *             new: array{count: int, percentage: float},
     *             rebooked: array{count: int, percentage: float}
     *         },
     *         passGuaranteeUptake: array{
     *             total: array{count: int, percentage: float},
     *             new: array{count: int, percentage: float},
     *             rebooked: array{count: int, percentage: float}
     *         }
     *     },
     *     revenue: array{
     *         blockBookingRevenue: array{total: int, new: int, rebooked: int},
     *         singleLessonRevenue: array{total: int, new: int, rebooked: int},
     *         passGuaranteeRevenue: array{total: int, new: int, rebooked: int},
     *         bookingFeeRevenue: array{total: int, new: int, rebooked: int},
     *         digitalFeeRevenue: array{total: int, new: int, rebooked: int},
     *         totalRevenue: array{total: int, new: int, rebooked: int}
     *     }
     * }
     */
    public function __invoke(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $totalLeads = Enquiry::query()
            ->whereBetween('created_at', [$start, $end])
            ->count();

        $paidPaymentsInRange = $this->paidCardLessonPaymentsInRange($start, $end);
        $legacyUpfrontOrdersInRange = $this->legacyUpfrontOrdersInRange($start, $end);

        $checkoutOrdersInRange = $this->completedCheckoutOrdersInRange(
            $start,
            $paidPaymentsInRange,
            $legacyUpfrontOrdersInRange,
        );

        $studentIds = $paidPaymentsInRange->pluck('student_id')
            ->merge($legacyUpfrontOrdersInRange->pluck('student_id'))
            ->merge($checkoutOrdersInRange->pluck('student_id'))
            ->filter(fn ($id): bool => $id !== null)
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values();

        $firstPaidOrderByStudent = $this->firstPaidOrderIdByStudent($studentIds);

        return [
            'volume' => $this->buildVolumeMetrics($totalLeads, $checkoutOrdersInRange, $firstPaidOrderByStudent),
            'revenue' => $this->buildRevenueMetrics($paidPaymentsInRange, $legacyUpfrontOrdersInRange, $checkoutOrdersInRange, $firstPaidOrderByStudent),
        ];
    }

    /**
     * Card lesson payments paid inside the date range (including payments that
     * were later refunded, since refunds are ignored). Excludes cash, imported,
     * and alternative-payment rows.
     *
     * @return Collection<int, object>
     */
    private function paidCardLessonPaymentsInRange(CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        return DB::table('lesson_payments as lp')
            ->join('lessons as l', 'l.id', '=', 'lp.lesson_id')
            ->join('orders as o', 'o.id', '=', 'l.order_id')
            ->leftJoin('packages as p', 'p.id', '=', 'o.package_id')
            ->whereIn('lp.status', [PaymentStatus::PAID->value, PaymentStatus::REFUNDED->value])
            ->where(function ($query): void {
                $query->whereNull('lp.payment_method')
                    ->orWhere('lp.payment_method', LessonPaymentMethod::CARD->value);
            })
            ->whereBetween('lp.paid_at', [$start, $end])
            ->whereIn('o.payment_mode', [PaymentMode::UPFRONT->value, PaymentMode::WEEKLY->value])
            ->select([
                'lp.amount_pence',
                'lp.test_pass_guarantee_pence',
                'lp.stripe_invoice_id',
                'o.id as order_id',
                'o.student_id',
                'o.payment_mode',
                'o.package_total_price_pence',
                'o.booking_fee_pence',
                'o.digital_fee_pence',
                'o.total_price_pence',
                'o.test_pass_guarantee_pence as order_test_pass_guarantee_pence',
                'o.includes_test_pass_guarantee',
                DB::raw('COALESCE(o.package_lessons_count, p.lessons_count, 0) as lessons_count'),
            ])
            ->get();
    }

    /**
     * Legacy upfront Stripe orders that have a payment intent recorded on the
     * order but no paid/refunded card lesson_payments rows.
     *
     * @return Collection<int, object>
     */
    private function legacyUpfrontOrdersInRange(CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        return DB::table('orders as o')
            ->leftJoin('packages as p', 'p.id', '=', 'o.package_id')
            ->where('o.payment_mode', PaymentMode::UPFRONT->value)
            ->whereNotNull('o.stripe_payment_intent_id')
            ->whereBetween('o.updated_at', [$start, $end])
            ->whereNotExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('lessons as l')
                    ->join('lesson_payments as lp', 'lp.lesson_id', '=', 'l.id')
                    ->whereColumn('l.order_id', 'o.id')
                    ->whereIn('lp.status', [PaymentStatus::PAID->value, PaymentStatus::REFUNDED->value])
                    ->where(function ($methodQuery): void {
                        $methodQuery->whereNull('lp.payment_method')
                            ->orWhere('lp.payment_method', LessonPaymentMethod::CARD->value);
                    });
            })
            ->select([
                'o.id as order_id',
                'o.student_id',
                'o.package_total_price_pence',
                'o.booking_fee_pence',
                'o.digital_fee_pence',
                'o.total_price_pence',
                'o.test_pass_guarantee_pence',
                'o.includes_test_pass_guarantee',
                DB::raw('COALESCE(o.package_lessons_count, p.lessons_count, 0) as lessons_count'),
            ])
            ->get();
    }

    /**
     * Completed paid checkouts whose initial payment landed in the date range.
     *
     * An order with card lesson_payments had its checkout paid in [$start, $end]
     * iff it has at least one paid/refunded card payment in [$start, $end] and
     * no paid/refunded card payment strictly before $start. Legacy upfront
     * orders without lesson_payments use orders.updated_at to match
     * GetStudentPaymentsAction::backfillUpfrontPayments().
     *
     * @param  Collection<int, object>  $paidPaymentsInRange
     * @param  Collection<int, object>  $legacyUpfrontOrdersInRange
     * @return Collection<int, object>
     */
    private function completedCheckoutOrdersInRange(
        CarbonImmutable $start,
        Collection $paidPaymentsInRange,
        Collection $legacyUpfrontOrdersInRange,
    ): Collection {
        $ordersById = [];
        $weeklyOrdersWithDirectCheckout = [];
        $weeklyOrderIds = [];

        foreach ($paidPaymentsInRange as $row) {
            $orderId = (int) $row->order_id;
            if (! isset($ordersById[$orderId])) {
                $ordersById[$orderId] = (object) [
                    'order_id' => $orderId,
                    'student_id' => $row->student_id !== null ? (int) $row->student_id : null,
                    'lessons_count' => (int) $row->lessons_count,
                    'includes_test_pass_guarantee' => (bool) $row->includes_test_pass_guarantee,
                ];
            }

            if ($row->payment_mode === PaymentMode::WEEKLY->value) {
                $weeklyOrderIds[$orderId] = true;

                if ($row->stripe_invoice_id === null) {
                    $weeklyOrdersWithDirectCheckout[$orderId] = true;
                }
            }
        }

        if ($ordersById !== []) {
            $orderIdsPaidBeforeStart = [];

            foreach (array_chunk(array_keys($ordersById), 500) as $chunk) {
                $earlierOrderIds = DB::table('lesson_payments as lp')
                    ->join('lessons as l', 'l.id', '=', 'lp.lesson_id')
                    ->whereIn('l.order_id', $chunk)
                    ->whereIn('lp.status', [PaymentStatus::PAID->value, PaymentStatus::REFUNDED->value])
                    ->where(function ($query): void {
                        $query->whereNull('lp.payment_method')
                            ->orWhere('lp.payment_method', LessonPaymentMethod::CARD->value);
                    })
                    ->where('lp.paid_at', '<', $start)
                    ->distinct()
                    ->pluck('l.order_id');

                foreach ($earlierOrderIds as $earlierOrderId) {
                    $orderIdsPaidBeforeStart[(int) $earlierOrderId] = true;
                }
            }

            foreach (array_keys($orderIdsPaidBeforeStart) as $earlierOrderId) {
                unset($ordersById[$earlierOrderId]);
            }

            // Exclude weekly bookings whose first payment was confirmed/paid via an
            // alternative method — a later card instalment invoice is not a checkout.
            $weeklyInvoiceOnlyOrderIds = array_values(array_filter(
                array_keys($weeklyOrderIds),
                fn (int $orderId): bool => isset($ordersById[$orderId]) && ! isset($weeklyOrdersWithDirectCheckout[$orderId]),
            ));

            if ($weeklyInvoiceOnlyOrderIds !== []) {
                foreach (array_chunk($weeklyInvoiceOnlyOrderIds, 500) as $chunk) {
                    $alternativeStartedOrderIds = DB::table('lesson_payments as lp')
                        ->join('lessons as l', 'l.id', '=', 'lp.lesson_id')
                        ->whereIn('l.order_id', $chunk)
                        ->where(function ($query): void {
                            $query->whereNotNull('lp.alternative_payment_confirmed_at')
                                ->orWhere('lp.payment_method', LessonPaymentMethod::ALTERNATIVE->value);
                        })
                        ->distinct()
                        ->pluck('l.order_id');

                    foreach ($alternativeStartedOrderIds as $alternativeOrderId) {
                        unset($ordersById[(int) $alternativeOrderId]);
                    }
                }
            }
        }

        foreach ($legacyUpfrontOrdersInRange as $row) {
            $orderId = (int) $row->order_id;
            if (! isset($ordersById[$orderId])) {
                $ordersById[$orderId] = (object) [
                    'order_id' => $orderId,
                    'student_id' => $row->student_id !== null ? (int) $row->student_id : null,
                    'lessons_count' => (int) $row->lessons_count,
                    'includes_test_pass_guarantee' => (bool) $row->includes_test_pass_guarantee,
                ];
            }
        }

        return collect(array_values($ordersById));
    }

    /**
     * Resolve each student's earliest completed paid checkout across all time
     * (ordered by checkout_paid_at ASC, order_id ASC).
     *
     * @param  Collection<int, int>  $studentIds
     * @return array<int, int>
     */
    private function firstPaidOrderIdByStudent(Collection $studentIds): array
    {
        if ($studentIds->isEmpty()) {
            return [];
        }

        $earliestByStudent = [];

        foreach ($studentIds->chunk(500) as $chunk) {
            $rows = DB::table('orders as o')
                ->whereIn('o.student_id', $chunk->all())
                ->where(function ($query): void {
                    $query->where(function ($upfront): void {
                        $upfront->where('o.payment_mode', PaymentMode::UPFRONT->value)
                            ->where(function ($paid): void {
                                $paid->whereNotNull('o.stripe_payment_intent_id')
                                    ->orWhereExists(function ($sub): void {
                                        $sub->select(DB::raw(1))
                                            ->from('lessons as l')
                                            ->join('lesson_payments as lp', 'lp.lesson_id', '=', 'l.id')
                                            ->whereColumn('l.order_id', 'o.id')
                                            ->whereIn('lp.status', [PaymentStatus::PAID->value, PaymentStatus::REFUNDED->value])
                                            ->where(function ($methodQuery): void {
                                                $methodQuery->whereNull('lp.payment_method')
                                                    ->orWhere('lp.payment_method', LessonPaymentMethod::CARD->value);
                                            });
                                    });
                            });
                    })->orWhere(function ($weekly): void {
                        $weekly->where('o.payment_mode', PaymentMode::WEEKLY->value)
                            ->whereExists(function ($sub): void {
                                $sub->select(DB::raw(1))
                                    ->from('lessons as l')
                                    ->join('lesson_payments as lp', 'lp.lesson_id', '=', 'l.id')
                                    ->whereColumn('l.order_id', 'o.id')
                                    ->whereIn('lp.status', [PaymentStatus::PAID->value, PaymentStatus::REFUNDED->value])
                                    ->where(function ($methodQuery): void {
                                        $methodQuery->whereNull('lp.payment_method')
                                            ->orWhere('lp.payment_method', LessonPaymentMethod::CARD->value);
                                    });
                            })
                            ->where(function ($checkout): void {
                                $checkout->whereExists(function ($directCheckout): void {
                                    $directCheckout->select(DB::raw(1))
                                        ->from('lessons as l')
                                        ->join('lesson_payments as lp', 'lp.lesson_id', '=', 'l.id')
                                        ->whereColumn('l.order_id', 'o.id')
                                        ->whereIn('lp.status', [PaymentStatus::PAID->value, PaymentStatus::REFUNDED->value])
                                        ->whereNull('lp.stripe_invoice_id')
                                        ->where(function ($methodQuery): void {
                                            $methodQuery->whereNull('lp.payment_method')
                                                ->orWhere('lp.payment_method', LessonPaymentMethod::CARD->value);
                                        });
                                })->orWhereNotExists(function ($alternative): void {
                                    $alternative->select(DB::raw(1))
                                        ->from('lessons as l')
                                        ->join('lesson_payments as lp', 'lp.lesson_id', '=', 'l.id')
                                        ->whereColumn('l.order_id', 'o.id')
                                        ->where(function ($altQuery): void {
                                            $altQuery->whereNotNull('lp.alternative_payment_confirmed_at')
                                                ->orWhere('lp.payment_method', LessonPaymentMethod::ALTERNATIVE->value);
                                        });
                                });
                            });
                    });
                })
                ->select([
                    'o.id as order_id',
                    'o.student_id',
                    DB::raw(
                        "COALESCE(
                            (SELECT MIN(lp2.paid_at)
                             FROM lessons l2
                             INNER JOIN lesson_payments lp2 ON lp2.lesson_id = l2.id
                             WHERE l2.order_id = o.id
                               AND lp2.status IN ('paid', 'refunded')
                               AND (lp2.payment_method IS NULL OR lp2.payment_method = 'card')
                               AND lp2.paid_at IS NOT NULL),
                            o.updated_at
                        ) as checkout_paid_at"
                    ),
                ])
                ->get();

            foreach ($rows as $row) {
                $studentId = (int) $row->student_id;
                $orderId = (int) $row->order_id;
                $paidAt = (string) ($row->checkout_paid_at ?? '');

                if (
                    ! isset($earliestByStudent[$studentId])
                    || $paidAt < $earliestByStudent[$studentId]['paid_at']
                    || ($paidAt === $earliestByStudent[$studentId]['paid_at'] && $orderId < $earliestByStudent[$studentId]['order_id'])
                ) {
                    $earliestByStudent[$studentId] = [
                        'order_id' => $orderId,
                        'paid_at' => $paidAt,
                    ];
                }
            }
        }

        $result = [];

        foreach ($earliestByStudent as $studentId => $entry) {
            $result[$studentId] = $entry['order_id'];
        }

        return $result;
    }

    /**
     * @param  Collection<int, object>  $checkoutOrdersInRange
     * @param  array<int, int>  $firstPaidOrderByStudent
     * @return array{
     *     totalLeads: array{total: int, new: null, rebooked: null},
     *     totalBookings: array{total: int, new: int, rebooked: int},
     *     blockBookings: array{
     *         total: array{count: int, percentage: float},
     *         new: array{count: int, percentage: float},
     *         rebooked: array{count: int, percentage: float}
     *     },
     *     singleLessons: array{
     *         total: array{count: int, percentage: float},
     *         new: array{count: int, percentage: float},
     *         rebooked: array{count: int, percentage: float}
     *     },
     *     passGuaranteeUptake: array{
     *         total: array{count: int, percentage: float},
     *         new: array{count: int, percentage: float},
     *         rebooked: array{count: int, percentage: float}
     *     }
     * }
     */
    private function buildVolumeMetrics(
        int $totalLeads,
        Collection $checkoutOrdersInRange,
        array $firstPaidOrderByStudent,
    ): array {
        $bookings = ['total' => 0, 'new' => 0, 'rebooked' => 0];
        $block = ['total' => 0, 'new' => 0, 'rebooked' => 0];
        $single = ['total' => 0, 'new' => 0, 'rebooked' => 0];
        $guarantee = ['total' => 0, 'new' => 0, 'rebooked' => 0];

        foreach ($checkoutOrdersInRange as $order) {
            $segment = $this->segmentForOrder((int) $order->order_id, $order->student_id, $firstPaidOrderByStudent);

            $bookings['total']++;
            $bookings[$segment]++;

            if ((int) $order->lessons_count > 1) {
                $block['total']++;
                $block[$segment]++;
            } elseif ((int) $order->lessons_count === 1) {
                $single['total']++;
                $single[$segment]++;
            }

            if ((bool) $order->includes_test_pass_guarantee) {
                $guarantee['total']++;
                $guarantee[$segment]++;
            }
        }

        return [
            'totalLeads' => [
                'total' => $totalLeads,
                'new' => null,
                'rebooked' => null,
            ],
            'totalBookings' => $bookings,
            'blockBookings' => $this->withPercentages($block, $bookings),
            'singleLessons' => $this->withPercentages($single, $bookings),
            'passGuaranteeUptake' => $this->withPercentages($guarantee, $bookings),
        ];
    }

    /**
     * @param  Collection<int, object>  $paidPaymentsInRange
     * @param  Collection<int, object>  $legacyUpfrontOrdersInRange
     * @param  Collection<int, object>  $checkoutOrdersInRange
     * @param  array<int, int>  $firstPaidOrderByStudent
     * @return array{
     *     blockBookingRevenue: array{total: int, new: int, rebooked: int},
     *     singleLessonRevenue: array{total: int, new: int, rebooked: int},
     *     passGuaranteeRevenue: array{total: int, new: int, rebooked: int},
     *     bookingFeeRevenue: array{total: int, new: int, rebooked: int},
     *     digitalFeeRevenue: array{total: int, new: int, rebooked: int},
     *     totalRevenue: array{total: int, new: int, rebooked: int}
     * }
     */
    private function buildRevenueMetrics(
        Collection $paidPaymentsInRange,
        Collection $legacyUpfrontOrdersInRange,
        Collection $checkoutOrdersInRange,
        array $firstPaidOrderByStudent,
    ): array {
        $blockRevenue = ['total' => 0, 'new' => 0, 'rebooked' => 0];
        $singleRevenue = ['total' => 0, 'new' => 0, 'rebooked' => 0];
        $guaranteeRevenue = ['total' => 0, 'new' => 0, 'rebooked' => 0];
        $bookingFeeRevenue = ['total' => 0, 'new' => 0, 'rebooked' => 0];
        $digitalFeeRevenue = ['total' => 0, 'new' => 0, 'rebooked' => 0];
        $totalRevenue = ['total' => 0, 'new' => 0, 'rebooked' => 0];

        $checkoutOrderIds = [];

        foreach ($checkoutOrdersInRange as $order) {
            $checkoutOrderIds[(int) $order->order_id] = true;
        }

        /** @var array<int, Order> $orderSnapshots */
        $orderSnapshots = [];

        /** @var array<int, true> $countedUpfrontOrders */
        $countedUpfrontOrders = [];

        foreach ($paidPaymentsInRange as $row) {
            $orderId = (int) $row->order_id;
            $segment = $this->segmentForOrder(
                $orderId,
                $row->student_id !== null ? (int) $row->student_id : null,
                $firstPaidOrderByStudent,
            );
            $lessonsCount = (int) $row->lessons_count;

            // Upfront orders are charged once at checkout, so read the exact
            // order snapshot totals once per order to avoid per-lesson rounding drift.
            if (
                $row->payment_mode === PaymentMode::UPFRONT->value
                && ($row->total_price_pence !== null || $row->package_total_price_pence !== null)
            ) {
                if (isset($countedUpfrontOrders[$orderId]) || ! isset($checkoutOrderIds[$orderId])) {
                    continue;
                }

                $countedUpfrontOrders[$orderId] = true;

                $bookingFeePence = (int) ($row->booking_fee_pence ?? 0);
                $digitalFeePence = (int) ($row->digital_fee_pence ?? 0);
                $guaranteePence = (int) ($row->order_test_pass_guarantee_pence ?? 0);
                $lessonPence = $row->package_total_price_pence !== null
                    ? (int) $row->package_total_price_pence
                    : max(0, (int) ($row->total_price_pence ?? 0) - $bookingFeePence - $digitalFeePence - $guaranteePence);

                $this->accumulateRevenue(
                    $segment,
                    $lessonsCount,
                    $lessonPence,
                    $bookingFeePence,
                    $digitalFeePence,
                    $guaranteePence,
                    $blockRevenue,
                    $singleRevenue,
                    $guaranteeRevenue,
                    $bookingFeeRevenue,
                    $digitalFeeRevenue,
                    $totalRevenue,
                );

                continue;
            }

            if (! isset($orderSnapshots[$orderId])) {
                $snapshot = new Order;
                $snapshot->forceFill([
                    'package_total_price_pence' => $row->package_total_price_pence,
                    'booking_fee_pence' => $row->booking_fee_pence,
                    'digital_fee_pence' => $row->digital_fee_pence,
                    'total_price_pence' => $row->total_price_pence,
                    'test_pass_guarantee_pence' => $row->order_test_pass_guarantee_pence,
                ]);
                $orderSnapshots[$orderId] = $snapshot;
            }

            $breakdown = LessonPayment::weeklyBreakdown(
                $orderSnapshots[$orderId],
                (int) $row->amount_pence,
                (int) ($row->test_pass_guarantee_pence ?? 0),
            );

            $lessonPence = (int) ($breakdown['lesson'] ?? 0);
            $bookingFeePence = (int) ($breakdown['booking_fee'] ?? 0);
            $digitalFeePence = (int) ($breakdown['digital_fee'] ?? 0);
            $guaranteePence = (int) ($breakdown['test_pass_guarantee'] ?? 0);

            $this->accumulateRevenue(
                $segment,
                $lessonsCount,
                $lessonPence,
                $bookingFeePence,
                $digitalFeePence,
                $guaranteePence,
                $blockRevenue,
                $singleRevenue,
                $guaranteeRevenue,
                $bookingFeeRevenue,
                $digitalFeeRevenue,
                $totalRevenue,
            );
        }

        foreach ($legacyUpfrontOrdersInRange as $row) {
            $orderId = (int) $row->order_id;
            $segment = $this->segmentForOrder(
                $orderId,
                $row->student_id !== null ? (int) $row->student_id : null,
                $firstPaidOrderByStudent,
            );

            $bookingFeePence = (int) ($row->booking_fee_pence ?? 0);
            $digitalFeePence = (int) ($row->digital_fee_pence ?? 0);
            $guaranteePence = (int) ($row->test_pass_guarantee_pence ?? 0);
            $lessonPence = $row->package_total_price_pence !== null
                ? (int) $row->package_total_price_pence
                : max(0, (int) ($row->total_price_pence ?? 0) - $bookingFeePence - $digitalFeePence - $guaranteePence);

            $this->accumulateRevenue(
                $segment,
                (int) $row->lessons_count,
                $lessonPence,
                $bookingFeePence,
                $digitalFeePence,
                $guaranteePence,
                $blockRevenue,
                $singleRevenue,
                $guaranteeRevenue,
                $bookingFeeRevenue,
                $digitalFeeRevenue,
                $totalRevenue,
            );
        }

        return [
            'blockBookingRevenue' => $blockRevenue,
            'singleLessonRevenue' => $singleRevenue,
            'passGuaranteeRevenue' => $guaranteeRevenue,
            'bookingFeeRevenue' => $bookingFeeRevenue,
            'digitalFeeRevenue' => $digitalFeeRevenue,
            'totalRevenue' => $totalRevenue,
        ];
    }

    /**
     * @param  array{total: int, new: int, rebooked: int}  $blockRevenue
     * @param  array{total: int, new: int, rebooked: int}  $singleRevenue
     * @param  array{total: int, new: int, rebooked: int}  $guaranteeRevenue
     * @param  array{total: int, new: int, rebooked: int}  $bookingFeeRevenue
     * @param  array{total: int, new: int, rebooked: int}  $digitalFeeRevenue
     * @param  array{total: int, new: int, rebooked: int}  $totalRevenue
     */
    private function accumulateRevenue(
        string $segment,
        int $lessonsCount,
        int $lessonPence,
        int $bookingFeePence,
        int $digitalFeePence,
        int $guaranteePence,
        array &$blockRevenue,
        array &$singleRevenue,
        array &$guaranteeRevenue,
        array &$bookingFeeRevenue,
        array &$digitalFeeRevenue,
        array &$totalRevenue,
    ): void {
        if ($lessonsCount > 1) {
            $blockRevenue['total'] += $lessonPence;
            $blockRevenue[$segment] += $lessonPence;
        } elseif ($lessonsCount === 1) {
            $singleRevenue['total'] += $lessonPence;
            $singleRevenue[$segment] += $lessonPence;
        }

        $guaranteeRevenue['total'] += $guaranteePence;
        $guaranteeRevenue[$segment] += $guaranteePence;

        $bookingFeeRevenue['total'] += $bookingFeePence;
        $bookingFeeRevenue[$segment] += $bookingFeePence;

        $digitalFeeRevenue['total'] += $digitalFeePence;
        $digitalFeeRevenue[$segment] += $digitalFeePence;

        $rowTotal = ($lessonsCount >= 1 ? $lessonPence : 0) + $guaranteePence + $bookingFeePence + $digitalFeePence;
        $totalRevenue['total'] += $rowTotal;
        $totalRevenue[$segment] += $rowTotal;
    }

    /**
     * @param  array<int, int>  $firstPaidOrderByStudent
     */
    private function segmentForOrder(int $orderId, ?int $studentId, array $firstPaidOrderByStudent): string
    {
        if ($studentId === null || ! isset($firstPaidOrderByStudent[$studentId])) {
            return 'new';
        }

        return $firstPaidOrderByStudent[$studentId] === $orderId ? 'new' : 'rebooked';
    }

    /**
     * @param  array{total: int, new: int, rebooked: int}  $counts
     * @param  array{total: int, new: int, rebooked: int}  $denominators
     * @return array{
     *     total: array{count: int, percentage: float},
     *     new: array{count: int, percentage: float},
     *     rebooked: array{count: int, percentage: float}
     * }
     */
    private function withPercentages(array $counts, array $denominators): array
    {
        return [
            'total' => [
                'count' => $counts['total'],
                'percentage' => $this->percentage($counts['total'], $denominators['total']),
            ],
            'new' => [
                'count' => $counts['new'],
                'percentage' => $this->percentage($counts['new'], $denominators['new']),
            ],
            'rebooked' => [
                'count' => $counts['rebooked'],
                'percentage' => $this->percentage($counts['rebooked'], $denominators['rebooked']),
            ],
        ];
    }

    private function percentage(int $numerator, int $denominator): float
    {
        if ($denominator <= 0) {
            return 0.0;
        }

        return round(($numerator / $denominator) * 100, 1);
    }
}
