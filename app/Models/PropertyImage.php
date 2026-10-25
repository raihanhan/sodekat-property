<?php

namespace App\Models;

use Database\Factories\PropertyImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Stores the disk name and a path relative to that disk, never an absolute URL.
 * Files are served through controlled application logic (Phase 8).
 */
#[Fillable(['disk', 'path', 'mime_type', 'size_bytes', 'width', 'height', 'alt_text', 'sort_order', 'is_cover'])]
class PropertyImage extends Model
{
    /** @use HasFactory<PropertyImageFactory> */
    use HasFactory;

    /**
     * Variant names; "large" is the stored path itself.
     */
    public const array VARIANTS = ['large', 'thumb'];

    /**
     * Relative path of a variant, derived from the stored path by convention.
     */
    public function variantPath(string $variant = 'large'): string
    {
        return $variant === 'large'
            ? $this->path
            : Str::replaceLast('.webp', "-{$variant}.webp", $this->path);
    }

    /**
     * @return list<string>
     */
    public function allPaths(): array
    {
        return array_map($this->variantPath(...), self::VARIANTS);
    }

    /**
     * URL of the access-controlled image endpoint (never a direct file URL).
     */
    public function url(string $variant = 'large'): string
    {
        return route('property-images.show', ['image' => $this->id, 'variant' => $variant]);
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
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'sort_order' => 'integer',
            'is_cover' => 'boolean',
        ];
    }
}
