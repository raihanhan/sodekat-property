<?php

namespace App\Filament\Resources\PropertyContacts\Pages;

use App\Filament\Resources\PropertyContacts\PropertyContactResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePropertyContacts extends ManageRecords
{
    protected static string $resource = PropertyContactResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
