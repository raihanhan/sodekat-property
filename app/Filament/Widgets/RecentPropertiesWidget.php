<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Properties\PropertyResource;
use App\Models\Property;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentPropertiesWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Listing terbaru diperbarui')
            ->query(Property::query()->with('location')->latest('updated_at')->limit(5))
            ->paginated(false)
            ->recordUrl(fn (Property $record): string => PropertyResource::getUrl('edit', ['record' => $record]))
            ->columns([
                TextColumn::make('title')->label('Judul')->limit(60),
                TextColumn::make('location.name')->label('Lokasi'),
                TextColumn::make('publication_status')->label('Publikasi')->badge(),
                TextColumn::make('updated_at')->label('Diperbarui')->since(),
            ]);
    }
}
