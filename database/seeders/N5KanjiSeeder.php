<?php

namespace Database\Seeders;

use App\Enums\BookSkill;
use App\Models\Level;
use App\Services\Import\LessonImporter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class N5KanjiSeeder extends Seeder
{
    public const BOOK_CODE = 'study_n5_minna_kanji';

    public function run(LessonImporter $importer): void
    {
        $assignments = File::json(database_path('data/study/n5-kanji-minna.json'));
        $vocabulary = File::json(database_path('data/study/n5-vocabulary.json'));
        $characters = collect(File::json(database_path('data/study/n5-kanji.json')))
            ->pluck('kanji')->collapse()->keyBy('character');

        DB::transaction(function () use ($importer, $assignments, $vocabulary, $characters): void {
            $level = Level::query()->where('code', 'N5')->lockForUpdate()->firstOrFail();
            $level->books()->where('code', 'study_n5_kanji')->where('sort_order', 1)->update(['sort_order' => 4]);
            $book = $level->books()->firstOrCreate(
                ['code' => self::BOOK_CODE],
                ['title' => 'Hán tự N5 theo Minna no Nihongo I', 'skill' => BookSkill::Kanji, 'sort_order' => 3],
            );
            $existingNumbers = $book->lessons()->pluck('number')->all();

            foreach ($assignments as $index => $entries) {
                $number = $index + 1;

                if (! in_array($number, $existingNumbers, true)) {
                    $kanji = array_map(function (array $entry) use ($characters): array {
                        $content = $characters[$entry['character']];
                        $example = $entry['example'];
                        $content['words'] = collect([$example, ...$content['words']])->uniqueStrict('word')->values()->all();

                        return $content;
                    }, $entries);

                    $importer->import([
                        'level' => $level->code,
                        'book' => ['code' => $book->code],
                        'number' => $number,
                        'title' => $vocabulary[$index]['title'],
                        'kanji' => $kanji,
                    ]);
                }
            }
        }, attempts: 3);
    }
}
