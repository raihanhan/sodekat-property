<?php

namespace App\Console\Commands;

use App\Models\PropertyImage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('app:prune-orphaned-property-images {--dry-run : List orphaned files without deleting them}')]
#[Description('Delete property image files that no database row references')]
class PruneOrphanedPropertyImagesCommand extends Command
{
    public function handle(): int
    {
        $diskName = config('property_images.disk');
        $disk = Storage::disk($diskName);
        $cutoff = now()->subHours(config('property_images.orphan_grace_hours'))->getTimestamp();

        $referenced = [];

        PropertyImage::query()->where('disk', $diskName)->select(['id', 'path'])->chunkById(500, function ($images) use (&$referenced): void {
            foreach ($images as $image) {
                foreach ($image->allPaths() as $path) {
                    $referenced[$path] = true;
                }
            }
        });

        // Recent files are skipped: they may belong to an upload whose row is not committed yet.
        $orphans = collect($disk->allFiles())
            ->reject(fn (string $path): bool => isset($referenced[$path]))
            ->filter(fn (string $path): bool => $disk->lastModified($path) < $cutoff)
            ->values();

        if ($this->option('dry-run')) {
            $orphans->each(fn (string $path) => $this->line($path));
            $this->components->info("{$orphans->count()} orphaned file(s) found (dry run, nothing deleted).");

            return self::SUCCESS;
        }

        $disk->delete($orphans->all());
        $this->components->info("{$orphans->count()} orphaned file(s) deleted.");

        return self::SUCCESS;
    }
}
