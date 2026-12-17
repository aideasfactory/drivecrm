<?php

declare(strict_types=1);

namespace App\Services;

use App\Actions\Lesson\ConfirmProvisionalLessonAction;
use App\Actions\Report\GetBankedLessonsReportAction;
use App\Actions\Report\GetCancelledLessonsAction;
use App\Actions\Report\GetClashingLessonsAction;
use App\Actions\Report\GetDiscountedOrdersReportAction;
use App\Actions\Report\GetFeesAndGuaranteesDueReportAction;
use App\Actions\Report\GetFullVsAvailableInstructorsReportAction;
use App\Actions\Report\GetGiftVoucherReportAction;
use App\Actions\Report\GetInstructorAvailabilityAnalyticsAction;
use App\Actions\Report\GetInstructorPackagesReportAction;
use App\Actions\Report\GetInstructorStatusChangeReportAction;
use App\Actions\Report\GetInvoiceDueWithin48HoursAction;
use App\Actions\Report\GetLowAvailabilityInstructorsAction;
use App\Actions\Report\GetOffSlotLessonsAction;
use App\Models\Lesson;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class ReportService extends BaseService
{
    public function __construct(
        protected GetInstructorAvailabilityAnalyticsAction $getInstructorAvailabilityAnalytics,
        protected GetInvoiceDueWithin48HoursAction $getInvoiceDueWithin48Hours,
        protected GetCancelledLessonsAction $getCancelledLessons,
        protected GetClashingLessonsAction $getClashingLessons,
        protected ConfirmProvisionalLessonAction $confirmProvisionalLesson,
        protected GetBankedLessonsReportAction $getBankedLessonsReport,
        protected GetOffSlotLessonsAction $getOffSlotLessons,
        protected GetLowAvailabilityInstructorsAction $getLowAvailabilityInstructors,
        protected GetDiscountedOrdersReportAction $getDiscountedOrdersReport,
        protected GetGiftVoucherReportAction $getGiftVoucherReport,
        protected GetInstructorStatusChangeReportAction $getInstructorStatusChangeReport,
        protected GetFullVsAvailableInstructorsReportAction $getFullVsAvailableInstructorsReport,
        protected GetInstructorPackagesReportAction $getInstructorPackagesReport,
        protected GetFeesAndGuaranteesDueReportAction $getFeesAndGuaranteesDueReport,
    ) {}

    /**
     * Gift voucher sales, claims, spend and outstanding credit for a date range.
     *
     * @return array<string, mixed>
     */
    public function getGiftVoucherReport(CarbonImmutable $from, CarbonImmutable $to): array
    {
        return ($this->getGiftVoucherReport)($from, $to);
    }

    /**
     * Paid bookings that used a discount code, optionally for one code.
     *
     * @return array{rows: Collection, codes: list<string>, totals: array{orders: int, discount_pence: int}, generated_at: string}
     */
    public function getDiscountedOrders(?string $code = null): array
    {
        return ($this->getDiscountedOrdersReport)($code);
    }

    /**
     * Get active, Stripe-connected instructors below the low availability threshold.
     *
     * @return array{rows: Collection, settings: array{weeks: int, min_slots_per_week: int}, week_starts: list<string>, generated_at: string}
     */
    public function getLowAvailabilityInstructors(): array
    {
        return ($this->getLowAvailabilityInstructors)();
    }

    /**
     * Get upcoming lessons booked outside a pre-made slot.
     *
     * @return array{rows: Collection, generated_at: string}
     */
    public function getOffSlotLessons(): array
    {
        return ($this->getOffSlotLessons)();
    }

    /**
     * Get every lesson kept in its booking to rebook later.
     *
     * @return array{rows: Collection, generated_at: string}
     */
    public function getBankedLessons(): array
    {
        return ($this->getBankedLessonsReport)();
    }

    /**
     * Get open provisional lessons that clash with something in the diary.
     *
     * @return array{rows: Collection, generated_at: string}
     */
    public function getClashingLessons(): array
    {
        return ($this->getClashingLessons)();
    }

    /**
     * Keep a provisional lesson in its slot and clear its flag.
     */
    public function confirmProvisionalLesson(Lesson $lesson, User $confirmedBy): Lesson
    {
        return ($this->confirmProvisionalLesson)($lesson, $confirmedBy);
    }

    /**
     * Get next-4-weeks instructor availability and lead priority analytics.
     *
     * @return array{instructors: Collection, summary: array{needs_leads_count: int, total_slots: int, total_booked: int, total_open: int, overall_availability: float}}
     */
    public function getAvailabilityAnalytics(): array
    {
        return ($this->getInstructorAvailabilityAnalytics)();
    }

    /**
     * Get learners with an unpaid lesson payment due within the next 48 hours.
     *
     * @return array{rows: Collection, generated_at: string, window_hours: int}
     */
    public function getInvoiceDueWithin48Hours(): array
    {
        return ($this->getInvoiceDueWithin48Hours)();
    }

    /**
     * Get lessons cancelled when a booked diary slot was removed.
     *
     * @return array{rows: Collection, generated_at: string}
     */
    public function getCancelledLessons(?string $cancelledFrom = null, ?string $cancelledTo = null, ?string $paymentStatus = null): array
    {
        return ($this->getCancelledLessons)($cancelledFrom, $cancelledTo, $paymentStatus);
    }

    /**
     * Get the Instructor Status Change Report (Full/Available history).
     *
     * @return array{rows: Collection, instructors: Collection, generated_at: string}
     */
    public function getInstructorStatusChanges(
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?int $instructorId = null,
        ?string $status = null,
    ): array {
        return ($this->getInstructorStatusChangeReport)($dateFrom, $dateTo, $instructorId, $status);
    }

    /**
     * Get the Full vs Available Instructor Report.
     *
     * @return array{summary: array<string, int|float>, rows: Collection, generated_at: string}
     */
    public function getFullVsAvailableInstructors(?string $status = null): array
    {
        return ($this->getFullVsAvailableInstructorsReport)($status);
    }

    /**
     * Get all instructor packages (including hidden and inactive) for the admin report.
     *
     * @return array{rows: Collection, summary: array<string, int>, lesson_hours: int, generated_at: string}
     */
    public function getInstructorPackages(
        ?string $search = null,
        ?string $sort = null,
        ?string $direction = null,
    ): array {
        return ($this->getInstructorPackagesReport)($search, $sort, $direction);
    }

    /**
     * Get due Fees (booking + digital) and Pass Your Test Guarantees, with
     * due lesson payments kept separate.
     *
     * @return array{rows: Collection, totals: array<string, int>, generated_at: string}
     */
    public function getFeesAndGuaranteesDue(
        ?string $dueFrom = null,
        ?string $dueTo = null,
        ?string $paymentMode = null,
        ?string $bookingStatus = null,
    ): array {
        return ($this->getFeesAndGuaranteesDueReport)($dueFrom, $dueTo, $paymentMode, $bookingStatus);
    }
}
