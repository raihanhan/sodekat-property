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
        // Contact details here are approved for public display on listings.
        Schema::create('property_contacts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('title', 100)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('whatsapp_number', 20)->nullable();
            $table->string('email')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        DB::statement(<<<'SQL'
            ALTER TABLE property_contacts
                ADD CONSTRAINT property_contacts_whatsapp_number_check
                    CHECK (whatsapp_number ~ '^62[0-9]{7,13}$'),
                ADD CONSTRAINT property_contacts_reachable_check
                    CHECK (phone IS NOT NULL OR whatsapp_number IS NOT NULL OR email IS NOT NULL)
            SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('property_contacts');
    }
};
