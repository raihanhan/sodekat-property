<?php

namespace App\Filament\Resources\Inquiries\Tables;

use App\Enums\InquirySource;
use App\Enums\InquiryStatus;
use App\Models\Inquiry;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InquiriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Diterima')
                    ->since()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->description(fn (Inquiry $record): string => $record->phone ?? $record->email ?? ''),
                TextColumn::make('property_title_snapshot')
                    ->label('Listing')
                    ->placeholder('Pertanyaan umum')
                    ->limit(40)
                    ->searchable(),
                TextColumn::make('message')
                    ->label('Pesan')
                    ->limit(60)
                    ->toggleable(),
                TextColumn::make('source')
                    ->label('Sumber')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(InquiryStatus::class),
                SelectFilter::make('source')
                    ->label('Sumber')
                    ->options(InquirySource::class),
            ])
            ->recordActions([
                ViewAction::make(),
                DeleteAction::make()
                    ->modalDescription('Pertanyaan dan data kontak pengirim akan dihapus permanen.'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
