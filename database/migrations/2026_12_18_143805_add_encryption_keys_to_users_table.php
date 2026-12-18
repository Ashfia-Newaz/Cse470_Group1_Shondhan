
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Public key used by other users to encrypt messages
            $table->longText('public_key')->nullable();

            // Encrypted private key (never stored as plaintext)
            $table->longText('encrypted_private_key')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'public_key',
                'encrypted_private_key',
            ]);
        });
    }
};
