<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Rental prices are never converted between periods: a monthly and a yearly
 * price are not directly comparable, so they are only compared within the same period.
 */
enum RentPeriod: string implements HasLabel
{
    case Monthly = 'monthly';
    case Yearly = 'yearly';

    public function getLabel(): string
    {
        return match ($this) {
            self::Monthly => 'Per bulan',
            self::Yearly => 'Per tahun',
        };
    }
}
