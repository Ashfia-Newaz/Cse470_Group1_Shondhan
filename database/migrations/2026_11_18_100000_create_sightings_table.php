<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// F6: Sighting Reports. Column names follow the class diagram (Sighting class).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sightings', function (Blueprint $table) {
            $table->id();                                                                   // sighting_id
            $table->foreignId('case_id')->constrained('missing_cases')->cascadeOnDelete();  // case_id
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();      // reporter_id
            $table->text('description');                                                    // description
            $table->string('photo')->nullable();                                            // photo
            $table->decimal('latitude', 10, 7);                                             // latitude
            $table->decimal('longitude', 10, 7);                                            // longitude
            $table->dateTime('sighting_time');                                              // sighting_time

            // Extra columns (not in the diagram yet):
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete(); // for area filter and F8
            $table->string('location_text')->nullable();                                   // place name from the map pin
            $table->enum('status', ['pending', 'confirmed', 'rejected'])->default('pending'); // set by F9 Match Review

            $table->timestamps();
            $table->index(['case_id', 'sighting_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sightings');
    }
};
