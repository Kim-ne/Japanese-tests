<?php

namespace Database\Seeders;

use App\Enums\BookSkill;
use App\Models\Book;
use App\Models\Level;
use Illuminate\Database\Seeder;

class BookSeeder extends Seeder
{
    public const N5_SAMPLE_CODE = 'minna_n5';

    public function run(): void
    {
        $level = Level::query()->where('code', 'N5')->firstOrFail();

        Book::query()->firstOrCreate(
            ['code' => self::N5_SAMPLE_CODE],
            [
                'level_id' => $level->id,
                'title' => 'Ôn tập N5 theo chủ đề Minna no Nihongo',
                'skill' => BookSkill::Mixed,
                'sort_order' => 1,
            ],
        );
    }
}
