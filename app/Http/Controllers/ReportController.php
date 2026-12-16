<?php

namespace App\Http\Controllers;

use App\Actions\Report\GetInstructorPackagesReportAction;
use App\Enums\InstructorAvailabilityStatus;
use App\Models\Lesson;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        protected ReportService $reportService
    ) {}

    /**
     * Display the reports hub: a list of available reports.
     */
    public function index(): Response
    {
        return Inertia::render('Reports/Index', [
            'reports' => $this->availableReports(),
        ]);
    }

    /**
     * Display the instructor availability & booking analytics report.
     */
    public function availability(): Response
    {
        return Inertia::render('Reports/Availability', [
            'analytics' => $this->reportService->getAvailabilityAnalytics(),
        ]);
    }

    /**
     * Display learners with an unpaid lesson payment due within the next 48 hours.
     */
    public function invoiceDue(): Response
    {
        return Inertia::render('Reports/InvoiceDue', [
            'report' => $this->reportService->getInvoiceDueWithin48Hours(),
        ]);
    }

    /**
     * Display lessons cancelled when a booked diary slot was removed.
     */
    public function cancelledLessons(Request $request): Response
    {
        $filters = $this->cancelledLessonsFilters($request);

        return Inertia::render('Reports/CancelledLessons', [
            'report' => $this->reportService->getCancelledLessons(
                $filters['cancelled_from'],
                $filters['cancelled_to'],
                $filters['payment_status'],
            ),
            'filters' => $filters,
        ]);
    }

    /**
     * Display provisional lessons booked onto a time that was already taken.
     */
    public function clashes(): Response
    {
        return Inertia::render('Reports/Clashes', [
            'report' => $this->reportService->getClashingLessons(),
        ]);
    }

    /**
     * Display upcoming lessons booked outside a pre-made slot.
     */
    public function offSlotLessons(): Response
    {
        return Inertia::render('Reports/OffSlotLessons', [
            'report' => $this->reportService->getOffSlotLessons(),
        ]);
    }

    /**
     * Display lessons kept in their booking to rebook later.
     */
    public function bankedLessons(): Response
    {
        return Inertia::render('Reports/BankedLessons', [
            'report' => $this->reportService->getBankedLessons(),
        ]);
    }

    /**
     * Display paid bookings that used a discount code.
     */
    public function discountCodes(Request $request): Response
    {
        $code = $this->discountCodeFilter($request);

        return Inertia::render('Reports/DiscountCodes', [
            'report' => $this->reportService->getDiscountedOrders($code),
            'filters' => ['code' => $code],
        ]);
    }

    /**
     * Download the discount codes report as a CSV file.
     */
    public function exportDiscountCodes(Request $request): StreamedResponse
    {
        $code = $this->discountCodeFilter($request);
        $report = $this->reportService->getDiscountedOrders($code);

        return response()->streamDownload(function () use ($report): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Booked At', 'Booking', 'Learner', 'Email', 'Instructor', 'Package', 'Code', 'Discount', 'Total Charged', 'Payment', 'Status']);

            foreach ($report['rows'] as $row) {
                fputcsv($handle, [
                    $row['booked_at'] ? CarbonImmutable::parse($row['booked_at'])->timezone('Europe/London')->format('Y-m-d H:i') : '',
                    '#'.$row['order_id'],
                    $row['learner_name'],
                    $row['learner_email'],
                    $row['instructor_name'],
                    $row['package'],
                    $row['discount_code'],
                    number_format($row['discount_pence'] / 100, 2),
                    number_format($row['total_price_pence'] / 100, 2),
                    $row['payment_mode'] === 'weekly' ? 'Weekly' : 'Pay in full',
                    $row['status'],
                ]);
            }

            fclose($handle);
        }, 'discount-codes-'.CarbonImmutable::now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Gift voucher sales, claims, spend and outstanding credit (GV-25).
     */
    public function giftVouchers(Request $request): Response
    {
        [$from, $to] = $this->giftVoucherDateRange($request);

        return Inertia::render('Reports/GiftVouchers', [
            'report' => $this->reportService->getGiftVoucherReport($from, $to),
            'filters' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
        ]);
    }

    /**
     * Download the gift voucher report as a CSV file: a totals block, then
     * the vouchers sold in the range.
     */
    public function exportGiftVouchers(Request $request): StreamedResponse
    {
        [$from, $to] = $this->giftVoucherDateRange($request);
        $report = $this->reportService->getGiftVoucherReport($from, $to);
        $money = fn (int $pence): string => number_format($pence / 100, 2, '.', '');

        return response()->streamDownload(function () use ($report, $money): void {
            $handle = fopen('php://output', 'w');
            $totals = $report['totals'];

            fputcsv($handle, ['Gift vouchers', $report['from'].' to '.$report['to']]);
            fputcsv($handle, ['Value sold (card and Klarna)', $money($totals['sold_pence'])]);
            fputcsv($handle, ['Vouchers sold', $totals['sold_count']]);
            fputcsv($handle, ['Refunded', $money($totals['refunded_pence'])]);
            fputcsv($handle, ['Value claimed', $money($totals['claimed_pence'])]);
            fputcsv($handle, ['Value spent', $money($totals['spent_pence'])]);
            fputcsv($handle, ['Credit restored after cancellations', $money($totals['restored_pence'])]);
            fputcsv($handle, ['Credit added by hand', $money($totals['manual_added_pence'])]);
            fputcsv($handle, ['Expired unused (vouchers and credit)', $money($totals['expired_pence'])]);
            fputcsv($handle, ['Owed to learners now: unclaimed vouchers', $money($totals['outstanding_unclaimed_pence'])]);
            fputcsv($handle, ['Owed to learners now: credit balances', $money($totals['outstanding_balances_pence'])]);
            fputcsv($handle, ['Owed to learners now: total (not revenue)', $money($totals['outstanding_total_pence'])]);
            fputcsv($handle, []);
            fputcsv($handle, ['Purchased At', 'Code', 'Value', 'Remaining', 'Refunded', 'Expired', 'Expires At', 'Status', 'Buyer', 'Buyer Email', 'Recipient', 'Learner', 'Stripe Reference']);

            $text = fn (?string $value): string => preg_match('/^[=+\-@\t\r]/', (string) $value) ? "'".$value : (string) $value;

            foreach ($report['rows'] as $row) {
                fputcsv($handle, [
                    $row['purchased_at'] ? CarbonImmutable::parse($row['purchased_at'])->timezone('Europe/London')->format('Y-m-d H:i') : '',
                    $text($row['code']),
                    $money($row['amount_pence']),
                    $money($row['remaining_pence']),
                    $money($row['refunded_pence']),
                    $money($row['expired_pence']),
                    $row['expires_at'] ? CarbonImmutable::parse($row['expires_at'])->timezone('Europe/London')->format('Y-m-d') : '',
                    $row['status_label'],
                    $text($row['buyer_name']),
                    $text($row['buyer_email']),
                    $text($row['recipient_name']),
                    $text($row['learner_name']),
                    $text($row['stripe_reference']),
                ]);
            }

            fclose($handle);
        }, 'gift-vouchers-'.$report['from'].'-to-'.$report['to'].'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Date range from `from` / `to` (Y-m-d), defaulting to the current
     * month so far.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    protected function giftVoucherDateRange(Request $request): array
    {
        $parse = function (mixed $value): ?CarbonImmutable {
            if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                return null;
            }

            try {
                return CarbonImmutable::createFromFormat('Y-m-d', $value, 'Europe/London')->startOfDay();
            } catch (\Throwable) {
                return null;
            }
        };

        $today = CarbonImmutable::now('Europe/London')->startOfDay();
        $from = $parse($request->query('from')) ?? $today->startOfMonth();
        $to = $parse($request->query('to')) ?? $today;

        return $from->greaterThan($to) ? [$to, $from] : [$from, $to];
    }

    /**
     * Display active, Stripe-connected instructors with low availability.
     */
    public function lowAvailability(): Response
    {
        return Inertia::render('Reports/LowAvailability', [
            'report' => $this->reportService->getLowAvailabilityInstructors(),
        ]);
    }

    /**
     * Download the low availability instructors as a CSV file.
     */
    public function exportLowAvailability(): StreamedResponse
    {
        $report = $this->reportService->getLowAvailabilityInstructors();

        return response()->streamDownload(function () use ($report): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Instructor',
                'Email',
                'Phone',
                ...array_map(
                    fn (string $weekStart): string => 'Week of '.CarbonImmutable::parse($weekStart)->format('d M'),
                    $report['week_starts'],
                ),
                'Total Slots',
            ]);

            foreach ($report['rows'] as $row) {
                fputcsv($handle, [
                    $row['name'],
                    $row['email'],
                    $row['phone'],
                    ...$row['available_slots_by_week'],
                    $row['total_available_slots'],
                ]);
            }

            fclose($handle);
        }, 'low-availability-instructors-'.CarbonImmutable::now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Keep a provisional lesson where it is and take it off the Clashes report.
     */
    public function confirmClash(Request $request, Lesson $lesson): JsonResponse
    {
        $this->reportService->confirmProvisionalLesson($lesson, $request->user());

        return response()->json(['message' => 'Lesson confirmed and removed from the Clashes report.']);
    }

    /**
     * Download the Clashes report as a CSV file.
     */
    public function exportClashes(): StreamedResponse
    {
        $report = $this->reportService->getClashingLessons();

        return response()->streamDownload(function () use ($report): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Learner', 'Phone', 'Email', 'Instructor', 'Clash Date', 'Clash Time', 'Package', 'Booked At', 'Booked By', 'Handled By', 'Payment', 'Clashes With']);

            foreach ($report['rows'] as $row) {
                fputcsv($handle, [
                    $row['learner_name'],
                    $row['learner_phone'],
                    $row['learner_email'],
                    $row['instructor_name'],
                    $row['lesson_date'],
                    $row['lesson_time'],
                    $row['package'],
                    $row['booked_at'],
                    $row['booked_by'],
                    $row['handled_by'],
                    $row['awaiting_payment'] ? 'Awaiting payment' : 'Booked',
                    $row['clashes_with'] === [] ? 'No longer clashing' : implode('; ', $row['clashes_with']),
                ]);
            }

            fclose($handle);
        }, 'clashes-'.CarbonImmutable::now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Download the lessons waiting to be rebooked as a CSV file.
     */
    public function exportBankedLessons(): StreamedResponse
    {
        $report = $this->reportService->getBankedLessons();

        return response()->streamDownload(function () use ($report): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Learner', 'Phone', 'Email', 'Instructor', 'Package', 'Booking', 'Lesson Price', 'Payment Status', 'Kept Since', 'Days Waiting', 'Rebook By', 'Kept By', 'Reason']);

            foreach ($report['rows'] as $row) {
                fputcsv($handle, [
                    $row['learner_name'],
                    $row['learner_phone'],
                    $row['learner_email'],
                    $row['instructor_name'],
                    $row['package'],
                    $row['order_id'] ? '#'.$row['order_id'] : '',
                    number_format($row['amount_pence'] / 100, 2),
                    $row['payment_status'],
                    $row['banked_at'],
                    $row['days_waiting'],
                    $row['expires_at'],
                    $row['banked_by'],
                    $row['reason'],
                ]);
            }

            fclose($handle);
        }, 'banked-lessons-'.CarbonImmutable::now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Download the next-4-weeks instructor availability analytics as a CSV file.
     */
    public function exportAvailability(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'filter' => ['nullable', 'in:needs_leads'],
        ]);

        $analytics = $this->reportService->getAvailabilityAnalytics();
        $instructors = ($validated['filter'] ?? null) === 'needs_leads'
            ? $analytics['instructors']->where('needs_leads', true)->values()
            : $analytics['instructors'];

        return response()->streamDownload(function () use ($instructors): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Instructor',
                'Needs Leads',
                'Availability % (4 wks)',
                'Open Slots (4 wks)',
                'Booked Slots (4 wks)',
                'Total Slots (4 wks)',
                'Open Slots (2 wks)',
            ]);

            foreach ($instructors as $instructor) {
                fputcsv($handle, [
                    $instructor['name'],
                    $instructor['needs_leads'] ? 'Yes' : 'No',
                    $instructor['availability_rate'],
                    $instructor['open_slots'],
                    $instructor['booked_slots'],
                    $instructor['total_slots'],
                    $instructor['open_slots_next_2_weeks'],
                ]);
            }

            fclose($handle);
        }, 'instructor-availability-'.CarbonImmutable::now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Download the invoice-due-within-48-hours report as a CSV file.
     */
    public function exportInvoiceDue(): StreamedResponse
    {
        $report = $this->reportService->getInvoiceDueWithin48Hours();

        return response()->streamDownload(function () use ($report): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Learner', 'Phone', 'Email', 'Instructor', 'Lesson Date', 'Lesson Time', 'Amount Due', 'Invoice Due Date']);

            foreach ($report['rows'] as $row) {
                fputcsv($handle, [
                    $row['learner_name'],
                    $row['learner_phone'],
                    $row['learner_email'],
                    $row['instructor_name'],
                    $row['lesson_date'],
                    $row['lesson_time'],
                    $row['amount_due'],
                    $row['due_date'],
                ]);
            }

            fclose($handle);
        }, 'invoice-due-48h-'.CarbonImmutable::now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Download the cancelled lessons report as a CSV file.
     */
    public function exportCancelledLessons(Request $request): StreamedResponse
    {
        $filters = $this->cancelledLessonsFilters($request);

        $report = $this->reportService->getCancelledLessons(
            $filters['cancelled_from'],
            $filters['cancelled_to'],
            $filters['payment_status'],
        );

        return response()->streamDownload(function () use ($report): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Learner', 'Phone', 'Email', 'Instructor', 'Lesson Date', 'Lesson Time', 'Amount', 'Payment Status', 'Reason', 'Cancelled By', 'Details', 'Cancelled At']);

            foreach ($report['rows'] as $row) {
                fputcsv($handle, [
                    $row['learner_name'],
                    $row['learner_phone'],
                    $row['learner_email'],
                    $row['instructor_name'],
                    $row['lesson_date'],
                    $row['lesson_time'],
                    $row['amount'],
                    $row['payment_status'],
                    $row['cancellation_reason_label'],
                    $row['cancelled_by'],
                    $row['cancellation_reason'],
                    $row['cancelled_at'],
                ]);
            }

            fclose($handle);
        }, 'cancelled-lessons-'.CarbonImmutable::now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Extract and sanitise the cancelled lessons report filters from the request.
     *
     * @return array{cancelled_from: ?string, cancelled_to: ?string, payment_status: ?string}
     */
    protected function cancelledLessonsFilters(Request $request): array
    {
        $validated = $request->validate([
            'cancelled_from' => ['nullable', 'date_format:Y-m-d'],
            'cancelled_to' => ['nullable', 'date_format:Y-m-d'],
            'payment_status' => ['nullable', 'in:paid,due,refunded'],
        ]);

        return [
            'cancelled_from' => $validated['cancelled_from'] ?? null,
            'cancelled_to' => $validated['cancelled_to'] ?? null,
            'payment_status' => $validated['payment_status'] ?? null,
        ];
    }

    /**
     * Display the Instructor Status Change Report (Full / Available history).
     */
    public function instructorStatusChanges(Request $request): Response
    {
        $filters = $this->instructorStatusChangeFilters($request);

        return Inertia::render('Reports/InstructorStatusChanges', [
            'report' => $this->reportService->getInstructorStatusChanges(
                $filters['date_from'],
                $filters['date_to'],
                $filters['instructor_id'],
                $filters['status'],
            ),
            'filters' => $filters,
        ]);
    }

    /**
     * Download the Instructor Status Change Report as a CSV file.
     */
    public function exportInstructorStatusChanges(Request $request): StreamedResponse
    {
        $filters = $this->instructorStatusChangeFilters($request);
        $report = $this->reportService->getInstructorStatusChanges(
            $filters['date_from'],
            $filters['date_to'],
            $filters['instructor_id'],
            $filters['status'],
        );

        return response()->streamDownload(function () use ($report): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Instructor ID',
                'Instructor Name',
                'Postcode / Operating Area',
                'Previous Status',
                'New Status',
                'Reason',
                'Notes',
                'Date & Time of Change',
                'Length of Time Marked Full',
                'Changed By',
            ]);

            foreach ($report['rows'] as $row) {
                fputcsv($handle, [
                    $row['instructor_id'],
                    $row['instructor_name'],
                    $row['operating_area'],
                    $row['previous_status_label'],
                    $row['new_status_label'],
                    $row['reason_label'] ?? '',
                    $row['notes'] ?? '',
                    CarbonImmutable::parse($row['changed_at'])->timezone('Europe/London')->format('Y-m-d H:i'),
                    $row['duration_full_label'] ?? '',
                    $row['changed_by_name'] ?? '',
                ]);
            }

            fclose($handle);
        }, 'instructor-status-changes-'.CarbonImmutable::now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Display the Full vs Available Instructor Report.
     */
    public function instructorAvailabilityStatus(Request $request): Response
    {
        $status = $this->instructorAvailabilityStatusFilter($request);

        return Inertia::render('Reports/InstructorAvailabilityStatus', [
            'report' => $this->reportService->getFullVsAvailableInstructors($status),
            'filters' => ['status' => $status],
        ]);
    }

    /**
     * Download the Full vs Available Instructor Report as a CSV file.
     */
    public function exportInstructorAvailabilityStatus(Request $request): StreamedResponse
    {
        $status = $this->instructorAvailabilityStatusFilter($request);
        $report = $this->reportService->getFullVsAvailableInstructors($status);

        return response()->streamDownload(function () use ($report): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Instructor ID',
                'Instructor Name',
                'Postcode / Operating Area',
                'Current Status',
                'Reason',
                'Notes',
                'Most Recent Status Change',
            ]);

            foreach ($report['rows'] as $row) {
                fputcsv($handle, [
                    $row['instructor_id'],
                    $row['instructor_name'],
                    $row['operating_area'],
                    $row['availability_status_label'],
                    $row['reason_label'] ?? '',
                    $row['notes'] ?? '',
                    $row['last_changed_at']
                        ? CarbonImmutable::parse($row['last_changed_at'])->timezone('Europe/London')->format('Y-m-d H:i')
                        : '',
                ]);
            }

            fclose($handle);
        }, 'instructor-full-vs-available-'.CarbonImmutable::now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Display the Instructor Packages report (all instructor packages, read-only).
     */
    public function instructorPackages(): Response
    {
        return Inertia::render('Reports/InstructorPackages', [
            'report' => $this->reportService->getInstructorPackages(),
        ]);
    }

    /**
     * Download the Instructor Packages report as a CSV file.
     */
    public function exportInstructorPackages(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'string', Rule::in(GetInstructorPackagesReportAction::SORTABLE_COLUMNS)],
            'direction' => ['nullable', 'string', Rule::in(['asc', 'desc'])],
        ]);

        $report = $this->reportService->getInstructorPackages(
            $validated['search'] ?? null,
            $validated['sort'] ?? null,
            $validated['direction'] ?? null,
        );

        return response()->streamDownload(function () use ($report): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Instructor',
                'Package',
                'Type',
                'Lessons',
                'Total Hours',
                'Total Price (£)',
                'Price / Lesson (£)',
                'Price / Hour (£)',
                'Status',
            ], escape: '');

            foreach ($report['rows'] as $row) {
                fputcsv($handle, array_map($this->neutraliseCsvFormula(...), [
                    $row['instructor_name'],
                    $row['package_name'],
                    $row['type'],
                    $row['lessons_count'],
                    $row['total_hours'],
                    number_format($row['total_price_pence'] / 100, 2, '.', ''),
                    number_format($row['lesson_price_pence'] / 100, 2, '.', ''),
                    number_format($row['hourly_rate_pence'] / 100, 2, '.', ''),
                    $row['status_label'],
                ]), escape: '');
            }

            fclose($handle);
        }, 'instructor-packages-'.CarbonImmutable::now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Display the Fees & Test Pass Guarantees Due report, with lesson payments
     * shown separately.
     */
    public function feesAndGuaranteesDue(Request $request): Response
    {
        $filters = $this->feesAndGuaranteesDueFilters($request);

        return Inertia::render('Reports/FeesAndGuaranteesDue', [
            'report' => $this->reportService->getFeesAndGuaranteesDue(
                $filters['due_from'],
                $filters['due_to'],
                $filters['payment_mode'],
                $filters['booking_status'],
            ),
            'filters' => $filters,
        ]);
    }

    /**
     * Download the Fees & Test Pass Guarantees Due report as a CSV file.
     */
    public function exportFeesAndGuaranteesDue(Request $request): StreamedResponse
    {
        $filters = $this->feesAndGuaranteesDueFilters($request);
        $report = $this->reportService->getFeesAndGuaranteesDue(
            $filters['due_from'],
            $filters['due_to'],
            $filters['payment_mode'],
            $filters['booking_status'],
        );
        $money = fn (int $pence): string => number_format($pence / 100, 2, '.', '');

        return response()->streamDownload(function () use ($report, $money): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Due Date',
                'Lesson Date',
                'Booking',
                'Booking Status',
                'Payment Mode',
                'Learner',
                'Learner Email',
                'Instructor',
                'Package',
                'Booking Fee (£)',
                'Digital Fee (£)',
                'Test Pass Guarantee (£)',
                'Total Fees & Guarantee (£)',
                'Lesson Payment (£)',
                'Total Due (£)',
            ], escape: '');

            foreach ($report['rows'] as $row) {
                fputcsv($handle, array_map($this->neutraliseCsvFormula(...), [
                    $row['due_date'] ?? '',
                    $row['lesson_date'] ?? '',
                    '#'.$row['order_id'],
                    $row['booking_status_label'],
                    $row['payment_mode_label'],
                    $row['learner_name'],
                    $row['learner_email'] ?? '',
                    $row['instructor_name'] ?? '',
                    $row['package_name'],
                    $money($row['booking_fee_pence']),
                    $money($row['digital_fee_pence']),
                    $money($row['test_pass_guarantee_pence']),
                    $money($row['fees_and_guarantee_pence']),
                    $money($row['lesson_pence']),
                    $money($row['total_pence']),
                ]), escape: '');
            }

            fclose($handle);
        }, 'fees-and-guarantees-due-'.CarbonImmutable::now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{due_from: ?string, due_to: ?string, payment_mode: ?string, booking_status: ?string}
     */
    protected function feesAndGuaranteesDueFilters(Request $request): array
    {
        $validated = $request->validate([
            'due_from' => ['nullable', 'date_format:Y-m-d'],
            'due_to' => ['nullable', 'date_format:Y-m-d'],
            'payment_mode' => ['nullable', 'string', Rule::in(['weekly', 'upfront'])],
            'booking_status' => ['nullable', 'string', Rule::in(['active', 'pending'])],
        ]);

        return [
            'due_from' => $validated['due_from'] ?? null,
            'due_to' => $validated['due_to'] ?? null,
            'payment_mode' => $validated['payment_mode'] ?? null,
            'booking_status' => $validated['booking_status'] ?? null,
        ];
    }

    /**
     * @return array{date_from: ?string, date_to: ?string, instructor_id: ?int, status: ?string}
     */
    protected function instructorStatusChangeFilters(Request $request): array
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'instructor_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'string', Rule::in(InstructorAvailabilityStatus::values())],
        ]);

        return [
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
            'instructor_id' => isset($validated['instructor_id']) ? (int) $validated['instructor_id'] : null,
            'status' => $validated['status'] ?? null,
        ];
    }

    protected function instructorAvailabilityStatusFilter(Request $request): ?string
    {
        $validated = $request->validate([
            'status' => ['nullable', 'string', Rule::in(InstructorAvailabilityStatus::values())],
        ]);

        return $validated['status'] ?? null;
    }

    /**
     * The discount codes report's optional code filter.
     */
    protected function discountCodeFilter(Request $request): ?string
    {
        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:255'],
        ]);

        return $validated['code'] ?? null;
    }

    /**
     * Metadata for the reports listed on the hub page.
     *
     * @return array<int, array{key: string, title: string, description: string, icon: string, route: string}>
     */
    protected function availableReports(): array
    {
        return [
            [
                'key' => 'availability',
                'title' => 'Instructor Availability & Booking',
                'description' => 'Next 4 weeks slot availability % per instructor and who needs leads (>10% open and 2+ open slots in the next 2 weeks).',
                'icon' => 'CalendarCheck',
                'route' => route('reports.availability'),
            ],
            [
                'key' => 'low-availability',
                'title' => 'Low Availability Instructors',
                'description' => 'Active, Stripe-connected instructors with too few diary slots added in an upcoming week — chase them to add availability.',
                'icon' => 'CalendarX',
                'route' => route('reports.low-availability'),
            ],
            [
                'key' => 'instructor-availability-status',
                'title' => 'Full vs Available Instructors',
                'description' => 'Current capacity breakdown of instructors marked Available vs Full, with reasons and last change time.',
                'icon' => 'Users',
                'route' => route('reports.instructor-availability-status'),
            ],
            [
                'key' => 'instructor-status-changes',
                'title' => 'Instructor Status Changes',
                'description' => 'Full audit history of changes between Available and Full, including reasons and length of time marked Full.',
                'icon' => 'History',
                'route' => route('reports.instructor-status-changes'),
            ],
            [
                'key' => 'invoice-due',
                'title' => 'Invoice Due (2 days away)',
                'description' => 'Learners with an unpaid lesson two days from today — chase manually.',
                'icon' => 'ReceiptText',
                'route' => route('reports.invoice-due'),
            ],
            [
                'key' => 'cancelled-lessons',
                'title' => 'Cancelled Lessons',
                'description' => 'Lessons cancelled when an instructor\'s booked diary slot was removed.',
                'icon' => 'CalendarX',
                'route' => route('reports.cancelled-lessons'),
            ],
            [
                'key' => 'clashes',
                'title' => 'Clashes',
                'description' => 'Provisional lessons booked onto a time that was already taken — contact the learner to rearrange.',
                'icon' => 'CalendarClock',
                'route' => route('reports.clashes'),
            ],
            [
                'key' => 'off-slot-lessons',
                'title' => 'Lessons Not In A Slot',
                'description' => 'Upcoming lessons booked at a time with no pre-made available slot — check the instructor is happy.',
                'icon' => 'CalendarX',
                'route' => route('reports.off-slot-lessons'),
            ],
            [
                'key' => 'discount-codes',
                'title' => 'Discount Codes',
                'description' => 'Paid bookings that used a discount code — which code, how much came off and what was charged.',
                'icon' => 'Percent',
                'route' => route('reports.discount-codes'),
            ],
            [
                'key' => 'gift-vouchers',
                'title' => 'Gift Vouchers',
                'description' => 'Voucher sales, credit claimed and spent, credit added by hand, and credit still owed to learners.',
                'icon' => 'Gift',
                'route' => route('reports.gift-vouchers'),
            ],
            [
                'key' => 'banked-lessons',
                'title' => 'Banked Lessons',
                'description' => 'Lessons kept in the pupil\'s booking to rebook later — chase the instructor to rebook them.',
                'icon' => 'Archive',
                'route' => route('reports.banked-lessons'),
            ],
            [
                'key' => 'fees-and-guarantees-due',
                'title' => 'Fees & Test Pass Guarantees Due',
                'description' => 'Unpaid booking fees, digital fees and Pass Your Test Guarantees due to DRIVE, with lesson payments shown separately.',
                'icon' => 'PoundSterling',
                'route' => route('reports.fees-and-guarantees-due'),
            ],
            [
                'key' => 'instructor-packages',
                'title' => 'Instructor Packages',
                'description' => 'Every instructor\'s packages with lesson counts, total hours, total prices, and per-lesson / hourly rates.',
                'icon' => 'Package',
                'route' => route('reports.instructor-packages'),
            ],
        ];
    }

    /**
     * Prefix free-text cells that a spreadsheet would run as a formula
     * (= + - @, tab, CR) with an apostrophe. Numbers are left untouched.
     */
    private function neutraliseCsvFormula(string|int|float|null $value): string|int|float|null
    {
        if (! is_string($value) || $value === '' || is_numeric($value)) {
            return $value;
        }

        return in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }
}
