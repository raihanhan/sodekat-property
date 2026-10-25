<?php

namespace App\Filament\Resources\Properties\Schemas;

use App\Enums\AvailabilityStatus;
use App\Enums\CertificateType;
use App\Enums\RentPeriod;
use App\Enums\TransactionType;
use App\Models\Amenity;
use App\Models\Location;
use App\Models\PropertyContact;
use App\Models\PropertyType;
use BackedEnum;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;

/**
 * Validation mirrors the PostgreSQL constraints on the properties table so admins
 * get field-level errors instead of database exceptions. Publication status and
 * its timestamps are not editable here: they change through the page actions.
 */
class PropertyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Status publikasi')
                    ->visibleOn('edit')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('publication_status')
                            ->label('Status')
                            ->badge(),
                        TextEntry::make('published_at')
                            ->label('Pertama dipublikasikan')
                            ->dateTime('d M Y H:i')
                            ->placeholder('Belum pernah'),
                        TextEntry::make('archived_at')
                            ->label('Diarsipkan')
                            ->dateTime('d M Y H:i')
                            ->placeholder('—'),
                    ]),

                Section::make('Informasi utama')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('title')
                            ->label('Judul')
                            ->required()
                            ->maxLength(200)
                            ->columnSpanFull(),
                        TextInput::make('slug')
                            ->label('Slug URL')
                            ->helperText('Kosongkan saat membuat listing agar dibuat otomatis dari judul. Mengubah slug listing yang sudah dipublikasikan akan mematikan link lama.')
                            ->maxLength(255)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            ->unique(ignoreRecord: true)
                            ->required(fn (string $operation): bool => $operation === 'edit')
                            ->columnSpanFull(),
                        Textarea::make('description')
                            ->label('Deskripsi')
                            ->helperText('Teks biasa. Baris kosong memisahkan paragraf.')
                            ->required()
                            ->maxLength(10000)
                            ->rows(8)
                            ->columnSpanFull(),
                        Select::make('property_type_id')
                            ->label('Tipe properti')
                            ->relationship('propertyType', 'name', fn ($query) => $query->orderBy('sort_order'))
                            ->getOptionLabelFromRecordUsing(fn (PropertyType $record): string => $record->name.($record->is_active ? '' : ' (nonaktif)'))
                            ->preload()
                            ->required(),
                        Select::make('location_id')
                            ->label('Lokasi')
                            ->relationship('location', 'name', fn ($query) => $query->orderBy('sort_order')->orderBy('name'))
                            ->getOptionLabelFromRecordUsing(fn (Location $record): string => $record->label().($record->is_active ? '' : ' (nonaktif)'))
                            ->searchable(['name', 'city'])
                            ->preload()
                            ->required(),
                        Select::make('property_contact_id')
                            ->label('Kontak publik')
                            ->helperText('Jika kosong, situs memakai nomor WhatsApp default dari pengaturan.')
                            ->relationship('contact', 'name')
                            ->getOptionLabelFromRecordUsing(fn (PropertyContact $record): string => $record->name.($record->is_active ? '' : ' (nonaktif)'))
                            ->preload()
                            ->columnSpanFull(),
                    ]),

                Section::make('Transaksi dan harga')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('transaction_type')
                            ->label('Jenis transaksi')
                            ->options(TransactionType::class)
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Get $get, Set $set): void {
                                $type = self::transactionType($get);

                                if ($type !== TransactionType::Rent) {
                                    $set('rent_period', null);
                                }

                                $availability = AvailabilityStatus::tryFrom((string) self::stateValue($get('availability_status')));

                                if ($type !== null && $availability !== null && ! $availability->allowsTransaction($type)) {
                                    $set('availability_status', AvailabilityStatus::Available->value);
                                }
                            }),
                        Select::make('rent_period')
                            ->label('Periode sewa')
                            ->options(RentPeriod::class)
                            ->visible(fn (Get $get): bool => self::transactionType($get) === TransactionType::Rent)
                            ->required(fn (Get $get): bool => self::transactionType($get) === TransactionType::Rent),
                        TextInput::make('price')
                            ->label('Harga')
                            ->helperText(fn (Get $get): string => self::transactionType($get) === TransactionType::Rent
                                ? 'Harga untuk satu periode sewa. Harga bulanan dan tahunan tidak dikonversi.'
                                : 'Harga jual dalam rupiah.')
                            ->prefix('Rp')
                            ->mask(RawJs::make("\$money(\$input, ',', '.', 0)"))
                            ->stripCharacters('.')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(999_999_999_999_999)
                            ->required(),
                        Select::make('availability_status')
                            ->label('Ketersediaan')
                            ->options(fn (Get $get): array => self::availabilityOptions(self::transactionType($get)))
                            ->default(AvailabilityStatus::Available->value)
                            ->required(),
                    ]),

                Section::make('Spesifikasi')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('bedrooms')
                            ->label('Kamar tidur')
                            ->integer()
                            ->minValue(0)
                            ->maxValue(100),
                        TextInput::make('bathrooms')
                            ->label('Kamar mandi')
                            ->integer()
                            ->minValue(0)
                            ->maxValue(100),
                        TextInput::make('carports')
                            ->label('Carport')
                            ->integer()
                            ->minValue(0)
                            ->maxValue(100),
                        TextInput::make('building_area_m2')
                            ->label('Luas bangunan')
                            ->suffix('m²')
                            ->numeric()
                            ->minValue(0.01)
                            ->maxValue(99_999_999.99),
                        TextInput::make('land_area_m2')
                            ->label('Luas tanah')
                            ->suffix('m²')
                            ->numeric()
                            ->minValue(0.01)
                            ->maxValue(9_999_999_999.99),
                        TextInput::make('construction_year')
                            ->label('Tahun dibangun')
                            ->integer()
                            ->minValue(1800)
                            ->maxValue(fn (): int => now()->year + 5),
                        Select::make('certificate_type')
                            ->label('Sertifikat')
                            ->options(CertificateType::class),
                    ]),

                Section::make('Alamat dan peta')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Textarea::make('address')
                            ->label('Alamat')
                            ->helperText('Alamat ini tampil di halaman publik. Jangan cantumkan detail yang tidak boleh dipublikasikan.')
                            ->maxLength(500)
                            ->rows(2)
                            ->columnSpanFull(),
                        TextInput::make('latitude')
                            ->label('Latitude')
                            ->numeric()
                            ->minValue(-90)
                            ->maxValue(90)
                            ->requiredWith('longitude'),
                        TextInput::make('longitude')
                            ->label('Longitude')
                            ->numeric()
                            ->minValue(-180)
                            ->maxValue(180)
                            ->requiredWith('latitude'),
                    ]),

                Section::make('Fasilitas dan tampilan')
                    ->columnSpanFull()
                    ->schema([
                        CheckboxList::make('amenities')
                            ->label('Fasilitas')
                            ->relationship('amenities', 'name', fn ($query) => $query->orderBy('sort_order')->orderBy('name'))
                            ->getOptionLabelFromRecordUsing(fn (Amenity $record): string => $record->name.($record->is_active ? '' : ' (nonaktif)'))
                            ->columns(3),
                        Toggle::make('is_featured')
                            ->label('Tampilkan sebagai unggulan di beranda'),
                    ]),
            ]);
    }

    private static function transactionType(Get $get): ?TransactionType
    {
        return TransactionType::tryFrom((string) self::stateValue($get('transaction_type')));
    }

    private static function stateValue(mixed $state): mixed
    {
        return $state instanceof BackedEnum ? $state->value : $state;
    }

    /**
     * @return array<string, string>
     */
    private static function availabilityOptions(?TransactionType $type): array
    {
        return collect(AvailabilityStatus::cases())
            ->filter(fn (AvailabilityStatus $status): bool => $type === null || $status->allowsTransaction($type))
            ->mapWithKeys(fn (AvailabilityStatus $status): array => [$status->value => $status->getLabel()])
            ->all();
    }
}
