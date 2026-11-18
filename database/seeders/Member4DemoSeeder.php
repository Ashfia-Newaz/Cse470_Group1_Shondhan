<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

// Run: php artisan db:seed --class=Member4DemoSeeder
// Both accounts use the password: password
class Member4DemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(['email' => 'admin@shondhan.test'], ['name' => 'Shondhan Admin', 'password' => 'password']);
        $admin->forceFill(['role' => 'admin', 'is_verified' => true])->save();

        $official = User::firstOrCreate(['email' => 'official@shondhan.test'], ['name' => 'SI Karim (Demo)', 'password' => 'password']);
        $official->forceFill(['role' => 'official', 'is_verified' => true])->save();
    }
}
