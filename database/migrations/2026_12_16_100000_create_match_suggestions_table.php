<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// F8: Smart Match Suggestions. Column names follow the class diagram (MatchSuggestion class).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('match_suggestions', function (Blueprint $table) {
            $table->id();                                                                                  // match_id
            $table->foreignId('case_id')->constrained('missing_cases')->cascadeOnDelete();                 // case_id
            $table->foreignId('sighting_id')->nullable()->constrained('sightings')->cascadeOnDelete();     // sighting_id
            $table->foreignId('found_person_id')->nullable()->constrained('found_persons')->cascadeOnDelete(); // found_person_id
            $table->float('match_score');                                                                  // match_score (0 to 100)
            $table->text('matching_factors');                                                              // matching_factors (JSON list)
            $table->enum('status', ['pending', 'confirmed', 'rejected'])->default('pending');              // status (F9 changes it)
            $table->timestamps();

            $table->index(['case_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_suggestions');
    }
};
