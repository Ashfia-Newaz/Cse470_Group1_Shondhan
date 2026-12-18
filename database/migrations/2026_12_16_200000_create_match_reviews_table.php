<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// F9: Match Review and Confirmation. Column names follow the class diagram (MatchReview class).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('match_reviews', function (Blueprint $table) {
            $table->id();                                                                          // review_id
            $table->foreignId('match_id')->constrained('match_suggestions')->cascadeOnDelete();    // match_id
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();             // reviewer_id
            $table->enum('decision', ['confirmed', 'rejected']);                                   // decision
            $table->string('remarks', 500)->nullable();                                           // remarks
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_reviews');
    }
};
