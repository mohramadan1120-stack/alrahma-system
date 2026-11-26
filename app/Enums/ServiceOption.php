<?php

namespace App\Enums;

/**
 * Optional paid services that can be priced per trip.
 *
 * Transport (land/air) and room (single/double) are mutually exclusive choices
 * inside a booking; breakfast is an on/off extra. The values match the
 * "service_option" column of the service_prices table.
 */
enum ServiceOption: string
{
    case Land = 'land';
    case Air = 'air';
    case Single = 'single';
    case Double = 'double';
    case Breakfast = 'breakfast';

    /** Text shown to users. */
    public function label(): string
    {
        return match ($this) {
            self::Land => 'Land transport',
            self::Air => 'Air transport',
            self::Single => 'Single room',
            self::Double => 'Double room',
            self::Breakfast => 'Breakfast',
        };
    }

    /** Name of the form field that holds this service's price (e.g. "price_air"). */
    public function field(): string
    {
        return 'price_' . $this->value;
    }

    /** The cases a booking may choose between for transport. */
    public static function transports(): array
    {
        return [self::Land, self::Air];
    }

    /** The cases a booking may choose between for the room. */
    public static function rooms(): array
    {
        return [self::Single, self::Double];
    }

    /** Transport choices ready for a dropdown. */
    public static function transportOptions(): array
    {
        return self::optionsOf(self::transports());
    }

    /** Room choices ready for a dropdown. */
    public static function roomOptions(): array
    {
        return self::optionsOf(self::rooms());
    }

    /** Turns a list of cases into [value => label]. */
    private static function optionsOf(array $cases): array
    {
        return collect($cases)
            ->mapWithKeys(fn(self $case) => [$case->value => $case->label()])
            ->all();
    }
}
