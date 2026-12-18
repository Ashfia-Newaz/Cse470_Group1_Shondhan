<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// F10: User Profile and Helper Points. Follows the class diagram:
// User.helper_points and the HelperPointTransaction class.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('helper_points')->default(0);                                 // helper_points
        });

        Schema::create('helper_point_transactions', function (Blueprint $table) {
            $table->id();                                                                         // transaction_id
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();                       // user_id
            $table->foreignId('sighting_id')->nullable()->constrained('sightings')->nullOnDelete(); // sighting_id
            $table->foreignId('tip_id')->nullable()->constrained('case_tips')->nullOnDelete();    // tip_id
            $table->integer('points');                                                            // points
            $table->string('reason');                                                             // reason
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('helper_point_transactions');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('helper_points');
        });
    }
};
