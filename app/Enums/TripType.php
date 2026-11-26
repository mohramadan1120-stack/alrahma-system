<?php

namespace App\Enums;

/**
 * Service class of a trip, as described in the scenario.
 */
enum TripType: string
{
    case Standard = 'standard';
    case Business = 'business';

    //  Text shown to users.
    public function label(): string
    {
        return match ($this) {
            self::Standard => 'Standard',
            self::Business => 'Business',
        };
    }


    //   Options array ready for a dropdown: ['standard' => 'Standard', ...].

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn(self $case) => [$case->value => $case->label()])
            ->all();
    }
}
