<?php

namespace App\Support;

final class Money
{
    /**
     * Convert an integer amount in cents into a decimal string, without floats.
     */
    public static function toDecimal(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absolute = abs($cents);

        return sprintf('%s%d.%02d', $sign, intdiv($absolute, 100), $absolute % 100);
    }
}
