<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// F1: a case now links to the areas table (area_id) instead of free text
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('missing_cases', function (Blueprint $table) {
            $table->dropColumn('last_seen_area');
            $table->foreignId('area_id')->nullable()->after('photo')->constrained('areas');
        });
    }

    public function down(): void
    {
        Schema::table('missing_cases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('area_id');
            $table->string('last_seen_area')->nullable();
        });
    }
};
