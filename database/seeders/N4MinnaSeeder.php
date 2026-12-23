<?php

namespace Database\Seeders;

use App\Enums\BookSkill;
use App\Models\Book;
use App\Models\Lesson;
use App\Models\Level;
use App\Services\Import\LessonImporter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class N4MinnaSeeder extends Seeder
{
    public function run(LessonImporter $importer): void
    {
        $lessons = File::json(database_path('data/study/n4-minna.json'));
        $sections = [
            'vocab' => ['vocabulary', 'Từ vựng', 1],
            'grammar' => ['grammar', 'Ngữ pháp', 2],
            'kanji' => ['kanji', 'Hán tự', 3],
        ];

        DB::transaction(function () use ($importer, $lessons, $sections): void {
            $level = Level::query()->where('code', 'N4')->lockForUpdate()->firstOrFail();

            foreach ($sections as $skill => [$field, $title, $order]) {
                $book = $level->books()->firstOrCreate(
                    ['code' => Book::N4_MINNA_BOOK_CODES[$skill]],
                    ['title' => $title.' N4 theo Minna no Nihongo II', 'skill' => BookSkill::from($skill), 'sort_order' => $order],
                );
                $existingLessons = $book->lessons()->get()->keyBy('number');

                foreach ($lessons as $lesson) {
                    if (! $existingLessons->has($lesson['number'])) {
                        $importer->import([
                            'level' => $level->code,
                            'book' => ['code' => $book->code],
                            'number' => $lesson['number'],
                            'title' => $lesson['title'],
                            $field => $lesson[$field],
                        ]);
                    } elseif ($field === 'vocabulary') {
                        $this->appendVocabulary($existingLessons->get($lesson['number']), $lesson[$field]);
                    } elseif ($field === 'grammar') {
                        $importer->appendMissingGrammar($existingLessons->get($lesson['number']), $lesson[$field]);
                    } elseif ($field === 'kanji') {
                        $importer->appendMissingKanji($existingLessons->get($lesson['number']), $lesson[$field]);
                    }
                }
            }
        }, attempts: 3);
    }

    private function appendVocabulary(Lesson $lesson, array $words): void
    {
        $existing = $lesson->vocabularies()->get();
        $known = $existing->groupBy('word');
        $order = $existing->max('sort_order') ?? 0;

        foreach ($words as $word) {
            if ($known->get($word['word'])?->contains('reading', $word['reading'])) {
                continue;
            }

            $lesson->vocabularies()->create([...$word, 'sort_order' => ++$order]);
        }
    }
}
