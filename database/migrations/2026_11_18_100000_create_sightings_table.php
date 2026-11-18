<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// F6 – Sighting Reports
// Run AFTER Member 1's missing_cases migration and Member 3's areas migration.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sightings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('missing_case_id')->constrained('missing_cases')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();   // reporter
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();

            $table->string('photo')->nullable();                 // path on the public disk
            $table->decimal('latitude', 10, 7);                  // map pin (Leaflet)
            $table->decimal('longitude', 10, 7);
            $table->string('location_text')->nullable();         // from Nominatim or typed by user
            $table->dateTime('seen_at');
            $table->text('description');

            // Used by F9 (Match Review) and F10 (Helper Points) later
            $table->enum('status', ['pending', 'confirmed', 'rejected'])->default('pending');

            $table->timestamps();

            $table->index(['missing_case_id', 'seen_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sightings');
    }
};
