<?php

namespace App\Support;

use App\Enums\RentPeriod;

final class Rupiah
{
    /**
     * Format whole rupiah with Indonesian separators, e.g. "Rp 1.500.000".
     */
    public static function format(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    /**
     * Format a listing price, appending the rental period when there is one, e.g. "Rp 4.500.000 / bulan".
     */
    public static function formatPrice(int $amount, ?RentPeriod $period): string
    {
        return match ($period) {
            null => self::format($amount),
            RentPeriod::Monthly => self::format($amount).' / bulan',
            RentPeriod::Yearly => self::format($amount).' / tahun',
        };
    }
}
