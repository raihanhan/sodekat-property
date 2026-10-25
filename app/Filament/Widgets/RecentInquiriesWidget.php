<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Inquiries\InquiryResource;
use App\Models\Inquiry;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentInquiriesWidget extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Pertanyaan terbaru')
            ->query(Inquiry::query()->latest('created_at')->limit(5))
            ->paginated(false)
            ->recordUrl(fn (Inquiry $record): string => InquiryResource::getUrl('view', ['record' => $record]))
            ->emptyStateHeading('Belum ada pertanyaan')
            ->columns([
                TextColumn::make('name')->label('Nama'),
                TextColumn::make('property_title_snapshot')->label('Listing')->placeholder('Pertanyaan umum')->limit(40),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('created_at')->label('Diterima')->since(),
            ]);
    }
}
