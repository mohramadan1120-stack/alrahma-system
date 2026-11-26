<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * A key/value system setting editable by the admin (e.g. commission rates).
 */
#[Fillable(['setting_key', 'value'])]
class Setting extends Model
{
    use HasUuids;

    /**
     * Read a setting; returns $default when the key does not exist.
     */
    public static function read(string $key, ?string $default = null): ?string
    {
        return static::where('setting_key', $key)->value('value') ?? $default;
    }

    /**
     * Create or update a setting.
     */
    public static function write(string $key, string $value): void
    {
        static::updateOrCreate(['setting_key' => $key], ['value' => $value]);
    }
}
