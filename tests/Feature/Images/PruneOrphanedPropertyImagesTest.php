<?php

use App\Models\PropertyImage;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake(config('property_images.disk'));
    $this->disk = Storage::disk(config('property_images.disk'));
});

function putAgedFile(string $path, int $hoursOld): void
{
    $disk = Storage::disk(config('property_images.disk'));
    $disk->put($path, 'bytes');
    touch($disk->path($path), now()->subHours($hoursOld)->getTimestamp());
}

test('old unreferenced files are pruned while referenced and recent files are kept', function () {
    $image = PropertyImage::factory()->create();
    foreach ($image->allPaths() as $path) {
        putAgedFile($path, 72);
    }
    putAgedFile('1/old-orphan.webp', 48);
    putAgedFile('1/recent-orphan.webp', 1);

    $this->artisan('app:prune-orphaned-property-images')->assertSuccessful();

    $this->disk->assertExists($image->allPaths());
    $this->disk->assertMissing('1/old-orphan.webp');
    $this->disk->assertExists('1/recent-orphan.webp');
});

test('a dry run deletes nothing', function () {
    putAgedFile('1/old-orphan.webp', 48);

    $this->artisan('app:prune-orphaned-property-images', ['--dry-run' => true])
        ->expectsOutputToContain('1/old-orphan.webp')
        ->assertSuccessful();

    $this->disk->assertExists('1/old-orphan.webp');
});
