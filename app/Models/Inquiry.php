<?php

namespace App\Models;

use App\Enums\InquirySource;
use App\Enums\InquiryStatus;
use Carbon\CarbonImmutable;
use Database\Factories\InquiryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Only visitor-supplied fields are fillable; source, status, property link,
 * and consent/closing timestamps are set explicitly by the application.
 *
 * @property int $id
 * @property int|null $property_id
 * @property string|null $property_title_snapshot
 * @property InquirySource $source
 * @property string $name
 * @property string|null $phone
 * @property string|null $email
 * @property string $message
 * @property InquiryStatus $status
 * @property CarbonImmutable $consented_at
 * @property CarbonImmutable|null $closed_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'phone', 'email', 'message'])]
class Inquiry extends Model
{
    /** @use HasFactory<InquiryFactory> */
    use HasFactory, MassPrunable;

    /**
     * Retention: delete inquiries a configured number of months after closing,
     * or after their last update if they were never closed (run by `model:prune`).
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        $cutoff = now()->subMonths(config()->integer('inquiries.retention_months'));

        return self::query()->where(fn (Builder $query) => $query
            ->where(fn (Builder $closed) => $closed->where('status', InquiryStatus::Closed)->where('closed_at', '<', $cutoff))
            ->orWhere(fn (Builder $open) => $open->where('status', '!=', InquiryStatus::Closed)->where('updated_at', '<', $cutoff)));
    }

    /**
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class)->withTrashed();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => InquirySource::class,
            'status' => InquiryStatus::class,
            'consented_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }
}
