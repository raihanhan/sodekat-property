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
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            // Unique across soft-deleted rows too, so old URLs are never reused.
            $table->string('slug')->unique();
            $table->string('title', 200);
            $table->text('description');

            $table->foreignId('property_type_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('property_contact_id')->nullable()->index()->constrained()->nullOnDelete();

            $table->string('transaction_type', 16);
            $table->string('publication_status', 16)->default('draft');
            $table->string('availability_status', 16)->default('available');

            // Whole rupiah: exact integer arithmetic, no floating point.
            $table->bigInteger('price');
            $table->string('rent_period', 16)->nullable();

            $table->smallInteger('bedrooms')->nullable();
            $table->smallInteger('bathrooms')->nullable();
            $table->smallInteger('carports')->nullable();
            $table->decimal('building_area_m2', 10, 2)->nullable();
            $table->decimal('land_area_m2', 12, 2)->nullable();
            $table->smallInteger('construction_year')->nullable();
            $table->string('certificate_type', 32)->nullable();

            $table->string('address', 500)->nullable();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();

            $table->boolean('is_featured')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('archived_at')->nullable();

            $table->foreignId('created_by_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by_id')->nullable()->index()->constrained('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['publication_status', 'published_at']);
            $table->index(['transaction_type', 'rent_period', 'price']);
        });

        // Values mirror App\Enums\{TransactionType, PublicationStatus, AvailabilityStatus, RentPeriod, CertificateType}.
        DB::statement(<<<'SQL'
            ALTER TABLE properties
                ADD CONSTRAINT properties_transaction_type_check
                    CHECK (transaction_type IN ('sale', 'rent')),
                ADD CONSTRAINT properties_publication_status_check
                    CHECK (publication_status IN ('draft', 'published', 'archived')),
                ADD CONSTRAINT properties_availability_status_check
                    CHECK (availability_status IN ('available', 'sold', 'rented')),
                ADD CONSTRAINT properties_availability_matches_transaction_check
                    CHECK (
                        (availability_status <> 'sold' OR transaction_type = 'sale')
                        AND (availability_status <> 'rented' OR transaction_type = 'rent')
                    ),
                ADD CONSTRAINT properties_price_check
                    CHECK (price > 0),
                -- "IS NOT NULL" is required: "NULL IN (...)" is NULL, which a CHECK would accept.
                ADD CONSTRAINT properties_rent_period_check
                    CHECK (
                        (transaction_type = 'rent' AND rent_period IS NOT NULL AND rent_period IN ('monthly', 'yearly'))
                        OR (transaction_type = 'sale' AND rent_period IS NULL)
                    ),
                ADD CONSTRAINT properties_rooms_check
                    CHECK (
                        (bedrooms IS NULL OR bedrooms BETWEEN 0 AND 100)
                        AND (bathrooms IS NULL OR bathrooms BETWEEN 0 AND 100)
                        AND (carports IS NULL OR carports BETWEEN 0 AND 100)
                    ),
                ADD CONSTRAINT properties_areas_check
                    CHECK (
                        (building_area_m2 IS NULL OR building_area_m2 > 0)
                        AND (land_area_m2 IS NULL OR land_area_m2 > 0)
                    ),
                ADD CONSTRAINT properties_construction_year_check
                    CHECK (construction_year IS NULL OR construction_year >= 1800),
                ADD CONSTRAINT properties_certificate_type_check
                    CHECK (certificate_type IN ('shm', 'hgb', 'hak_pakai', 'shm_sarusun', 'girik', 'ppjb', 'ajb', 'lainnya')),
                ADD CONSTRAINT properties_coordinates_check
                    CHECK (
                        (latitude IS NULL) = (longitude IS NULL)
                        AND (latitude IS NULL OR latitude BETWEEN -90 AND 90)
                        AND (longitude IS NULL OR longitude BETWEEN -180 AND 180)
                    ),
                ADD CONSTRAINT properties_published_at_check
                    CHECK (publication_status <> 'published' OR published_at IS NOT NULL),
                ADD CONSTRAINT properties_archived_at_check
                    CHECK (publication_status <> 'archived' OR archived_at IS NOT NULL)
            SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
