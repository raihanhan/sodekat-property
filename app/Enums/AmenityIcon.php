<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Whitelisted lucide-react icon names (kebab-case) that admins may assign to amenities.
 */
enum AmenityIcon: string implements HasLabel
{
    case Waves = 'waves';
    case Trees = 'trees';
    case ShieldCheck = 'shield-check';
    case Cctv = 'cctv';
    case Car = 'car';
    case Snowflake = 'snowflake';
    case Utensils = 'utensils';
    case Dumbbell = 'dumbbell';
    case Route = 'route';
    case Zap = 'zap';
    case Droplets = 'droplets';
    case Wifi = 'wifi';
    case School = 'school';
    case ShoppingCart = 'shopping-cart';
    case Hospital = 'hospital';
    case Sofa = 'sofa';

    public function getLabel(): string
    {
        return match ($this) {
            self::Waves => 'Kolam / air',
            self::Trees => 'Taman / pepohonan',
            self::ShieldCheck => 'Keamanan',
            self::Cctv => 'CCTV',
            self::Car => 'Kendaraan / parkir',
            self::Snowflake => 'Pendingin ruangan',
            self::Utensils => 'Dapur',
            self::Dumbbell => 'Kebugaran',
            self::Route => 'Akses jalan',
            self::Zap => 'Listrik',
            self::Droplets => 'Air bersih',
            self::Wifi => 'Internet',
            self::School => 'Sekolah',
            self::ShoppingCart => 'Belanja',
            self::Hospital => 'Kesehatan',
            self::Sofa => 'Furnitur',
        };
    }
}
