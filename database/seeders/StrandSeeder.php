<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StrandSeeder extends Seeder
{
    public function run(): void
    {
        // Skip if strands already exist
        if (DB::table('strands')->count() > 0) return;

        $now = now();

        DB::table('strands')->insert([
            [
                'code'       => 'STEM',
                'name'       => 'Science, Technology, Engineering, and Mathematics',
                'graduates'  => 0,
                'icon'       => 'fa-flask',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code'       => 'ABM',
                'name'       => 'Accountancy, Business, and Management',
                'graduates'  => 0,
                'icon'       => 'fa-briefcase',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code'       => 'HUMSS',
                'name'       => 'Humanities and Social Sciences',
                'graduates'  => 0,
                'icon'       => 'fa-book-open',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code'       => 'GAS',
                'name'       => 'General Academic Strand',
                'graduates'  => 0,
                'icon'       => 'fa-graduation-cap',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code'       => 'TVL',
                'name'       => 'Technical-Vocational-Livelihood',
                'graduates'  => 0,
                'icon'       => 'fa-screwdriver-wrench',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }
}