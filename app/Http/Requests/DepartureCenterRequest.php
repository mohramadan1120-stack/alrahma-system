<?php

namespace App\Http\Requests;

use App\Models\DepartureCenter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;


//   Validates and authorizes the create/edit departure center form.
//   Serves both actions, exactly like DestinationRequest.

class DepartureCenterRequest extends FormRequest
{

    //   Ask DepartureCenterPolicy whether the user may submit this form.

    public function authorize(): bool
    {
        // Null when creating, a DepartureCenter model when editing.
        // The route parameter is "departure_center" (hyphens become underscores).
        $center = $this->route('departure_center');

        return $center
            ? $this->user()->can('update', $center)
            : $this->user()->can('create', DepartureCenter::class);
    }


    //   Validation rules for each submitted field.

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                // Unique, except for the record being edited
                Rule::unique('departure_centers', 'name')->ignore($this->route('departure_center')),
            ],
            'city' => ['required', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ];
    }


    //   Human-friendly field names used inside error messages.

    public function attributes(): array
    {
        return [
            'name' => 'center name',
        ];
    }

    //   An unchecked checkbox is not sent by the browser, so make it an explicit false.
    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }
}
