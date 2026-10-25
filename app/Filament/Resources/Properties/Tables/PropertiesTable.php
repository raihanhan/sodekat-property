<?php

namespace App\Filament\Resources\Properties\Tables;

use App\Actions\Properties\ForceDeleteProperty;
use App\Enums\AvailabilityStatus;
use App\Enums\PublicationStatus;
use App\Enums\TransactionType;
use App\Models\Property;
use App\Support\Rupiah;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class PropertiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->limit(60)
                    ->description(fn (Property $record): string => $record->slug),
                TextColumn::make('propertyType.name')
                    ->label('Tipe'),
                TextColumn::make('location.name')
                    ->label('Lokasi')
                    ->description(fn (Property $record): string => $record->location->city),
                TextColumn::make('transaction_type')
                    ->label('Transaksi')
                    ->badge(),
                TextColumn::make('price')
                    ->label('Harga')
                    ->formatStateUsing(fn (Property $record): string => Rupiah::formatPrice($record->price, $record->rent_period))
                    ->sortable(),
                TextColumn::make('publication_status')
                    ->label('Publikasi')
                    ->badge(),
                TextColumn::make('availability_status')
                    ->label('Ketersediaan')
                    ->badge(),
                IconColumn::make('is_featured')
                    ->label('Unggulan')
                    ->boolean(),
                TextColumn::make('published_at')
                    ->label('Dipublikasikan')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->since()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('deleted_at')
                    ->label('Dihapus')
                    ->dateTime('d M Y')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('publication_status')
                    ->label('Publikasi')
                    ->options(PublicationStatus::class),
                SelectFilter::make('availability_status')
                    ->label('Ketersediaan')
                    ->options(AvailabilityStatus::class),
                SelectFilter::make('transaction_type')
                    ->label('Transaksi')
                    ->options(TransactionType::class),
                SelectFilter::make('property_type_id')
                    ->label('Tipe')
                    ->relationship('propertyType', 'name'),
                SelectFilter::make('location_id')
                    ->label('Lokasi')
                    ->relationship('location', 'name')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('is_featured')
                    ->label('Unggulan'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make()
                    ->modalDescription('Listing dan semua fotonya akan dihapus permanen. Pertanyaan (inquiry) untuk listing ini tetap disimpan.')
                    ->using(function (Property $record): bool {
                        app(ForceDeleteProperty::class)->handle($record);

                        return true;
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
