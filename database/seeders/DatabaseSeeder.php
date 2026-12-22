<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(fn () => $this->call([
            LevelSeeder::class,
            BookSeeder::class,
            SampleN5ContentSeeder::class,
            ExamTemplateSeeder::class,
            SampleN5ExamSeeder::class,
        ]));
    }
}
