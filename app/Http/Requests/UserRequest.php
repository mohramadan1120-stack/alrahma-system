<?php

namespace App\Http\Requests;

use App\Enums\StaffRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates and authorizes the add/edit staff account form.
 */
class UserRequest extends FormRequest
{
    /**
     * Ask UserPolicy whether the user may submit this form.
     */
    public function authorize(): bool
    {
        // Null when adding, a User model when editing
        $target = $this->route('user');

        return $target
            ? $this->user()->can('update', $target)
            : $this->user()->can('create', User::class);
    }

    /**
     * Validation rules for each submitted field.
     */
    public function rules(): array
    {
        $target = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($target)],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9\s\-]{6,20}$/'],
            'role' => ['required', Rule::enum(StaffRole::class)],
            'is_active' => ['boolean'],
            // Required for a new account; when editing, blank means "keep the current password"
            'password' => [$target ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * Custom error messages for rules that need more context.
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid phone number (digits, spaces, dashes, optional leading +).',
        ];
    }

    /**
     * An unchecked checkbox is not sent by the browser, so make it an explicit false.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }
}
