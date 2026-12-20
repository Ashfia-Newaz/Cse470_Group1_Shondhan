
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_reports', function (Blueprint $table) {
            $table->id();

            // User who submitted the report
            $table->foreignId('reporter_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // User being reported
            $table->foreignId('reported_user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // Explanation of the incident
            $table->text('description');

            // Uploaded screenshot evidence
            $table->string('evidence_path');

            // Admin review status
            $table->string('status')->default('pending');

            // Admin who reviewed the report
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Optional admin explanation
            $table->text('admin_note')->nullable();

            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_reports');
    }
};
