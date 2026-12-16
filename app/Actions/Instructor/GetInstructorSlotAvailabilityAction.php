<?php

declare(strict_types=1);

namespace App\Actions\Instructor;

use App\Enums\CalendarItemStatus;
use App\Enums\CalendarItemType;
use App\Models\CalendarItem;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class GetInstructorSlotAvailabilityAction
{
    public const AVAILABILITY_WINDOW_WEEKS = 4;

    public const NEAR_TERM_WINDOW_WEEKS = 2;

    public const NEEDS_LEADS_MIN_AVAILABILITY_PERCENT = 10.0;

    public const NEEDS_LEADS_MIN_OPEN_SLOTS_2_WEEKS = 2;

    /**
     * Calculate upcoming 4-week slot availability per instructor.
     *
     * Rules:
     * - Window: rolling next 4 weeks (28 days starting today), excluding slots
     *   that have already started today and all past dates.
     * - Open slots: unbooked "Available" diary slots (CalendarItem::emptyAvailability).
     * - Booked slots: lesson slots (item_type = Slot) with status BOOKED,
     *   RESERVED (active weekly bookings) or COMPLETED. Travel blocks,
     *   practical tests, draft holds and unavailable blocks are excluded.
     * - Availability % = open / (open + booked) × 100 (0.0 when total is 0).
     * - Needs leads: strictly over 10% availability (open × 10 > total) AND
     *   at least 2 open slots in the next 2 weeks (14 days starting today).
     *
     * Instructors with no open or booked slots in the 4-week window are omitted
     * from the returned map; use `emptyMetrics()` for their default row.
     *
     * @param  list<int>|null  $instructorIds  Restrict to these instructors when given.
     * @return array<int, array{
     *     open_slots: int,
     *     booked_slots: int,
     *     total_slots: int,
     *     availability_rate: float,
     *     open_slots_next_2_weeks: int,
     *     needs_leads: bool
     * }>
     */
    public function __invoke(?CarbonImmutable $now = null, ?array $instructorIds = null): array
    {
        if ($instructorIds === []) {
            return [];
        }

        $now = ($now ?? CarbonImmutable::now())->timezone('Europe/London');
        $today = $now->startOfDay();
        $todayDate = $today->toDateString();
        $currentTime = $now->format('H:i:s');
        $fourWeekEndDate = $today->addDays(self::AVAILABILITY_WINDOW_WEEKS * 7 - 1)->toDateString();
        $twoWeekEndDate = $today->addDays(self::NEAR_TERM_WINDOW_WEEKS * 7 - 1)->toDateString();

        $openCounts = CalendarItem::query()
            ->emptyAvailability()
            ->join('calendars', 'calendars.id', '=', 'calendar_items.calendar_id')
            ->when($instructorIds !== null, fn (Builder $query) => $query->whereIn('calendars.instructor_id', $instructorIds))
            ->whereDate('calendars.date', '>=', $todayDate)
            ->whereDate('calendars.date', '<=', $fourWeekEndDate)
            ->where(fn (Builder $query) => $query
                ->whereDate('calendars.date', '>', $todayDate)
                ->orWhere('calendar_items.start_time', '>', $currentTime))
            ->groupBy('calendars.instructor_id')
            ->selectRaw(
                'calendars.instructor_id, COUNT(*) as open_4_weeks, SUM(CASE WHEN calendars.date <= ? THEN 1 ELSE 0 END) as open_2_weeks',
                [$twoWeekEndDate],
            )
            ->toBase()
            ->get()
            ->keyBy('instructor_id');

        $bookedCounts = CalendarItem::query()
            ->where('calendar_items.item_type', CalendarItemType::Slot)
            ->whereIn('calendar_items.status', [
                CalendarItemStatus::BOOKED->value,
                CalendarItemStatus::RESERVED->value,
                CalendarItemStatus::COMPLETED->value,
            ])
            ->join('calendars', 'calendars.id', '=', 'calendar_items.calendar_id')
            ->when($instructorIds !== null, fn (Builder $query) => $query->whereIn('calendars.instructor_id', $instructorIds))
            ->whereDate('calendars.date', '>=', $todayDate)
            ->whereDate('calendars.date', '<=', $fourWeekEndDate)
            ->where(fn (Builder $query) => $query
                ->whereDate('calendars.date', '>', $todayDate)
                ->orWhere('calendar_items.start_time', '>', $currentTime))
            ->groupBy('calendars.instructor_id')
            ->selectRaw('calendars.instructor_id, COUNT(*) as booked_4_weeks')
            ->toBase()
            ->get()
            ->keyBy('instructor_id');

        $instructorIds = $openCounts->keys()
            ->merge($bookedCounts->keys())
            ->unique();

        $metrics = [];

        foreach ($instructorIds as $instructorId) {
            $openRow = $openCounts->get($instructorId);
            $bookedRow = $bookedCounts->get($instructorId);

            $openSlots = (int) ($openRow->open_4_weeks ?? 0);
            $openNext2Weeks = (int) ($openRow->open_2_weeks ?? 0);
            $bookedSlots = (int) ($bookedRow->booked_4_weeks ?? 0);
            $totalSlots = $openSlots + $bookedSlots;

            $availabilityRate = $totalSlots > 0
                ? round(($openSlots / $totalSlots) * 100, 1)
                : 0.0;

            $isOverThreshold = $totalSlots > 0 && ($openSlots * 10 > $totalSlots);

            $metrics[(int) $instructorId] = [
                'open_slots' => $openSlots,
                'booked_slots' => $bookedSlots,
                'total_slots' => $totalSlots,
                'availability_rate' => $availabilityRate,
                'open_slots_next_2_weeks' => $openNext2Weeks,
                'needs_leads' => $isOverThreshold
                    && $openNext2Weeks >= self::NEEDS_LEADS_MIN_OPEN_SLOTS_2_WEEKS,
            ];
        }

        return $metrics;
    }

    /**
     * Default metrics for an instructor with no slots in the next 4 weeks.
     *
     * @return array{
     *     open_slots: int,
     *     booked_slots: int,
     *     total_slots: int,
     *     availability_rate: float,
     *     open_slots_next_2_weeks: int,
     *     needs_leads: bool
     * }
     */
    public static function emptyMetrics(): array
    {
        return [
            'open_slots' => 0,
            'booked_slots' => 0,
            'total_slots' => 0,
            'availability_rate' => 0.0,
            'open_slots_next_2_weeks' => 0,
            'needs_leads' => false,
        ];
    }
}
