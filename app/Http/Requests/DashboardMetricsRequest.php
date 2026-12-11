<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

class DashboardMetricsRequest extends FormRequest
{
    public const PRESET_TODAY = 'today';

    public const PRESET_LAST_7_DAYS = 'last_7_days';

    public const PRESET_THIS_MONTH = 'this_month';

    public const PRESET_LAST_MONTH = 'last_month';

    public const PRESET_CUSTOM = 'custom';

    /**
     * @var list<string>
     */
    private const PRESETS = [
        self::PRESET_TODAY,
        self::PRESET_LAST_7_DAYS,
        self::PRESET_THIS_MONTH,
        self::PRESET_LAST_MONTH,
        self::PRESET_CUSTOM,
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $preset = $this->query('preset');
        $dateFrom = $this->filled('date_from') ? trim((string) $this->query('date_from')) : null;
        $dateTo = $this->filled('date_to') ? trim((string) $this->query('date_to')) : null;

        if (! is_string($preset) || ! in_array($preset, self::PRESETS, true)) {
            $preset = ($dateFrom !== null && $dateTo !== null)
                ? self::PRESET_CUSTOM
                : self::PRESET_THIS_MONTH;
        }

        $this->merge([
            'preset' => $preset,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'preset' => ['required', 'in:'.implode(',', self::PRESETS)],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'preset.in' => 'The selected date range preset is invalid.',
            'date_from.date_format' => 'The start date must be a valid date.',
            'date_to.date_format' => 'The end date must be a valid date.',
            'date_to.after_or_equal' => 'The end date must be on or after the start date.',
        ];
    }

    /**
     * Resolve the validated preset and date bounds into inclusive Carbon timestamps.
     *
     * @return array{preset: string, date_from: string, date_to: string, start: CarbonImmutable, end: CarbonImmutable}
     */
    public function resolvedRange(): array
    {
        $validated = $this->validated();
        $now = CarbonImmutable::now();
        $preset = (string) ($validated['preset'] ?? self::PRESET_THIS_MONTH);

        if ($preset === self::PRESET_CUSTOM) {
            $rawFrom = $validated['date_from'] ?? null;
            $rawTo = $validated['date_to'] ?? null;

            if ($rawFrom !== null && $rawTo !== null) {
                $start = CarbonImmutable::createFromFormat('Y-m-d', $rawFrom)->startOfDay();
                $end = CarbonImmutable::createFromFormat('Y-m-d', $rawTo)->endOfDay();

                return [
                    'preset' => self::PRESET_CUSTOM,
                    'date_from' => $start->toDateString(),
                    'date_to' => $end->toDateString(),
                    'start' => $start,
                    'end' => $end,
                ];
            }

            $preset = self::PRESET_THIS_MONTH;
        }

        [$start, $end] = match ($preset) {
            self::PRESET_TODAY => [$now->startOfDay(), $now->endOfDay()],
            self::PRESET_LAST_7_DAYS => [$now->subDays(6)->startOfDay(), $now->endOfDay()],
            self::PRESET_LAST_MONTH => [
                $now->subMonthNoOverflow()->startOfMonth()->startOfDay(),
                $now->subMonthNoOverflow()->endOfMonth()->endOfDay(),
            ],
            default => [$now->startOfMonth()->startOfDay(), $now->endOfMonth()->endOfDay()],
        };

        return [
            'preset' => $preset,
            'date_from' => $start->toDateString(),
            'date_to' => $end->toDateString(),
            'start' => $start,
            'end' => $end,
        ];
    }
}
