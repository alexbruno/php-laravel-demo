<?php

namespace App\Http\Requests\Concerns;

trait MergesIdempotencyKey
{
    protected function prepareForValidation(): void
    {
        $key = $this->header('Idempotency-Key');

        if (is_string($key) && $key !== '') {
            $this->merge(['idempotency_key' => $key]);
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function idempotencyRules(): array
    {
        return [
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ];
    }
}
