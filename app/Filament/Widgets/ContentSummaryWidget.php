<?php

namespace App\Filament\Widgets;

use App\Enums\InquiryStatus;
use App\Enums\PublicationStatus;
use App\Filament\Resources\Inquiries\InquiryResource;
use App\Filament\Resources\Properties\PropertyResource;
use App\Models\Inquiry;
use App\Models\Property;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Simple record counts from the database. These are not visitor analytics or
 * conversion metrics.
 */
class ContentSummaryWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Ringkasan data';

    protected ?string $description = 'Jumlah data saat ini, bukan statistik pengunjung.';

    protected function getStats(): array
    {
        $counts = Property::query()
            ->selectRaw('publication_status, count(*) as total')
            ->groupBy('publication_status')
            ->pluck('total', 'publication_status');

        $stats = array_map(
            fn (PublicationStatus $status): Stat => Stat::make("Listing {$status->getLabel()}", (int) ($counts[$status->value] ?? 0))
                ->color($status->getColor())
                ->url(PropertyResource::getUrl('index', ['filters' => ['publication_status' => ['value' => $status->value]]])),
            PublicationStatus::cases(),
        );

        $stats[] = Stat::make('Pertanyaan baru', Inquiry::query()->where('status', InquiryStatus::New)->count())
            ->color('info')
            ->url(InquiryResource::getUrl('index', ['filters' => ['status' => ['value' => InquiryStatus::New->value]]]));

        return $stats;
    }
}
