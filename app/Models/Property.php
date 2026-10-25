<?php

namespace App\Models;

use App\Enums\AvailabilityStatus;
use App\Enums\CertificateType;
use App\Enums\PublicationStatus;
use App\Enums\RentPeriod;
use App\Enums\TransactionType;
use App\Observers\PropertyObserver;
use Carbon\CarbonImmutable;
use Database\Factories\PropertyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Publication fields (publication_status, published_at, archived_at) and audit
 * fields are deliberately not fillable: they change through explicit actions.
 *
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string $description
 * @property int $property_type_id
 * @property int $location_id
 * @property int|null $property_contact_id
 * @property TransactionType $transaction_type
 * @property PublicationStatus $publication_status
 * @property AvailabilityStatus $availability_status
 * @property int $price
 * @property RentPeriod|null $rent_period
 * @property int|null $bedrooms
 * @property int|null $bathrooms
 * @property int|null $carports
 * @property numeric-string|null $building_area_m2
 * @property numeric-string|null $land_area_m2
 * @property int|null $construction_year
 * @property CertificateType|null $certificate_type
 * @property string|null $address
 * @property numeric-string|null $latitude
 * @property numeric-string|null $longitude
 * @property bool $is_featured
 * @property CarbonImmutable|null $published_at
 * @property CarbonImmutable|null $archived_at
 * @property int|null $created_by_id
 * @property int|null $updated_by_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable([
    'slug',
    'title',
    'description',
    'property_type_id',
    'location_id',
    'property_contact_id',
    'transaction_type',
    'availability_status',
    'price',
    'rent_period',
    'bedrooms',
    'bathrooms',
    'carports',
    'building_area_m2',
    'land_area_m2',
    'construction_year',
    'certificate_type',
    'address',
    'latitude',
    'longitude',
    'is_featured',
])]
#[ObservedBy(PropertyObserver::class)]
class Property extends Model
{
    /** @use HasFactory<PropertyFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Build a slug from the given text that no other property uses, including soft-deleted ones.
     */
    public static function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($source), 240, '') ?: 'properti';
        $slug = $base;
        $suffix = 2;

        while (static::withTrashed()->where('slug', $slug)->when($ignoreId, fn (Builder $query) => $query->whereKeyNot($ignoreId))->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    /**
     * @return BelongsTo<PropertyType, $this>
     */
    public function propertyType(): BelongsTo
    {
        return $this->belongsTo(PropertyType::class);
    }

    /**
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * @return BelongsTo<PropertyContact, $this>
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(PropertyContact::class, 'property_contact_id');
    }

    /**
     * @return HasMany<PropertyImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(PropertyImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasOne<PropertyImage, $this>
     */
    public function coverImage(): HasOne
    {
        return $this->hasOne(PropertyImage::class)->where('is_cover', true);
    }

    /**
     * @return BelongsToMany<Amenity, $this>
     */
    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class, 'property_amenity');
    }

    /**
     * @return HasMany<Inquiry, $this>
     */
    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }

    /**
     * The single definition of "visible to the public", shared by the catalog,
     * detail pages, image access, and the sitemap.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function publiclyVisible(Builder $query): void
    {
        $query
            ->where($this->qualifyColumn('publication_status'), PublicationStatus::Published)
            ->whereNotNull($this->qualifyColumn('published_at'))
            ->where($this->qualifyColumn('published_at'), '<=', now())
            ->whereNull($this->qualifyColumn('deleted_at'));
    }

    public function publicUrl(): string
    {
        return route('properties.show', ['slug' => $this->slug]);
    }

    public function isPubliclyVisible(): bool
    {
        return $this->publication_status === PublicationStatus::Published
            && $this->published_at !== null
            && $this->published_at->lte(now())
            && ! $this->trashed();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'transaction_type' => TransactionType::class,
            'publication_status' => PublicationStatus::class,
            'availability_status' => AvailabilityStatus::class,
            'rent_period' => RentPeriod::class,
            'certificate_type' => CertificateType::class,
            'price' => 'integer',
            'bedrooms' => 'integer',
            'bathrooms' => 'integer',
            'carports' => 'integer',
            'building_area_m2' => 'decimal:2',
            'land_area_m2' => 'decimal:2',
            'construction_year' => 'integer',
            'latitude' => 'decimal:6',
            'longitude' => 'decimal:6',
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }
}
