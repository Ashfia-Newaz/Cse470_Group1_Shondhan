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
    Schema::table('missing_cases', function (Blueprint $table) {
        $table->text('rejection_reason')->nullable()->after('status');
        $table->timestamp('verified_at')->nullable()->after('rejection_reason');
    });
}

public function down(): void
{
    Schema::table('missing_cases', function (Blueprint $table) {
        $table->dropColumn(['rejection_reason', 'verified_at']);
    });
}
};
