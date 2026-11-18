<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('missing_cases', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->unsignedTinyInteger('age');
            $table->enum('gender', ['male', 'female', 'other']);
            $table->text('description')->nullable();
            $table->text('identifying_marks')->nullable();
            $table->string('photo')->nullable();
            $table->string('last_seen_area');
            $table->string('last_seen_location')->nullable();
            $table->dateTime('last_seen_at');
            $table->string('gd_number')->nullable();
            $table->enum('status', ['pending', 'active', 'rejected', 'sighting', 'found', 'closed'])->default('pending');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('missing_cases');
    }
};