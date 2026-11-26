<?php

namespace App\Http\Requests;

use App\Enums\ServiceOption;
use App\Enums\TripType;
use App\Models\Trip;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates and authorizes the open/edit trip form.
 *
 * Deliberately NOT accepted from the form: code, end date, status and creator.
 * Those are decided by TripService, so users cannot tamper with them.
 */
class TripRequest extends FormRequest
{

     // Ask TripPolicy whether the user may submit this form.
  
    public function authorize(): bool
    {
        // Null when opening a new trip, a Trip model when editing
        $trip = $this->route('trip');

        return $trip
            ? $this->user()->can('update', $trip)
            : $this->user()->can('create', Trip::class);
    }

    
     // Validation rules for each submitted field.
    
    public function rules(): array
    {
        /** @var Trip|null $trip */
        $trip = $this->route('trip');

        // Capacity can never drop below the seats that are already booked
        $minCapacity = max(1, $trip?->bookedSeats() ?? 1);

        $rules = [
            'destination_id' => ['required', 'uuid', 'exists:destinations,id'],
            'departure_center_id' => ['required', 'uuid', 'exists:departure_centers,id'],
            'type' => ['required', Rule::enum(TripType::class)],
            // New trips must start today or later; existing trips may keep a past date
            'start_date' => $trip
                ? ['required', 'date']
                : ['required', 'date', 'after_or_equal:today'],
            'capacity' => ['required', 'integer', 'min:' . $minCapacity, 'max:500'],
            'base_price' => ['required', 'numeric', 'min:0', 'max:1000000'],
        ];

        // One price field per optional service (price_land, price_air, ...)
        foreach (ServiceOption::cases() as $option) {
            $rules[$option->field()] = ['required', 'numeric', 'min:0', 'max:1000000'];
        }

        return $rules;
    }


    // Human-friendly field names used inside error messages.

    public function attributes(): array
    {
        $names = [
            'destination_id' => 'destination',
            'departure_center_id' => 'departure center',
            'start_date' => 'start date',
            'base_price' => 'seat price',
        ];

        foreach (ServiceOption::cases() as $option) {
            $names[$option->field()] = strtolower($option->label()) . ' price';
        }

        return $names;
    }

     // Custom error messages for rules that need more context.
    
    public function messages(): array
    {
        return [
            'capacity.min' => 'Capacity cannot be lower than :min (the seats already booked, or 1).',
        ];
    }
}
