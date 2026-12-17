<?php

declare(strict_types=1);

namespace App\Actions\Report;

use App\Actions\Instructor\GetInstructorSlotAvailabilityAction;
use App\Models\Instructor;
use Illuminate\Support\Collection;

class GetInstructorAvailabilityAnalyticsAction
{
    public function __construct(
        protected GetInstructorSlotAvailabilityAction $getInstructorSlotAvailability,
    ) {}

    /**
     * Get next-4-weeks slot availability and lead priority analytics for all active instructors.
     *
     * Availability % = open slots in the next 4 weeks / (open + booked in the next 4 weeks) × 100.
     * An instructor needs leads when availability is over 10% AND they have at least 2 open slots
     * in the next 2 weeks. Instructors who need leads are listed first, highest availability % first.
     *
     * @return array{
     *     instructors: Collection<int, array{
     *         id: int,
     *         name: string,
     *         avatar: ?string,
     *         total_slots: int,
     *         booked_slots: int,
     *         open_slots: int,
     *         open_slots_next_2_weeks: int,
     *         availability_rate: float,
     *         needs_leads: bool
     *     }>,
     *     summary: array{
     *         needs_leads_count: int,
     *         total_slots: int,
     *         total_booked: int,
     *         total_open: int,
     *         overall_availability: float
     *     }
     * }
     */
    public function __invoke(): array
    {
        $instructors = Instructor::query()
            ->active()
            ->availableForNewLearners()
            ->with('user')
            ->get();

        $availabilityByInstructor = ($this->getInstructorSlotAvailability)();
        $empty = GetInstructorSlotAvailabilityAction::emptyMetrics();

        $analytics = $instructors->map(function (Instructor $instructor) use ($availabilityByInstructor, $empty): array {
            $metrics = $availabilityByInstructor[$instructor->id] ?? $empty;

            return [
                'id' => $instructor->id,
                'name' => $instructor->name,
                'avatar' => $instructor->avatar,
                'total_slots' => $metrics['total_slots'],
                'booked_slots' => $metrics['booked_slots'],
                'open_slots' => $metrics['open_slots'],
                'open_slots_next_2_weeks' => $metrics['open_slots_next_2_weeks'],
                'availability_rate' => $metrics['availability_rate'],
                'needs_leads' => $metrics['needs_leads'],
            ];
        });

        $totalSlots = (int) $analytics->sum('total_slots');
        $totalBooked = (int) $analytics->sum('booked_slots');
        $totalOpen = (int) $analytics->sum('open_slots');

        return [
            'instructors' => $analytics
                ->sortBy([
                    ['needs_leads', 'desc'],
                    ['availability_rate', 'desc'],
                    ['open_slots', 'desc'],
                    ['name', 'asc'],
                ])
                ->values(),
            'summary' => [
                'needs_leads_count' => $analytics->where('needs_leads', true)->count(),
                'total_slots' => $totalSlots,
                'total_booked' => $totalBooked,
                'total_open' => $totalOpen,
                'overall_availability' => $totalSlots > 0
                    ? round(($totalOpen / $totalSlots) * 100, 1)
                    : 0.0,
            ],
        ];
    }
}
