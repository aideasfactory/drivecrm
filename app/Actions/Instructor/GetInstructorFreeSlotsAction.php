<?php

declare(strict_types=1);

namespace App\Actions\Instructor;

use App\Models\CalendarItem;
use App\Models\Instructor;
use App\Support\BookingPayments;
use App\Support\LessonLength;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class GetInstructorFreeSlotsAction
{
    public function __construct(
        protected GetInstructorCalendarItemsInRangeAction $getCalendarItemsInRange,
    ) {}

    /**
     * The instructor's free slots from now for `$days` days (today included),
     * for staff to book a pupil into: open "Available" diary slots of at least
     * 2 hours that haven't started and have nothing blocking their first 2
     * hours. Unlike the website, slots inside the next 48 hours are included.
     *
     * @return Collection<int, CalendarItem> ordered by date then start time, with `calendar` set
     */
    public function __invoke(Instructor $instructor, int $days = 28): Collection
    {
        $ukToday = Carbon::now(BookingPayments::timezone())->startOfDay();

        return ($this->getCalendarItemsInRange)(
            $instructor,
            $ukToday->toDateString(),
            $ukToday->copy()->addDays($days - 1)->toDateString(),
        )
            ->filter(fn (CalendarItem $item): bool => $this->isFree($item, $item->calendar->date->toDateString()))
            ->values();
    }

    /**
     * Whether a lesson can be booked into the first 2 hours of this diary item
     * on `$date` right now (diary times are UK time).
     */
    public function isFree(CalendarItem $item, string $date): bool
    {
        if (! $item->is_available || $item->status !== null || $item->isTravel() || $item->isPracticalTest()) {
            return false;
        }

        $startTime = Carbon::parse($item->start_time)->format('H:i');
        $endTime = Carbon::parse($item->end_time)->format('H:i');

        if (LessonLength::isTooShort($startTime, $endTime)) {
            return false;
        }

        if (BookingPayments::hasLessonStarted($date, $startTime)) {
            return false;
        }

        if ($item->lessons()->exists()) {
            return false;
        }

        return ! CalendarItem::query()
            ->where('calendar_id', $item->calendar_id)
            ->whereKeyNot($item->id)
            ->overlapping($startTime, self::lessonEndTime($item))
            ->blocksBooking()
            ->exists();
    }

    /**
     * When a 2-hour lesson starting at this item's start time ends (H:i).
     */
    public static function lessonEndTime(CalendarItem $item): string
    {
        return Carbon::parse($item->start_time)->addMinutes(LessonLength::MIN_MINUTES)->format('H:i');
    }
}
