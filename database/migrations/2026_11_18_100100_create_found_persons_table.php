<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// F7: Found Person Posts. Column names follow the class diagram (FoundPerson class).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('found_persons', function (Blueprint $table) {
            $table->id();                                                                   // found_person_id
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();      // reporter_id
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete(); // area_id
            $table->unsignedTinyInteger('estimated_age')->nullable();                       // estimated_age
            $table->enum('gender', ['male', 'female', 'other', 'unknown'])->default('unknown'); // gender
            $table->string('identifying_marks')->nullable();                                // identifying_marks
            $table->string('photo');                                                        // photo

            // Extra columns (not in the diagram yet):
            $table->text('description');                       // what the person says, condition
            $table->string('found_location');                  // where they were found
            $table->dateTime('found_at');                      // when (F8 uses time in the match score)
            $table->string('current_location')->nullable();    // hospital / shelter / police station
            $table->enum('status', ['open', 'matched', 'closed'])->default('open');

            $table->timestamps();
            $table->index(['status', 'area_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('found_persons');
    }
};
