<?php

namespace App\Models;

use App\Enums\AmenityIcon;
use Database\Factories\AmenityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property AmenityIcon|null $icon
 * @property int $sort_order
 * @property bool $is_active
 */
#[Fillable(['name', 'slug', 'icon', 'sort_order', 'is_active'])]
class Amenity extends Model
{
    /** @use HasFactory<AmenityFactory> */
    use HasFactory;

    /**
     * @return BelongsToMany<Property, $this>
     */
    public function properties(): BelongsToMany
    {
        return $this->belongsToMany(Property::class, 'property_amenity');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'icon' => AmenityIcon::class,
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
