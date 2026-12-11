<?php

declare(strict_types=1);

namespace App\Services;

use App\Actions\Dashboard\GetDashboardDateRangeMetricsAction;
use App\Actions\Dashboard\GetDashboardMetricsAction;
use Carbon\CarbonImmutable;

class DashboardService extends BaseService
{
    /**
     * Dashboard metrics are cached for 5 minutes — they are aggregate-heavy
     * but should still feel reasonably fresh.
     */
    protected int $cacheTtl = 300;

    public function __construct(
        protected GetDashboardMetricsAction $getDashboardMetrics,
        protected GetDashboardDateRangeMetricsAction $getDashboardDateRangeMetrics,
    ) {}

    public function getMetrics(): array
    {
        return $this->remember(
            $this->cacheKey('dashboard', 'global', 'metrics'),
            fn () => ($this->getDashboardMetrics)()
        );
    }

    /**
     * Date-range volume and revenue metrics, cached per date window.
     */
    public function getDateRangeMetrics(CarbonImmutable $start, CarbonImmutable $end): array
    {
        return $this->remember(
            $this->cacheKey('dashboard', 'range-metrics', "{$start->toDateString()}:{$end->toDateString()}"),
            fn () => ($this->getDashboardDateRangeMetrics)($start, $end)
        );
    }
}
