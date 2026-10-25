<?php

namespace App\Models;

use Database\Factories\PropertyContactFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A contact person whose details are approved for public display on listings.
 */
#[Fillable(['name', 'title', 'phone', 'whatsapp_number', 'email', 'is_active'])]
class PropertyContact extends Model
{
    /** @use HasFactory<PropertyContactFactory> */
    use HasFactory;

    /**
     * @return HasMany<Property, $this>
     */
    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
