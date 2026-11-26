<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates and authorizes the record-payment form.
 *
 * Whether the amount fits the booking's remaining balance depends on the database,
 * so PaymentService checks it (inside a lock).
 */
class PaymentRequest extends FormRequest
{
    /**
     * Ask PaymentPolicy whether the user may record payments.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Payment::class);
    }

    /**
     * Validation rules for each submitted field.
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0.01', 'max:1000000'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            // A payment cannot be dated in the future
            'paid_at' => ['nullable', 'date', 'before_or_equal:now'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Human-friendly field names used inside error messages.
     */
    public function attributes(): array
    {
        return [
            'paid_at' => 'payment date',
        ];
    }
}
