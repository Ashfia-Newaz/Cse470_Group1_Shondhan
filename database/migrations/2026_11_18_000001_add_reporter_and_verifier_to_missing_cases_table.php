<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// F3: who reported the case and who verified it (matches the class diagram)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('missing_cases', function (Blueprint $table) {
            $table->foreignId('reporter_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('missing_cases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reporter_id');
            $table->dropConstrainedForeignId('verified_by');
        });
    }
};
