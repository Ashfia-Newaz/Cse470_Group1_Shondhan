<?php

namespace Database\Seeders;

use App\Models\Community;
use App\Models\SearchDrive;
use App\Models\User;
use Illuminate\Database\Seeder;

// Demo data for F14 and F15.
// Run: php artisan db:seed --class=CommunityDemoSeeder
// All demo users have the password: password
class CommunityDemoSeeder extends Seeder
{
    public function run(): void
    {
        $dola = User::firstOrCreate(['email' => 'dola@shondhan.test'], ['name' => 'Nishat Dola', 'password' => 'password']);
        $rahim = User::firstOrCreate(['email' => 'rahim@shondhan.test'], ['name' => 'Rahim Uddin', 'password' => 'password']);
        $sadia = User::firstOrCreate(['email' => 'sadia@shondhan.test'], ['name' => 'Sadia Akter', 'password' => 'password']);

        // ---- F14: communities and discussions ----
        $mirpur = Community::firstOrCreate(['name' => 'Mirpur Neighbours'], [
            'area' => 'Mirpur',
            'description' => 'Residents of Mirpur helping each other find missing people and share safety updates.',
            'created_by' => $dola->id,
        ]);
        $mirpur->members()->syncWithoutDetaching([$dola->id, $rahim->id, $sadia->id]);

        $uttara = Community::firstOrCreate(['name' => 'Uttara Watch'], [
            'area' => 'Uttara',
            'description' => 'Community watch group for Uttara sectors 1 to 14.',
            'created_by' => $rahim->id,
        ]);
        $uttara->members()->syncWithoutDetaching([$rahim->id]);

        if ($mirpur->discussions()->doesntExist()) {
            $d = $mirpur->discussions()->create([
                'user_id' => $rahim->id,
                'title' => 'Volunteers needed near Mirpur 10 this Friday',
                'body' => 'A search drive is planned after Jummah. Please reply if you can join.',
            ]);
            $d->replies()->create(['user_id' => $sadia->id, 'body' => 'I can join with two friends.']);
            $d->replies()->create(['user_id' => $dola->id, 'body' => 'I created the drive page, please volunteer there.']);
        }

        // ---- F15: a search drive with zones ----
        if (SearchDrive::where('title', 'Search for Rafi, Mirpur 10')->doesntExist()) {
            $drive = SearchDrive::create([
                'title' => 'Search for Rafi, Mirpur 10',
                'area' => 'Mirpur',
                'drive_date' => now()->addDays(3)->toDateString(),
                'meeting_point' => 'Mirpur 10 roundabout',
                'description' => 'Rafi (12) was last seen near the Mirpur 10 metro station.',
                'organizer_id' => $dola->id,
            ]);
            $drive->volunteers()->attach([$rahim->id, $sadia->id]);

            $drive->zones()->create(['name' => 'Metro station area', 'assigned_to' => $rahim->id, 'is_covered' => true, 'covered_at' => now()]);
            $drive->zones()->create(['name' => 'Block C market', 'assigned_to' => $sadia->id]);
            $drive->zones()->create(['name' => 'Bus stand']);
            $drive->refreshStatus(); // 1 of 3 covered -> ongoing
        }
    }
}
