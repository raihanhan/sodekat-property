<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum InquirySource: string implements HasLabel
{
    case Property = 'property';
    case Contact = 'contact';

    public function getLabel(): string
    {
        return match ($this) {
            self::Property => 'Halaman properti',
            self::Contact => 'Halaman kontak',
        };
    }
}
