<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the public evaluation form.
 * Anyone holding the secret link may answer, so no login-based authorization applies.
 */
class EvaluationSubmitRequest extends FormRequest
{
    /**
     * The secret token in the URL is the authorization.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
