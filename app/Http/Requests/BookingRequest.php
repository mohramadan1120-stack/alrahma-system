<?php

namespace App\Http\Requests;

use App\Enums\ServiceOption;
use App\Models\Booking;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates and authorizes the new-booking form.
 *
 * Prices, number, status and creator are NOT accepted from the form:
 * BookingService calculates and sets them.
 */
class BookingRequest extends FormRequest
{
    /**
     * Ask BookingPolicy whether the user may create bookings.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Booking::class);
    }

    /**
     * Validation rules for each submitted field.
     * Rules that depend on the database (free seats, trip status) live in BookingService.
     */
    public function rules(): array
    {
        return [
            'trip_id' => ['required', 'uuid', 'exists:trips,id'],
            'customer_id' => ['required', 'uuid', 'exists:customers,id'],
            'seats' => ['required', 'integer', 'min:1', 'max:50'],
            'transport_type' => ['required', Rule::enum(ServiceOption::class)->only(ServiceOption::transports())],
            'room_type' => ['required', Rule::enum(ServiceOption::class)->only(ServiceOption::rooms())],
            'with_breakfast' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Human-friendly field names used inside error messages.
     */
    public function attributes(): array
    {
        return [
            'trip_id' => 'trip',
            'customer_id' => 'customer',
            'transport_type' => 'transport',
            'room_type' => 'room',
        ];
    }

    /**
     * An unchecked checkbox is not sent by the browser, so make it an explicit false.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['with_breakfast' => $this->boolean('with_breakfast')]);
    }
}
