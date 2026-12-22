<?php

use App\Support\Money;

it('formats integer cents as a decimal string', function (int $cents, string $expected) {
    expect(Money::toDecimal($cents))->toBe($expected);
})->with([
    'zero' => [0, '0.00'],
    'cents only' => [5, '0.05'],
    'exact unit' => [100, '1.00'],
    'two digits' => [1234, '12.34'],
    'negative' => [-5050, '-50.50'],
]);
