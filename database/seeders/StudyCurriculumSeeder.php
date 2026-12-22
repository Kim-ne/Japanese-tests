<?php

namespace Database\Seeders;

use App\Enums\BookSkill;
use App\Models\Level;
use App\Services\Import\LessonImporter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class StudyCurriculumSeeder extends Seeder
{
    public function run(LessonImporter $importer): void
    {
        DB::transaction(function () use ($importer): void {
            foreach (array_keys(config('jlpt.levels')) as $levelCode) {
                $level = Level::query()->where('code', $levelCode)->lockForUpdate()->firstOrFail();
                $code = strtolower($levelCode);
                $book = $level->books()->firstOrCreate(
                    ['code' => "study_{$code}"],
                    ['title' => "Ôn tập {$levelCode} theo chủ đề", 'skill' => BookSkill::Mixed, 'sort_order' => 0],
                );
                $existingNumbers = $book->lessons()->pluck('number')->all();
                $lessons = File::json(database_path("data/study/{$code}.json"));

                foreach ($lessons as $index => $lesson) {
                    $number = $index + 1;
                    if (! in_array($number, $existingNumbers, true)) {
                        $importer->import([...$lesson, 'level' => $levelCode, 'book' => ['code' => $book->code], 'number' => $number]);
                    }
                }
            }
        }, attempts: 3);
    }
}
