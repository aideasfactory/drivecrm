<?php

declare(strict_types=1);

namespace App\Actions\Report;

use App\Enums\InstructorAvailabilityStatus;
use App\Enums\InstructorStatus;
use App\Models\Instructor;
use App\Models\InstructorAvailabilityStatusLog;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class GetInstructorStatusChangeReportAction
{
    /**
     * Build the Instructor Status Change Report, filterable by date range,
     * instructor, and new status.
     *
     * @return array{
     *     rows: Collection<int, array{
     *         id: int,
     *         instructor_id: int,
     *         instructor_name: string,
     *         postcode: ?string,
     *         operating_area: string,
     *         previous_status: string,
     *         previous_status_label: string,
     *         new_status: string,
     *         new_status_label: string,
     *         reason: ?string,
     *         reason_label: ?string,
     *         notes: ?string,
     *         changed_at: string,
     *         changed_by_name: ?string,
     *         duration_full_seconds: ?int,
     *         duration_full_label: ?string,
     *         duration_full_ongoing: bool
     *     }>,
     *     instructors: Collection<int, array{id: int, name: string}>,
     *     generated_at: string
     * }
     */
    public function __invoke(
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?int $instructorId = null,
        ?string $status = null,
    ): array {
        $now = CarbonImmutable::now();

        // Latest log ID per instructor so we know which 'full' log is currently ongoing.
        $latestLogIdsByInstructor = InstructorAvailabilityStatusLog::query()
            ->selectRaw('instructor_id, MAX(id) as latest_id')
            ->groupBy('instructor_id')
            ->pluck('latest_id', 'instructor_id');

        $logs = InstructorAvailabilityStatusLog::query()
            ->with(['instructor.user', 'instructor.locations', 'changedBy'])
            ->when($dateFrom !== null && $dateFrom !== '', function (Builder $query) use ($dateFrom): void {
                $query->where('changed_at', '>=', CarbonImmutable::parse($dateFrom, 'Europe/London')->startOfDay()->utc());
            })
            ->when($dateTo !== null && $dateTo !== '', function (Builder $query) use ($dateTo): void {
                $query->where('changed_at', '<=', CarbonImmutable::parse($dateTo, 'Europe/London')->endOfDay()->utc());
            })
            ->when($instructorId !== null, function (Builder $query) use ($instructorId): void {
                $query->where('instructor_id', $instructorId);
            })
            ->when($status !== null && in_array($status, InstructorAvailabilityStatus::values(), true), function (Builder $query) use ($status): void {
                $query->where('new_status', $status);
            })
            ->orderByDesc('changed_at')
            ->orderByDesc('id')
            ->get();

        $rows = $logs->map(function (InstructorAvailabilityStatusLog $log) use ($latestLogIdsByInstructor, $now): array {
            $instructor = $log->instructor;
            $isLatestForInstructor = (int) ($latestLogIdsByInstructor[$log->instructor_id] ?? 0) === (int) $log->id;
            $isOngoingFull = $isLatestForInstructor
                && $log->new_status === InstructorAvailabilityStatus::Full
                && $instructor?->isMarkedFull() === true;

            $durationSeconds = $log->duration_full_seconds;
            if ($isOngoingFull && $log->changed_at !== null) {
                $durationSeconds = max(0, (int) $log->changed_at->diffInSeconds($now));
            }

            $durationLabel = $durationSeconds !== null
                ? self::formatDuration($durationSeconds).($isOngoingFull ? ' (ongoing)' : '')
                : null;

            return [
                'id' => $log->id,
                'instructor_id' => $log->instructor_id,
                'instructor_name' => $instructor?->user?->name ?? "Instructor #{$log->instructor_id}",
                'postcode' => $instructor?->postcode,
                'operating_area' => self::formatOperatingArea($instructor),
                'previous_status' => $log->previous_status->value,
                'previous_status_label' => $log->previous_status->label(),
                'new_status' => $log->new_status->value,
                'new_status_label' => $log->new_status->label(),
                'reason' => $log->reason?->value,
                'reason_label' => $log->reason?->label(),
                'notes' => $log->notes,
                'changed_at' => $log->changed_at->toIso8601String(),
                'changed_by_name' => $log->changedBy?->name,
                'duration_full_seconds' => $durationSeconds,
                'duration_full_label' => $durationLabel,
                'duration_full_ongoing' => $isOngoingFull,
            ];
        });

        $instructors = Instructor::query()
            ->where(function ($q): void {
                $q->where('status', '!=', InstructorStatus::Archived->value)
                    ->orWhereHas('availabilityStatusLogs');
            })
            ->with('user:id,name')
            ->get()
            ->map(fn (Instructor $instructor): array => [
                'id' => $instructor->id,
                'name' => $instructor->user?->name ?? "Instructor #{$instructor->id}",
            ])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        return [
            'rows' => $rows,
            'instructors' => $instructors,
            'generated_at' => $now->toIso8601String(),
        ];
    }

    public static function formatOperatingArea(?Instructor $instructor): string
    {
        if (! $instructor) {
            return '';
        }

        $postcode = trim((string) ($instructor->postcode ?? ''));
        $sectors = $instructor->locations
            ->pluck('postcode_sector')
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        if ($postcode !== '' && $sectors !== []) {
            $preview = count($sectors) > 5
                ? implode(', ', array_slice($sectors, 0, 5)).' +'.(count($sectors) - 5).' more'
                : implode(', ', $sectors);

            return "{$postcode} ({$preview})";
        }

        if ($postcode !== '') {
            return $postcode;
        }

        if ($sectors !== []) {
            return count($sectors) > 5
                ? implode(', ', array_slice($sectors, 0, 5)).' +'.(count($sectors) - 5).' more'
                : implode(', ', $sectors);
        }

        return '';
    }

    public static function formatDuration(int $seconds): string
    {
        if ($seconds < 60) {
            return '< 1m';
        }

        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        $parts = [];
        if ($days > 0) {
            $parts[] = "{$days}d";
        }
        if ($hours > 0) {
            $parts[] = "{$hours}h";
        }
        if ($days === 0 && $minutes > 0) {
            $parts[] = "{$minutes}m";
        }

        return implode(' ', $parts) ?: '< 1m';
    }
}
