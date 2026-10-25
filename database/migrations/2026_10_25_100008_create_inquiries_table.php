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
        // Personal data is kept to a minimum: no IP addresses or user agents.
        // Retention: removed 12 months after closing or after the last update (see docs/database.md).
        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            // Kept when the property is force deleted; the title snapshot preserves context.
            $table->foreignId('property_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->string('property_title_snapshot', 200)->nullable();
            $table->string('source', 16);
            $table->string('name', 100);
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->text('message');
            $table->string('status', 16)->default('new');
            $table->timestamp('consented_at');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        // Values mirror App\Enums\{InquirySource, InquiryStatus}.
        DB::statement(<<<'SQL'
            ALTER TABLE inquiries
                ADD CONSTRAINT inquiries_source_check
                    CHECK (source IN ('property', 'contact')),
                ADD CONSTRAINT inquiries_status_check
                    CHECK (status IN ('new', 'in_progress', 'closed')),
                ADD CONSTRAINT inquiries_reachable_check
                    CHECK (phone IS NOT NULL OR email IS NOT NULL),
                ADD CONSTRAINT inquiries_source_property_check
                    CHECK (
                        (source = 'property' AND property_title_snapshot IS NOT NULL)
                        OR (source = 'contact' AND property_id IS NULL AND property_title_snapshot IS NULL)
                    ),
                ADD CONSTRAINT inquiries_closed_at_check
                    CHECK ((status = 'closed') = (closed_at IS NOT NULL))
            SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inquiries');
    }
};
