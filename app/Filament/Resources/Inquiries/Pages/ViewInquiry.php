<?php

namespace App\Filament\Resources\Inquiries\Pages;

use App\Actions\Inquiries\ChangeInquiryStatus;
use App\Enums\InquiryStatus;
use App\Filament\Resources\Inquiries\InquiryResource;
use App\Models\Inquiry;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

/**
 * @property Inquiry $record
 */
class ViewInquiry extends ViewRecord
{
    protected static string $resource = InquiryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->statusAction('markInProgress', 'Tandai diproses', InquiryStatus::InProgress, Heroicon::OutlinedClock, 'warning'),
            $this->statusAction('markClosed', 'Tandai selesai', InquiryStatus::Closed, Heroicon::OutlinedCheckCircle, 'success'),
            $this->statusAction('reopen', 'Buka kembali', InquiryStatus::New, Heroicon::OutlinedArrowUturnLeft, 'gray'),
            DeleteAction::make()
                ->modalDescription('Pertanyaan dan data kontak pengirim akan dihapus permanen.'),
        ];
    }

    private function statusAction(string $name, string $label, InquiryStatus $status, Heroicon $icon, string $color): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon($icon)
            ->color($color)
            ->authorize('update')
            ->visible(fn (): bool => $this->record->status !== $status)
            ->action(function () use ($status): void {
                app(ChangeInquiryStatus::class)->handle($this->record, $status);

                Notification::make()->success()->title("Status diubah menjadi {$status->getLabel()}")->send();
            });
    }
}
