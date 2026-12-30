<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CustomersTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // No hardcoded passwords: set SEED_ADMIN_PASSWORD in .env, or a
        // random one is generated and printed once here. Rotate any old
        // seeded passwords that were ever committed to git history.
        $seedPassword = env('SEED_ADMIN_PASSWORD') ?: \Illuminate\Support\Str::random(16);
        if (!env('SEED_ADMIN_PASSWORD')) {
            $this->command?->warn('Seeded users password (shown once): ' . $seedPassword);
        }
        DB::table('customers')->truncate();
        DB::table('customers')->insert([
            'name' => 'jordantsap',
            // 'image' => 'http://www.soundslikebranding.com/imgs/blogpost_custvsfan.gif',
            'email' => 'jordantsap@hotmail.gr',
            'password' => bcrypt($seedPassword),
            'city' => 'Kavala',
            'province' => 'An Makedonia',
            'address' => 'N.Karvali',
            'postalcode' => '64006',
            'phone' => '6958976581',
            'otherinfo' => 'Apenanti apo to gipedo',
        ]);
    }
}
