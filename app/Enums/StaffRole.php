<?php

namespace App\Enums;

/**
 * Roles of company staff. The "customer" role is intentionally absent:
 * customer accounts are created from the Customers module.
 */
enum StaffRole: string
{
    case Admin = 'admin';
    case SalesManager = 'sales_manager';
    case SalesEmployee = 'sales_employee';

    /** Text shown to users. */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::SalesManager => 'Sales manager',
            self::SalesEmployee => 'Sales employee',
        };
    }

    /** Options array ready for a dropdown: ['admin' => 'Admin', ...]. */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn(self $case) => [$case->value => $case->label()])
            ->all();
    }
}
