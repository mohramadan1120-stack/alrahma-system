<?php

namespace App\Http\Requests;

use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates and authorizes the add/edit customer form.
 *
 * The account fields (create_account, password) only exist when ADDING a customer.
 * When editing, the email of a customer who has an account is owned by that account.
 */
class CustomerRequest extends FormRequest
{
    
     // Ask CustomerPolicy whether the user may submit this form.
     
    public function authorize(): bool
    {
        // Null when adding, a Customer model when editing
        $customer = $this->route('customer');

        return $customer
            ? $this->user()->can('update', $customer)
            : $this->user()->can('create', Customer::class);
    }

    
     // Validation rules for each submitted field.
     
    public function rules(): array
    {
        $creating = $this->route('customer') === null;
        $wantsAccount = $creating && $this->boolean('create_account');

        $emailRules = ['nullable', 'email', 'max:255'];

        $rules = [
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9\s\-]{6,20}$/'],
            'address' => ['nullable', 'string', 'max:255'],
        ];

        if ($creating) {
            // An account needs an email to log in with, and it must not belong to another user
            if ($wantsAccount) {
                $emailRules[] = 'required';
                $emailRules[] = Rule::unique('users', 'email');
            }

            $rules['create_account'] = ['boolean'];
            $rules['password'] = [
                Rule::requiredIf($wantsAccount),
                'nullable',
                'string',
                'min:8',
                'confirmed',
            ];
        }

        $rules['email'] = $emailRules;

        return $rules;
    }

    
     // Human-friendly field names used inside error messages.
     
    public function attributes(): array
    {
        return [
            'full_name' => 'full name',
        ];
    }

    
     // Custom error messages for rules that need more context.
     
    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid phone number (digits, spaces, dashes, optional leading +).',
            'email.required' => 'An email address is required to create a login account.',
        ];
    }

    // An unchecked checkbox is not sent by the browser, so make it an explicit false.
     
    protected function prepareForValidation(): void
    {
        if ($this->route('customer') === null) {
            $this->merge(['create_account' => $this->boolean('create_account')]);
        }
    }
}
