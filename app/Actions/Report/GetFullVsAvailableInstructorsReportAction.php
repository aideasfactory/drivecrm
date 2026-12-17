<?php

declare(strict_types=1);

namespace App\Actions\Report;

use App\Enums\InstructorAvailabilityStatus;
use App\Enums\InstructorStatus;
use App\Models\Instructor;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class GetFullVsAvailableInstructorsReportAction
{
    /**
     * Build the Full vs Available Instructor Report across all non-archived
     * instructors, with optional status filter ('available' or 'full').
     *
     * @return array{
     *     summary: array{
     *         total: int,
     *         available_count: int,
     *         full_count: int,
     *         available_percentage: float,
     *         full_percentage: float
     *     },
     *     rows: Collection<int, array{
     *         instructor_id: int,
     *         instructor_name: string,
     *         postcode: ?string,
     *         operating_area: string,
     *         availability_status: string,
     *         availability_status_label: string,
     *         reason: ?string,
     *         reason_label: ?string,
     *         notes: ?string,
     *         last_changed_at: ?string
     *     }>,
     *     generated_at: string
     * }
     */
    public function __invoke(?string $status = null): array
    {
        $allInstructors = Instructor::query()
            ->where('status', '!=', InstructorStatus::Archived->value)
            ->with(['user:id,name', 'locations'])
            ->get();

        $total = $allInstructors->count();
        $fullCount = $allInstructors->filter(fn (Instructor $instructor): bool => $instructor->isMarkedFull())->count();
        $availableCount = $total - $fullCount;

        $availablePercentage = $total > 0 ? round(($availableCount / $total) * 100, 1) : 0.0;
        $fullPercentage = $total > 0 ? round(($fullCount / $total) * 100, 1) : 0.0;

        $filtered = $allInstructors;
        if ($status !== null && in_array($status, InstructorAvailabilityStatus::values(), true)) {
            $filtered = $allInstructors->filter(
                fn (Instructor $instructor): bool => ($instructor->availability_status ?? InstructorAvailabilityStatus::Available)->value === $status
            );
        }

        $rows = $filtered
            ->map(function (Instructor $instructor): array {
                $currentStatus = $instructor->availability_status ?? InstructorAvailabilityStatus::Available;

                return [
                    'instructor_id' => $instructor->id,
                    'instructor_name' => $instructor->user?->name ?? "Instructor #{$instructor->id}",
                    'postcode' => $instructor->postcode,
                    'operating_area' => GetInstructorStatusChangeReportAction::formatOperatingArea($instructor),
                    'availability_status' => $currentStatus->value,
                    'availability_status_label' => $currentStatus->label(),
                    'reason' => $instructor->availability_status_reason?->value,
                    'reason_label' => $instructor->availabilityReasonLabel(),
                    'notes' => $instructor->availability_status_notes,
                    'last_changed_at' => $instructor->availability_status_changed_at?->toIso8601String(),
                ];
            })
            ->sortBy([
                ['availability_status', 'desc'], // 'full' first, then 'available'
                ['instructor_name', 'asc'],
            ])
            ->values();

        return [
            'summary' => [
                'total' => $total,
                'available_count' => $availableCount,
                'full_count' => $fullCount,
                'available_percentage' => $availablePercentage,
                'full_percentage' => $fullPercentage,
            ],
            'rows' => $rows,
            'generated_at' => CarbonImmutable::now()->toIso8601String(),
        ];
    }
}
