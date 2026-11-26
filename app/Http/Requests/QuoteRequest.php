<?php

namespace App\Http\Requests;

use App\Models\SavedQuote;
use Illuminate\Support\Arr;

/**
 * Validates and authorizes the new-quote form.
 * Same fields as a booking, minus the notes, so it reuses BookingRequest.
 */
class QuoteRequest extends BookingRequest
{
    /**
     * Ask SavedQuotePolicy whether the user may make quotes.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', SavedQuote::class);
    }

    /**
     * The booking rules without "notes".
     */
    public function rules(): array
    {
        return Arr::except(parent::rules(), 'notes');
    }
}
