<?php

namespace App\Filament\Resources\PropertyContacts;

use App\Filament\Resources\PropertyContacts\Pages\ManagePropertyContacts;
use App\Models\PropertyContact;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class PropertyContactResource extends Resource
{
    protected static ?string $model = PropertyContact::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static string|UnitEnum|null $navigationGroup = 'Listing';

    protected static ?int $navigationSort = 50;

    protected static ?string $modelLabel = 'kontak properti';

    protected static ?string $pluralModelLabel = 'kontak properti';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama')
                    ->required()
                    ->maxLength(100)
                    ->helperText('Kontak ini akan ditampilkan di halaman publik listing yang memakainya.'),
                TextInput::make('title')
                    ->label('Jabatan')
                    ->maxLength(100),
                TextInput::make('whatsapp_number')
                    ->label('Nomor WhatsApp')
                    ->helperText('Format internasional tanpa + atau 0 di depan, contoh: 6281234567890.')
                    ->tel()
                    ->maxLength(20)
                    ->regex('/^62[0-9]{7,13}$/')
                    ->requiredWithoutAll(['phone', 'email']),
                TextInput::make('phone')
                    ->label('Telepon')
                    ->tel()
                    ->maxLength(30)
                    ->regex('/^\+?[0-9 ()-]{6,30}$/'),
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->maxLength(255),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('title')
                    ->label('Jabatan')
                    ->placeholder('—'),
                TextColumn::make('whatsapp_number')
                    ->label('WhatsApp')
                    ->placeholder('—'),
                TextColumn::make('email')
                    ->label('Email')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('properties_count')
                    ->label('Jumlah listing')
                    ->counts('properties')
                    ->numeric(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Aktif'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->modalDescription('Listing yang memakai kontak ini akan beralih ke nomor WhatsApp default dari pengaturan situs.'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePropertyContacts::route('/'),
        ];
    }
}
