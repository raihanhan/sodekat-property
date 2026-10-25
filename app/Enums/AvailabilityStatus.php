<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AvailabilityStatus: string implements HasColor, HasLabel
{
    case Available = 'available';
    case Sold = 'sold';
    case Rented = 'rented';

    public function getLabel(): string
    {
        return match ($this) {
            self::Available => 'Tersedia',
            self::Sold => 'Terjual',
            self::Rented => 'Tersewa',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::Sold => 'danger',
            self::Rented => 'info',
        };
    }

    /**
     * Whether this availability is valid for the given transaction type.
     */
    public function allowsTransaction(TransactionType $type): bool
    {
        return match ($this) {
            self::Available => true,
            self::Sold => $type === TransactionType::Sale,
            self::Rented => $type === TransactionType::Rent,
        };
    }
}
