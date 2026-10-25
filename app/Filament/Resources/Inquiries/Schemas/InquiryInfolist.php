<?php

namespace App\Filament\Resources\Inquiries\Schemas;

use App\Filament\Resources\Properties\PropertyResource;
use App\Models\Inquiry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InquiryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Pengirim')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name')->label('Nama'),
                        TextEntry::make('phone')->label('Telepon')->placeholder('—')->copyable(),
                        TextEntry::make('email')->label('Email')->placeholder('—')->copyable(),
                        TextEntry::make('consented_at')->label('Persetujuan data')->dateTime('d M Y H:i'),
                    ]),
                Section::make('Status')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('status')->label('Status')->badge(),
                        TextEntry::make('source')->label('Sumber')->badge(),
                        TextEntry::make('created_at')->label('Diterima')->dateTime('d M Y H:i'),
                        TextEntry::make('closed_at')->label('Selesai')->dateTime('d M Y H:i')->placeholder('—'),
                    ]),
                Section::make('Pesan')
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('property_title_snapshot')
                            ->label('Listing')
                            ->placeholder('Pertanyaan umum dari halaman kontak')
                            ->helperText(fn (Inquiry $record): ?string => $record->property_id === null && $record->property_title_snapshot !== null
                                ? 'Listing ini sudah dihapus permanen.'
                                : null)
                            ->url(fn (Inquiry $record): ?string => $record->property_id === null
                                ? null
                                : PropertyResource::getUrl('edit', ['record' => $record->property_id])),
                        TextEntry::make('message')
                            ->label('Pesan')
                            ->extraAttributes(['class' => 'whitespace-pre-line']),
                    ]),
            ]);
    }
}
