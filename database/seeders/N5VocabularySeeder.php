<?php

namespace Database\Seeders;

use App\Enums\BookSkill;
use App\Models\Level;
use App\Services\Import\LessonImporter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class N5VocabularySeeder extends Seeder
{
    public const BOOK_CODE = 'study_n5_minna_vocab';

    public function run(LessonImporter $importer): void
    {
        $lessons = File::json(database_path('data/study/n5-vocabulary.json'));

        DB::transaction(function () use ($importer, $lessons): void {
            $level = Level::query()->where('code', 'N5')->lockForUpdate()->firstOrFail();
            $book = $level->books()->firstOrCreate(
                ['code' => self::BOOK_CODE],
                ['title' => 'Từ vựng N5 theo Minna no Nihongo I', 'skill' => BookSkill::Vocab, 'sort_order' => 1],
            );
            $existingNumbers = $book->lessons()->pluck('number')->all();

            foreach ($lessons as $index => $lesson) {
                $number = $index + 1;

                if (! in_array($number, $existingNumbers, true)) {
                    $importer->import([
                        'level' => $level->code,
                        'book' => ['code' => $book->code],
                        'number' => $number,
                        'title' => $lesson['title'],
                        'vocabulary' => $lesson['vocabulary'],
                    ]);
                }
            }
        }, attempts: 3);
    }
}
