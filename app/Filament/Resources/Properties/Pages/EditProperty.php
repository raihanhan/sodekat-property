<?php

namespace App\Filament\Resources\Properties\Pages;

use App\Actions\Properties\ArchiveProperty;
use App\Actions\Properties\PublishProperty;
use App\Actions\Properties\RevertPropertyToDraft;
use App\Exceptions\PropertyRuleException;
use App\Filament\Resources\Properties\PropertyResource;
use App\Models\Property;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

/**
 * @property Property $record
 */
class EditProperty extends EditRecord
{
    protected static string $resource = PropertyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('publish')
                ->label('Publikasikan')
                ->icon(Heroicon::OutlinedGlobeAlt)
                ->color('success')
                ->authorize('publish')
                ->requiresConfirmation()
                ->modalDescription('Listing akan langsung terlihat di situs publik. Simpan perubahan formulir terlebih dahulu.')
                ->action(function (): void {
                    try {
                        app(PublishProperty::class)->handle($this->record);
                    } catch (PropertyRuleException $exception) {
                        Notification::make()->danger()->title($exception->getMessage())->send();

                        return;
                    }

                    Notification::make()->success()->title('Listing dipublikasikan')->send();
                }),
            Action::make('archive')
                ->label('Arsipkan')
                ->icon(Heroicon::OutlinedArchiveBox)
                ->color('warning')
                ->authorize('archive')
                ->requiresConfirmation()
                ->modalDescription('Listing tidak akan terlihat lagi di situs publik.')
                ->action(function (): void {
                    app(ArchiveProperty::class)->handle($this->record);

                    Notification::make()->success()->title('Listing diarsipkan')->send();
                }),
            Action::make('revertToDraft')
                ->label('Kembalikan ke draf')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('gray')
                ->authorize('revertToDraft')
                ->requiresConfirmation()
                ->modalDescription('Listing tidak akan terlihat di situs publik sampai dipublikasikan lagi.')
                ->action(function (): void {
                    app(RevertPropertyToDraft::class)->handle($this->record);

                    Notification::make()->success()->title('Listing dikembalikan ke draf')->send();
                }),
            DeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
