<?php

namespace App\Http\Requests;

use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates and authorizes the settings form.
 * The field names are the setting keys themselves, so the controller can save them in a loop.
 */
class SettingRequest extends FormRequest
{
    /**
     * Ask SettingPolicy whether the user may change settings.
     */
    public function authorize(): bool
    {
        return $this->user()->can('manage', Setting::class);
    }

    /**
     * Commission rates are percentages.
     */
    public function rules(): array
    {
        return [
            'commission_trip_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'commission_extras_rate' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }

    /**
     * Human-friendly field names used inside error messages.
     */
    public function attributes(): array
    {
        return [
            'commission_trip_rate' => 'trip commission rate',
            'commission_extras_rate' => 'extras commission rate',
        ];
    }
}
