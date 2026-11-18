<?php

namespace Database\Seeders;

use App\Models\Area;
use Illuminate\Database\Seeder;

// Fills the areas table. Run: php artisan db:seed --class=AreaSeeder
class AreaSeeder extends Seeder
{
    public function run(): void
    {
        $thanas = [
            'Adabor', 'Badda', 'Banani', 'Cantonment', 'Dhanmondi', 'Gulshan',
            'Hazaribagh', 'Jatrabari', 'Kafrul', 'Kamrangirchar', 'Khilgaon',
            'Lalbagh', 'Mirpur', 'Mohammadpur', 'Motijheel', 'Pallabi',
            'Ramna', 'Rampura', 'Sabujbagh', 'Shah Ali', 'Shyampur', 'Tejgaon',
            'Uttara', 'Uttarkhan', 'Wari',
        ];

        foreach ($thanas as $thana) {
            Area::firstOrCreate(
                ['area_name' => $thana],
                ['thana' => $thana, 'district' => 'Dhaka']
            );
        }
    }
}
