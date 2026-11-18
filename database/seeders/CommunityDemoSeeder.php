<?php

namespace Database\Seeders;

use App\Models\Area;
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
        $this->call(AreaSeeder::class);
        $area = fn (string $name) => Area::where('area_name', $name)->value('id');

        $dola = User::firstOrCreate(['email' => 'dola@shondhan.test'], ['name' => 'Nishat Dola', 'password' => 'password']);
        $rahim = User::firstOrCreate(['email' => 'rahim@shondhan.test'], ['name' => 'Rahim Uddin', 'password' => 'password']);
        $sadia = User::firstOrCreate(['email' => 'sadia@shondhan.test'], ['name' => 'Sadia Akter', 'password' => 'password']);

        // ---- F14: communities and discussions ----
        $mirpur = Community::firstOrCreate(['name' => 'Mirpur Shondhan Group'], [
            'area_id' => $area('Mirpur'),
            'description' => 'Residents of Mirpur helping each other find missing people and share safety updates.',
            'created_by' => $dola->id,
        ]);
        $mirpur->members()->syncWithoutDetaching([$dola->id, $rahim->id, $sadia->id]);

        $others = [
            ['Dhanmondi Helpers', 'Dhanmondi', $sadia],
            ['Uttara Volunteers', 'Uttara', $rahim],
            ['Mohammadpur Watch', 'Mohammadpur', $rahim],
        ];
        foreach ($others as [$name, $areaName, $creator]) {
            $c = Community::firstOrCreate(['name' => $name], [
                'area_id' => $area($areaName),
                'description' => "Community group for people living in {$areaName}.",
                'created_by' => $creator->id,
            ]);
            $c->members()->syncWithoutDetaching([$creator->id]);
        }
        Community::where('name', 'Dhanmondi Helpers')->first()->members()->syncWithoutDetaching([$dola->id]);

        if ($mirpur->discussions()->doesntExist()) {
            $d = $mirpur->discussions()->create([
                'user_id' => $rahim->id,
                'body' => 'Search drive this Friday after Asr near Mirpur 10. Who can cover Kazipara?',
            ]);
            $d->replies()->create(['user_id' => $sadia->id, 'body' => 'I can cover Kazipara with two friends.']);
            $d->replies()->create(['user_id' => $dola->id, 'body' => 'I created the drive page, please volunteer there.']);

            $mirpur->discussions()->create([
                'user_id' => $sadia->id,
                'body' => 'Please share the case of Rafi. Someone saw a boy matching his description near the metro this morning.',
            ]);
        }

        // ---- F15: a search drive with zones ----
        if (SearchDrive::where('title', 'Search for Rafi, Mirpur 10')->doesntExist()) {
            $drive = SearchDrive::create([
                'title' => 'Search for Rafi, Mirpur 10',
                'area_id' => $area('Mirpur'),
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
