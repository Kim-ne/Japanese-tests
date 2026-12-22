<?php

namespace Database\Seeders;

use App\Models\Level;
use Illuminate\Database\Seeder;

class LevelSeeder extends Seeder
{
    public function run(): void
    {
        $codes = array_reverse(array_keys(config('jlpt.levels')));

        foreach ($codes as $index => $code) {
            Level::query()->firstOrCreate(
                ['code' => $code],
                ['name' => "JLPT {$code}", 'sort_order' => $index + 1],
            );
        }
    }
}
