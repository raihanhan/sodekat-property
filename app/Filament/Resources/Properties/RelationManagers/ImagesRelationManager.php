<?php

namespace App\Filament\Resources\Properties\RelationManagers;

use App\Actions\Properties\DeletePropertyImage;
use App\Actions\Properties\SetCoverImage;
use App\Actions\Properties\StorePropertyImage;
use App\Exceptions\InvalidImageException;
use App\Exceptions\PropertyRuleException;
use App\Models\Property;
use App\Models\PropertyImage;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Http\UploadedFile;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use LogicException;

/**
 * Photos are processed by StorePropertyImage (validated by content, re-encoded
 * to WebP without metadata) and shown through the access-controlled image route.
 */
class ImagesRelationManager extends RelationManager
{
    protected static string $relationship = 'images';

    protected static ?string $title = 'Foto';

    protected static ?string $modelLabel = 'foto';

    protected static ?string $pluralModelLabel = 'foto';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('alt_text')
                    ->label('Teks alternatif')
                    ->helperText('Deskripsi singkat isi foto untuk pembaca layar, misalnya "Ruang tamu dengan jendela besar".')
                    ->maxLength(255),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('alt_text')
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->paginated(false)
            ->columns([
                ImageColumn::make('preview')
                    ->label('Foto')
                    ->state(fn (PropertyImage $record): string => $record->url('thumb'))
                    ->imageHeight(72),
                IconColumn::make('is_cover')
                    ->label('Cover')
                    ->boolean(),
                TextColumn::make('alt_text')
                    ->label('Teks alternatif')
                    ->placeholder('—')
                    ->limit(50),
                TextColumn::make('dimensions')
                    ->label('Ukuran')
                    ->state(fn (PropertyImage $record): string => "{$record->width} × {$record->height} px"),
            ])
            ->headerActions([
                $this->uploadAction(),
            ])
            ->recordActions([
                Action::make('makeCover')
                    ->label('Jadikan cover')
                    ->icon(Heroicon::OutlinedStar)
                    ->authorize('update')
                    ->visible(fn (PropertyImage $record): bool => ! $record->is_cover)
                    ->action(function (PropertyImage $record): void {
                        app(SetCoverImage::class)->handle($record);

                        Notification::make()->success()->title('Cover diperbarui')->send();
                    }),
                EditAction::make()
                    ->label('Ubah teks'),
                DeleteAction::make()
                    ->using(function (PropertyImage $record, DeleteAction $action): bool {
                        try {
                            app(DeletePropertyImage::class)->handle($record);
                        } catch (PropertyRuleException $exception) {
                            $action->failureNotificationTitle($exception->getMessage());

                            return false;
                        }

                        return true;
                    }),
            ]);
    }

    private function uploadAction(): Action
    {
        return Action::make('upload')
            ->label('Unggah foto')
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->authorize('create', PropertyImage::class)
            ->disabled(fn (): bool => $this->remainingSlots() === 0)
            ->schema([
                FileUpload::make('photos')
                    ->label('Foto')
                    ->helperText(fn (): string => sprintf(
                        'JPEG, PNG, atau WebP, maksimal %s MB per file, lebar minimal %d piksel. Sisa kuota: %d foto. Metadata lokasi (EXIF/GPS) dihapus otomatis.',
                        number_format(self::maxUploadKilobytes() / 1024, 1, ',', '.'),
                        config()->integer('property_images.min_width'),
                        $this->remainingSlots(),
                    ))
                    ->multiple()
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(self::maxUploadKilobytes())
                    ->maxFiles(fn (): int => max(1, $this->remainingSlots()))
                    ->storeFiles(false)
                    ->required(),
            ])
            ->action(function (array $data): void {
                $property = $this->property();
                $stored = 0;
                $failures = [];

                /** @var array<TemporaryUploadedFile> $files */
                $files = $data['photos'] ?? [];

                foreach ($files as $file) {
                    try {
                        app(StorePropertyImage::class)->handle($property, $file->getRealPath());
                        $stored++;
                    } catch (InvalidImageException|PropertyRuleException $exception) {
                        $failures[] = "{$file->getClientOriginalName()}: {$exception->getMessage()}";
                    } finally {
                        $file->delete();
                    }
                }

                if ($stored > 0) {
                    Notification::make()->success()->title("{$stored} foto berhasil diunggah")->send();
                }

                if ($failures !== []) {
                    Notification::make()
                        ->danger()
                        ->title(count($failures).' foto ditolak')
                        ->body(implode("\n", $failures))
                        ->persistent()
                        ->send();
                }
            });
    }

    private function property(): Property
    {
        $record = $this->getOwnerRecord();

        if (! $record instanceof Property) {
            throw new LogicException('The images relation manager only belongs to properties.');
        }

        return $record;
    }

    private function remainingSlots(): int
    {
        return max(0, config()->integer('property_images.max_per_property') - $this->property()->images()->count());
    }

    /**
     * The configured limit, capped by what PHP itself accepts.
     */
    private static function maxUploadKilobytes(): int
    {
        $configured = config()->integer('property_images.max_upload_kilobytes');
        // PHP reports an unlimited upload size as a float, so compare before converting.
        $phpLimit = floor(UploadedFile::getMaxFilesize() / 1024);

        return $phpLimit < $configured ? (int) $phpLimit : $configured;
    }
}
