<?php

namespace App\Filament\Resources\Locations;

use App\Filament\Resources\Locations\Pages\ManageLocations;
use App\Models\Location;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

class LocationResource extends Resource
{
    protected static ?string $model = Location::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'Listing';

    protected static ?int $navigationSort = 30;

    protected static ?string $modelLabel = 'lokasi';

    protected static ?string $pluralModelLabel = 'lokasi';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        $fillSlug = function (Get $get, Set $set, string $operation): void {
            if ($operation === 'create') {
                $set('slug', Str::slug("{$get('name')} {$get('city')}"));
            }
        };

        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama area')
                    ->helperText('Contoh: Kemang')
                    ->required()
                    ->maxLength(100)
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get) => $rule->where('city', $get('city')))
                    ->validationMessages(['unique' => 'Area ini sudah terdaftar untuk kota yang sama.'])
                    ->live(onBlur: true)
                    ->afterStateUpdated($fillSlug),
                TextInput::make('city')
                    ->label('Kota / kabupaten')
                    ->required()
                    ->maxLength(100)
                    ->live(onBlur: true)
                    ->afterStateUpdated($fillSlug),
                TextInput::make('province')
                    ->label('Provinsi')
                    ->required()
                    ->maxLength(100),
                TextInput::make('slug')
                    ->label('Slug')
                    ->required()
                    ->maxLength(150)
                    ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                    ->unique(ignoreRecord: true),
                TextInput::make('sort_order')
                    ->label('Urutan')
                    ->required()
                    ->integer()
                    ->default(0),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')
                    ->label('Area')
                    ->searchable(),
                TextColumn::make('city')
                    ->label('Kota / kabupaten')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('province')
                    ->label('Provinsi')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('properties_count')
                    ->label('Jumlah listing')
                    ->counts('properties')
                    ->numeric(),
                TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageLocations::route('/'),
        ];
    }
}
