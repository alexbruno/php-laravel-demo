<?php

namespace App\Http\Requests\Api\V1;

use App\Http\Requests\Concerns\MergesIdempotencyKey;
use Illuminate\Foundation\Http\FormRequest;

class WithdrawalRequest extends FormRequest
{
    use MergesIdempotencyKey;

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
            'amount_cents' => ['required', 'integer', 'min:1', 'max:10000000000'],
            'description' => ['nullable', 'string', 'max:140'],
            ...$this->idempotencyRules(),
        ];
    }
}
