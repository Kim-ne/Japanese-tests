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
                $existingLessons = $book->lessons()->get()->keyBy('number');
                $lessons = File::json(database_path("data/study/{$code}.json"));

                foreach ($lessons as $index => $lesson) {
                    $number = $index + 1;
                    if (! $existingLessons->has($number)) {
                        $importer->import([...$lesson, 'level' => $levelCode, 'book' => ['code' => $book->code], 'number' => $number]);
                    } elseif ($levelCode === 'N5') {
                        $importer->appendMissingGrammar($existingLessons->get($number), $lesson['grammar']);
                    }
                }
            }
        }, attempts: 3);

        $this->call([N5VocabularySeeder::class, N5GrammarSeeder::class, N5KanjiSeeder::class, N4MinnaSeeder::class, N3CourseSeeder::class, N3SomatomeVocabularySeeder::class, N2CourseSeeder::class, N1CourseSeeder::class]);
    }
}
