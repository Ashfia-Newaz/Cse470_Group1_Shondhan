<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// F5: Reunion Stories. Column names follow the class diagram (ReunionStory class).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reunion_stories', function (Blueprint $table) {
            $table->id();                                                                     // story_id
            $table->foreignId('case_id')->unique()->constrained('missing_cases')->cascadeOnDelete(); // one story per case
            $table->foreignId('submitted_by')->constrained('users')->cascadeOnDelete();       // submitted_by
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); // approved_by
            $table->string('title', 150);                                                     // title
            $table->text('content');                                                          // content
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');  // status

            // Extra columns (not in the diagram yet):
            $table->string('rejection_reason', 500)->nullable();                              // shown to the family
            $table->timestamp('approved_at')->nullable();                                     // front page order

            $table->timestamps();
            $table->index(['status', 'approved_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reunion_stories');
    }
};
