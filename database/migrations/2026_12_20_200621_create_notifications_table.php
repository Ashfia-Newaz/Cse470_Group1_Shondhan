<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();

            // User who will receive the notification
            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            // Notification category
            $table->string('type');

            // Notification message
            $table->text('message');

            // Destination page when notification is clicked
            $table->string('link')->nullable();

            // Read/unread status
            $table->boolean('is_read')->default(false);

            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};