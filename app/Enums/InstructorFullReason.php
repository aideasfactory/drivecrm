<?php

declare(strict_types=1);

namespace App\Enums;

enum InstructorFullReason: string
{
    case Full = 'full';
    case OnABreak = 'on_a_break';
    case OnHoliday = 'on_holiday';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Full => 'Full',
            self::OnABreak => 'On a break',
            self::OnHoliday => 'On holiday',
            self::Other => 'Other',
        };
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $case) => ['value' => $case->value, 'label' => $case->label()],
            self::cases(),
        );
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
