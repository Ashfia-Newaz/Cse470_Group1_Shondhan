<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// F15: Search Drive Management
return new class extends Migration
{
    public function up(): void
    {
        // A planned physical search in one area
        Schema::create('search_drives', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('area_id')->constrained();
            $table->text('description')->nullable();
            $table->date('drive_date');
            $table->string('meeting_point')->nullable();
            $table->string('status')->default('planned'); // planned | ongoing | completed
            $table->foreignId('organizer_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        // Pivot table: users who volunteered for a drive (many-to-many)
        Schema::create('search_drive_volunteers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('search_drive_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['search_drive_id', 'user_id']);
        });

        // Named zones inside a drive (a list instead of drawing on a map)
        Schema::create('search_zones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('search_drive_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_covered')->default(false);
            $table->timestamp('covered_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_zones');
        Schema::dropIfExists('search_drive_volunteers');
        Schema::dropIfExists('search_drives');
    }
};
