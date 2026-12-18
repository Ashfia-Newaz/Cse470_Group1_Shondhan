<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// F13: Follow System (class diagram: Follow)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('follows', function (Blueprint $table) {
            $table->id();                                                         // follow_id
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();       // who follows
            $table->string('target_type');                                       // case | area | user
            $table->unsignedBigInteger('target_id');                             // id of that case, area or user
            $table->timestamps();

            $table->unique(['user_id', 'target_type', 'target_id']);             // follow once only
            $table->index(['target_type', 'target_id']);                         // fast "who follows this?" (F20)
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('follows');
    }
};
