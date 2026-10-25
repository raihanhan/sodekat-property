<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Property images
    |--------------------------------------------------------------------------
    |
    | Images live on a private disk and are only served through
    | App\Http\Controllers\PropertyImageController. Every upload is decoded
    | and re-encoded to WebP, which drops EXIF metadata (including GPS
    | coordinates) and anything appended to the original file.
    |
    */

    'disk' => 'property_images',

    // Effective limit is also capped by PHP's upload_max_filesize / post_max_size.
    'max_upload_kilobytes' => 8192,

    'max_per_property' => 30,

    'min_width' => 800,

    // Rejects decompression bombs before the image is decoded.
    'max_source_pixels' => 50_000_000,

    // Longest edge in pixels for each stored variant. "large" is the stored original.
    'variants' => [
        'large' => 2560,
        'thumb' => 640,
    ],

    'webp_quality' => 82,

    // Browser-only caching for publicly visible images; also the longest time an
    // image stays viewable in a browser after its listing stops being public.
    'public_cache_seconds' => 3600,

    // Files without a database row are pruned once they are older than this.
    'orphan_grace_hours' => 24,

];
