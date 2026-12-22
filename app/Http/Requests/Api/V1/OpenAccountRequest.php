<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class OpenAccountRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'credit_limit_cents' => ['sometimes', 'integer', 'min:0', 'max:10000000000'],
            'initial_deposit_cents' => ['sometimes', 'integer', 'min:0', 'max:10000000000'],
            'currency' => ['sometimes', 'string', 'size:3'],
        ];
    }
}
