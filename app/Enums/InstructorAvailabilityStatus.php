<?php

declare(strict_types=1);

namespace App\Enums;

enum InstructorAvailabilityStatus: string
{
    case Available = 'available';
    case Full = 'full';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Available',
            self::Full => 'Full',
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
