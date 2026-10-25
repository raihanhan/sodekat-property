<?php

namespace App\Http\Controllers;

use App\Models\PropertyImage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves property images from the private disk. Access is re-checked on every
 * request: images of publicly visible listings are open to everyone, all other
 * images only to administrators. Unauthorized requests get a 404 so the
 * existence of unpublished listings is not revealed.
 */
class PropertyImageController extends Controller
{
    public function __invoke(Request $request, PropertyImage $image, string $variant = 'large'): StreamedResponse
    {
        $property = $image->property;
        $isPublic = $property !== null && $property->isPubliclyVisible();
        $user = $request->user();
        $isAdmin = $user instanceof User && $user->isAdmin();

        abort_unless($isPublic || $isAdmin, 404);

        // The path comes from the database, never from the request, and only the configured disk is used.
        abort_unless($image->disk === config('property_images.disk'), 404);

        $disk = Storage::disk($image->disk);
        $path = $image->variantPath($variant);

        abort_unless($disk->exists($path), 404);

        return $disk->response($path, basename($path), [
            'Content-Type' => 'image/webp',
            'X-Content-Type-Options' => 'nosniff',
            // Browser-only caching keeps revocation bounded; drafts are never cached.
            'Cache-Control' => $isPublic
                ? 'private, max-age='.config('property_images.public_cache_seconds')
                : 'private, no-store',
        ]);
    }
}
