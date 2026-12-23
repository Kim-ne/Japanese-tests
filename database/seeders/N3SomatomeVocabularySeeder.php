<?php

namespace Database\Seeders;

use App\Enums\BookSkill;
use App\Models\Book;
use App\Models\Level;
use App\Services\Import\LessonImporter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class N3SomatomeVocabularySeeder extends Seeder
{
    public function run(LessonImporter $importer): void
    {
        $days = File::json(database_path('data/study/n3-somatome-vocab.json'));

        DB::transaction(function () use ($days, $importer): void {
            $level = Level::query()->where('code', 'N3')->lockForUpdate()->firstOrFail();
            $book = $level->books()->firstOrCreate(
                ['code' => Book::N3_SOMATOME_VOCAB],
                ['title' => 'Từ vựng N3 theo Sōmatome', 'skill' => BookSkill::Vocab, 'sort_order' => 0],
            );
            $existing = $book->lessons()->pluck('number')->all();

            foreach ($days as $index => $day) {
                $number = $index + 1;
                if (in_array($number, $existing, true)) {
                    continue;
                }

                $importer->import([
                    ...$day,
                    'level' => 'N3',
                    'book' => ['code' => $book->code],
                    'number' => $number,
                ]);
            }
        }, attempts: 3);
    }
}
