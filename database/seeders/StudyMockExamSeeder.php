<?php

namespace Database\Seeders;

use App\Models\Level;
use App\Services\ExamAudioStorage;
use App\Services\Import\ExamImporter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

abstract class StudyMockExamSeeder extends Seeder
{
    protected const DATASET = '';

    public function run(ExamAudioStorage $audio, ExamImporter $importer): void
    {
        $exam = File::json(database_path('data/exams/'.static::DATASET.'-mock.json'));
        foreach ($exam['parts'] as &$part) {
            foreach ($part['questions'] as &$question) {
                if (isset($question['audio_path'])) {
                    $question['audio_path'] = $audio->upload(base_path('examples/listening/'.static::DATASET.'/'.$question['audio_path']));
                }
            }
            unset($question);
        }
        unset($part);

        DB::transaction(function () use ($exam, $importer): void {
            $level = Level::query()->where('code', $exam['level'])->lockForUpdate()->firstOrFail();
            $template = $level->examTemplates()->where('name', 'JLPT '.$exam['level'])->firstOrFail();

            if (! $template->exams()->where('title', $exam['title'])->exists()) {
                $importer->import($exam, publish: true);
            }
        }, attempts: 3);
    }
}
