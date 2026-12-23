<?php

namespace Database\Seeders;

use App\Enums\BookSkill;
use App\Models\Level;
use App\Services\Import\LessonImporter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class N5GrammarSeeder extends Seeder
{
    public const BOOK_CODE = 'study_n5_minna_grammar';

    public function run(LessonImporter $importer): void
    {
        $lessons = File::json(database_path('data/study/n5-grammar.json'));

        DB::transaction(function () use ($importer, $lessons): void {
            $level = Level::query()->where('code', 'N5')->lockForUpdate()->firstOrFail();
            $book = $level->books()->firstOrCreate(
                ['code' => self::BOOK_CODE],
                ['title' => 'Ngữ pháp N5 theo Minna no Nihongo I', 'skill' => BookSkill::Grammar, 'sort_order' => 2],
            );
            $existingLessons = $book->lessons()->get()->keyBy('number');

            foreach ($lessons as $index => $lesson) {
                $number = $index + 1;

                if (! $existingLessons->has($number)) {
                    $importer->import([
                        'level' => $level->code,
                        'book' => ['code' => $book->code],
                        'number' => $number,
                        'title' => $lesson['title'],
                        'grammar' => $lesson['grammar'],
                    ]);
                } else {
                    $importer->appendMissingGrammar($existingLessons->get($number), $lesson['grammar']);
                }
            }
        }, attempts: 3);
    }
}
