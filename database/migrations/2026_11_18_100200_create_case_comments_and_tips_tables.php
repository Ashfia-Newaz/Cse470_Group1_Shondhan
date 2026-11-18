<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// F17: Comments and Anonymous Tips
// case_id has no foreign key on purpose: the missing_cases table is built by Member 1.
// After it exists, you may add the foreign key in a new migration.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('case_comments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('case_id')->index();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('parent_id')->nullable()->index(); // reply to a comment
            $table->text('body');
            $table->boolean('is_anonymous')->default(false);
            $table->timestamps();
        });

        Schema::create('case_tips', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('case_id')->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // kept for admin only
            $table->text('body');
            $table->string('location')->nullable();
            $table->string('contact')->nullable();           // optional, shown to case owner/officials
            $table->boolean('is_anonymous')->default(true);
            $table->string('status')->default('new');        // new | reviewed | useful | dismissed
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_tips');
        Schema::dropIfExists('case_comments');
    }
};
