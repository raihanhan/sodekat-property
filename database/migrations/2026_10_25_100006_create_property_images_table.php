<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('property_images', function (Blueprint $table) {
            $table->id();
            // Rows go away only when the property is force deleted; files are cleaned up by the application.
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            // Disk name and relative path only, never an absolute URL.
            $table->string('disk', 50);
            $table->string('path', 500);
            $table->string('mime_type', 100);
            $table->integer('size_bytes');
            $table->integer('width');
            $table->integer('height');
            $table->string('alt_text')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_cover')->default(false);
            $table->timestamps();

            $table->unique(['disk', 'path']);
            $table->index(['property_id', 'sort_order']);
        });

        DB::statement(<<<'SQL'
            ALTER TABLE property_images
                ADD CONSTRAINT property_images_mime_type_check
                    CHECK (mime_type IN ('image/jpeg', 'image/png', 'image/webp')),
                ADD CONSTRAINT property_images_dimensions_check
                    CHECK (size_bytes > 0 AND width > 0 AND height > 0)
            SQL);

        // At most one cover image per property.
        DB::statement('CREATE UNIQUE INDEX property_images_one_cover_per_property ON property_images (property_id) WHERE is_cover');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('property_images');
    }
};
