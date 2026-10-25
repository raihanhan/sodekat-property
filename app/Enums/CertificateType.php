<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CertificateType: string implements HasLabel
{
    case Shm = 'shm';
    case Hgb = 'hgb';
    case HakPakai = 'hak_pakai';
    case ShmSarusun = 'shm_sarusun';
    case Girik = 'girik';
    case Ppjb = 'ppjb';
    case Ajb = 'ajb';
    case Other = 'lainnya';

    public function getLabel(): string
    {
        return match ($this) {
            self::Shm => 'SHM (Sertifikat Hak Milik)',
            self::Hgb => 'HGB (Hak Guna Bangunan)',
            self::HakPakai => 'Hak Pakai',
            self::ShmSarusun => 'SHM Sarusun (Strata Title)',
            self::Girik => 'Girik',
            self::Ppjb => 'PPJB',
            self::Ajb => 'AJB',
            self::Other => 'Lainnya',
        };
    }
}
