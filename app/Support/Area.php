<?php

namespace App\Support;

final class Area
{
    /**
     * Format square metres with an Indonesian decimal comma, e.g. "120,5 m²".
     *
     * @param  numeric-string|int|float|null  $squareMetres
     */
    public static function format(string|int|float|null $squareMetres): ?string
    {
        if ($squareMetres === null) {
            return null;
        }

        $value = (float) $squareMetres;
        $decimals = fmod($value, 1.0) === 0.0 ? 0 : 2;
        $formatted = number_format($value, $decimals, ',', '.');

        if ($decimals > 0) {
            $formatted = rtrim(rtrim($formatted, '0'), ',');
        }

        return "{$formatted} m²";
    }
}
