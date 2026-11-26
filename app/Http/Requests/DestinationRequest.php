<?php

namespace App\Http\Requests;

use App\Models\Destination;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DestinationRequest extends FormRequest
{

    public function authorize(): bool
    {
        // Null when creating, a Destination model when editing
        $destination = $this->route('destination');

        return $destination
            ? $this->user()->can('update', $destination)
            : $this->user()->can('create', Destination::class);
    }


    //   Validation rules for each submitted field.

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                // Names must be unique, except for the record being edited
                Rule::unique('destinations', 'name')->ignore($this->route('destination')),
            ],
            'name_ar' => ['required', 'string', 'max:255'],
            // The scenario only offers one-week or two-week trips
            'duration_weeks' => ['required', 'integer', 'in:1,2'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
        ];
    }


    //  Human-friendly field names used inside error messages.

    public function attributes(): array
    {
        return [
            'name' => 'English name',
            'name_ar' => 'Arabic name',
            'duration_weeks' => 'duration',
        ];
    }


    //  Runs before validation. An unchecked checkbox is not sent by the browser,
    //  so we convert its absence into an explicit false.

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }
}
