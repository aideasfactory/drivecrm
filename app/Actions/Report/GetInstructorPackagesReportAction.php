<?php

declare(strict_types=1);

namespace App\Actions\Report;

use App\Enums\PaymentMode;
use App\Models\Package;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class GetInstructorPackagesReportAction
{
    /**
     * Allowed sort columns for the report table and CSV export.
     *
     * @var list<string>
     */
    public const SORTABLE_COLUMNS = [
        'instructor_name',
        'package_name',
        'type',
        'lessons_count',
        'total_hours',
        'total_price_pence',
        'lesson_price_pence',
        'hourly_rate_pence',
        'status_label',
    ];

    /**
     * Build a read-only report listing every instructor's packages (including
     * hidden and inactive packages), one row per package.
     *
     * Excludes the internal £0 "Imported lessons" placeholder packages created
     * solely to hold imported orders (matching GetInstructorPackagesAction).
     *
     * @return array{
     *     rows: Collection<int, array{
     *         package_id: int,
     *         instructor_id: int,
     *         instructor_name: string,
     *         instructor_status: ?string,
     *         package_name: string,
     *         is_one_off: bool,
     *         type: string,
     *         lessons_count: int,
     *         total_hours: int,
     *         total_price_pence: int,
     *         lesson_price_pence: int,
     *         hourly_rate_pence: int,
     *         active: bool,
     *         visible_to_pupils: bool,
     *         status: string,
     *         status_label: string
     *     }>,
     *     summary: array{
     *         total_packages: int,
     *         active_count: int,
     *         hidden_count: int,
     *         inactive_count: int,
     *         instructors_count: int
     *     },
     *     lesson_hours: int,
     *     generated_at: string
     * }
     */
    public function __invoke(?string $search = null, ?string $sort = null, ?string $direction = null): array
    {
        $lessonHours = (int) config('fees.lesson_hours', 2);

        $allRows = Package::query()
            ->whereNotNull('instructor_id')
            ->whereDoesntHave('orders', fn ($orders) => $orders->where('payment_mode', PaymentMode::IMPORTED))
            ->with(['instructor:id,user_id,status', 'instructor.user:id,name'])
            ->get()
            ->map(fn (Package $package): array => $this->row($package, $lessonHours));

        $summary = [
            'total_packages' => $allRows->count(),
            'active_count' => $allRows->where('status', 'active')->count(),
            'hidden_count' => $allRows->where('status', 'hidden')->count(),
            'inactive_count' => $allRows->where('status', 'inactive')->count(),
            'instructors_count' => $allRows->pluck('instructor_id')->unique()->count(),
        ];

        $rows = $allRows;

        $term = trim((string) $search);
        if ($term !== '') {
            $needle = mb_strtolower($term);
            $rows = $rows->filter(function (array $row) use ($needle): bool {
                return str_contains(mb_strtolower($row['instructor_name']), $needle)
                    || str_contains(mb_strtolower($row['package_name']), $needle)
                    || str_contains(mb_strtolower($row['type']), $needle)
                    || str_contains(mb_strtolower($row['status_label']), $needle);
            });
        }

        $rows = $this->sortRows($rows, $sort, $direction)->values();

        return [
            'rows' => $rows,
            'summary' => $summary,
            'lesson_hours' => $lessonHours,
            'generated_at' => CarbonImmutable::now()->toIso8601String(),
        ];
    }

    /**
     * @return array{
     *     package_id: int,
     *     instructor_id: int,
     *     instructor_name: string,
     *     instructor_status: ?string,
     *     package_name: string,
     *     is_one_off: bool,
     *     type: string,
     *     lessons_count: int,
     *     total_hours: int,
     *     total_price_pence: int,
     *     lesson_price_pence: int,
     *     hourly_rate_pence: int,
     *     active: bool,
     *     visible_to_pupils: bool,
     *     status: string,
     *     status_label: string
     * }
     */
    protected function row(Package $package, int $lessonHours): array
    {
        $lessonsCount = (int) $package->lessons_count;
        $totalHours = $lessonsCount * $lessonHours;
        $totalPricePence = (int) $package->total_price_pence;
        $lessonPricePence = $package->lesson_price_pence !== null
            ? (int) $package->lesson_price_pence
            : ($lessonsCount > 0 ? (int) floor($totalPricePence / $lessonsCount) : 0);
        $hourlyRatePence = $totalHours > 0
            ? (int) round($totalPricePence / $totalHours)
            : 0;

        $active = (bool) $package->active;
        $visibleToPupils = $package->isVisibleToPupils();

        if (! $active) {
            $status = 'inactive';
            $statusLabel = 'Inactive';
        } elseif (! $visibleToPupils) {
            $status = 'hidden';
            $statusLabel = 'Hidden from pupils';
        } else {
            $status = 'active';
            $statusLabel = 'Active';
        }

        return [
            'package_id' => (int) $package->id,
            'instructor_id' => (int) $package->instructor_id,
            'instructor_name' => $package->instructor?->user?->name ?? "Instructor #{$package->instructor_id}",
            'instructor_status' => $package->instructor?->status,
            'package_name' => (string) $package->name,
            'is_one_off' => (bool) $package->is_one_off,
            'type' => $package->is_one_off ? 'One-off' : 'Standard',
            'lessons_count' => $lessonsCount,
            'total_hours' => $totalHours,
            'total_price_pence' => $totalPricePence,
            'lesson_price_pence' => $lessonPricePence,
            'hourly_rate_pence' => $hourlyRatePence,
            'active' => $active,
            'visible_to_pupils' => $visibleToPupils,
            'status' => $status,
            'status_label' => $statusLabel,
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return Collection<int, array<string, mixed>>
     */
    protected function sortRows(Collection $rows, ?string $sort, ?string $direction): Collection
    {
        $column = in_array($sort, self::SORTABLE_COLUMNS, true) ? $sort : 'instructor_name';
        $dir = $direction === 'desc' ? 'desc' : 'asc';

        $criteria = [
            [$column, $dir],
        ];

        if ($column !== 'instructor_name') {
            $criteria[] = ['instructor_name', 'asc'];
        }
        if ($column !== 'package_name') {
            $criteria[] = ['package_name', 'asc'];
        }
        $criteria[] = ['package_id', 'asc'];

        return $rows->sortBy($criteria, SORT_NATURAL | SORT_FLAG_CASE);
    }
}
