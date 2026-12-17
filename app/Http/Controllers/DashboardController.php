<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\DashboardMetricsRequest;
use App\Services\DashboardService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardService $dashboardService
    ) {}

    public function index(DashboardMetricsRequest $request): Response
    {
        $range = $request->resolvedRange();

        return Inertia::render('Dashboard', [
            'metrics' => fn () => $this->dashboardService->getMetrics(),
            'dateRange' => [
                'preset' => $range['preset'],
                'date_from' => $range['date_from'],
                'date_to' => $range['date_to'],
            ],
            'rangeMetrics' => $this->dashboardService->getDateRangeMetrics($range['start'], $range['end']),
        ]);
    }
}
