<?php

namespace Database\Seeders;

use App\Enums\BookSkill;
use App\Models\Book;
use App\Models\Level;
use App\Services\Import\LessonImporter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class N3CourseSeeder extends Seeder
{
    public function run(LessonImporter $importer): void
    {
        $lessons = File::json(database_path('data/study/n3-course.json'));
        $sections = [
            'vocab' => ['vocabulary', 'Từ vựng'],
            'grammar' => ['grammar', 'Ngữ pháp'],
            'kanji' => ['kanji', 'Kanji'],
        ];

        DB::transaction(function () use ($sections, $lessons, $importer): void {
            $level = Level::query()->where('code', 'N3')->lockForUpdate()->firstOrFail();
            foreach ($sections as $skill => [$field, $title]) {
                $book = $level->books()->firstOrCreate(
                    ['code' => Book::N3_COURSE_BOOK_CODES[$skill]],
                    ['title' => $title.' N3 theo chủ đề', 'skill' => BookSkill::from($skill), 'sort_order' => 1],
                );
                $existing = $book->lessons()->pluck('number')->all();
                foreach ($lessons as $lesson) {
                    if (in_array($lesson['number'], $existing, true)) {
                        continue;
                    }

                    $importer->import([
                        'level' => 'N3',
                        'book' => ['code' => $book->code],
                        'number' => $lesson['number'],
                        'title' => $lesson['title'],
                        $field => $lesson[$field],
                    ]);
                }
            }
        }, attempts: 3);
    }
}
