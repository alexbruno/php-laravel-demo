<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

trait ResolvesPerPage
{
    protected function perPage(Request $request, int $default = 15, int $max = 100): int
    {
        return min($max, max(1, $request->integer('per_page', $default)));
    }
}
