<?php

use App\Models\Book;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamTemplate;
use App\Models\Level;
use App\Models\User;
use Database\Seeders\SampleN5ExamSeeder;

beforeEach(function () {
    $this->seed();
});

function importFixture(string $name): string
{
    return base_path('examples/import/'.$name);
}

it('seeds template sections and score groups for every level without duplicating existing sections', function () {
    $this->seed();
    expect(ExamTemplate::query()->count())->toBe(5);

    foreach (config('jlpt.levels') as $code => $structure) {
        $level = Level::query()->where('code', $code)->sole();
        $template = $level->examTemplates()->sole();
        expect($template->pass_total_score)->toBe($structure['pass_total_score'])
            ->and($template->examSections()->orderBy('sort_order')->pluck('duration_min')->all())
            ->toBe(array_column(array_values($structure['sections']), 'duration_min'))
            ->and($template->scoreGroups()->pluck('code')->sort()->values()->all())
            ->toBe(collect(array_keys($structure['score_groups']))->sort()->values()->all());
    }

    expect(Exam::query()->where('title', SampleN5ExamSeeder::TITLE)->sole()->questions()->count())->toBe(6);
});

it('imports a new lesson with grammar, vocabulary and both kanji readings', function (string $format) {
    $file = importFixture("lesson-n4.{$format}");
    $this->artisan('jlpt:import', ['kind' => 'lesson', 'file' => $file])->assertSuccessful();
    $book = Book::query()->where('code', 'minna_n4')->sole();
    $lesson = $book->lessons()->sole();
    $kanji = $lesson->kanjis()->sole();

    expect($book->level->code)->toBe('N4')
        ->and($lesson->grammarPoints()->sole()->grammarExamples()->count())->toBe(1)
        ->and($lesson->vocabularies()->count())->toBe(2)
        ->and($kanji->on_readings->pluck('reading')->all())->toBe(['オン', 'イン'])
        ->and($kanji->kun_readings->pluck('reading')->all())->toBe(['おと', 'ね'])
        ->and($kanji->words()->sole()->word)->toBe('物音');
    $this->get(route('study.lessons.show', $lesson))->assertOk()->assertSee($lesson->title);

    $this->artisan('jlpt:import', ['kind' => 'lesson', 'file' => $file])->assertFailed();
    expect($book->lessons()->count())->toBe(1);
})->with(['csv', 'json']);

it('imports and publishes an exam by explicit option and scores both groups', function (string $format) {
    $this->artisan('jlpt:import', ['kind' => 'exam', 'file' => importFixture("exam-n3.{$format}"), '--publish' => true])
        ->assertSuccessful();
    $exam = Exam::query()->where('title', 'Thi thử N3 · Buổi trao đổi sách')->sole();
    expect($exam->template->level->code)->toBe('N3')
        ->and($exam->is_published)->toBeTrue()
        ->and($exam->questions()->count())->toBe(3)
        ->and($exam->passages()->count())->toBe(1);
    $this->get(route('exams.show', $exam))->assertOk()->assertSee('Ngữ pháp và Đọc hiểu');

    $this->actingAs(User::factory()->create())->post(route('exams.start', $exam))->assertRedirect();
    $attempt = ExamAttempt::query()->sole();
    $questions = $exam->questions()->with('part')->get();
    expect($questions->unique('part.section_id'))->toHaveCount(2);

    foreach ($questions->groupBy('part.section_id') as $sectionId => $sectionQuestions) {
        foreach ($sectionQuestions as $question) {
            $correct = $question->options()->where('is_correct', true)->sole();
            $this->postJson(route('attempts.answers.store', $attempt), [
                'question_id' => $question->id, 'option_id' => $correct->id,
            ])->assertNoContent();
        }

        $this->post(route('attempts.sections.submit', [$attempt, $sectionId]))->assertRedirect();
    }

    expect($attempt->fresh()->total_score)->toBe(120)
        ->and($attempt->fresh()->passed)->toBeNull()
        ->and($attempt->groupScores()->count())->toBe(2);
})->with(['csv', 'json']);

it('rejects invalid answer keys and rolls back a partially attempted import', function () {
    $file = tempnam(sys_get_temp_dir(), 'jp-exam-');
    $fixture = file_get_contents(importFixture('exam-n3.json'));

    try {
        $data = json_decode($fixture, true, flags: JSON_THROW_ON_ERROR);
        $data['parts'][2]['questions'][0]['options'] = ['Đáp án 1', 'Đáp án 2'];
        $data['parts'][2]['questions'][0]['correct_option'] = 4;
        file_put_contents($file, json_encode($data, JSON_THROW_ON_ERROR));
        $this->artisan('jlpt:import', ['kind' => 'exam', 'file' => $file, '--format' => 'json'])
            ->expectsOutput('parts.2.questions.0.correct_option: Chỉ chọn một đáp án đúng và số đáp án phải tồn tại.')
            ->assertFailed();

        $level = Level::query()->where('code', 'N3')->sole();
        $level->examTemplates()->sole()->scoreGroups()->where('code', 'reading')->delete();
        file_put_contents($file, $fixture);
        $this->artisan('jlpt:import', ['kind' => 'exam', 'file' => $file, '--format' => 'json'])->assertFailed();

        $this->assertDatabaseCount('exams', 1);
        $this->assertDatabaseCount('questions', 6);
        $this->assertDatabaseCount('question_options', 24);
    } finally {
        unlink($file);
    }
});

it('keeps an exam private unless explicitly published', function () {
    $this->artisan('jlpt:import', ['kind' => 'exam', 'file' => importFixture('exam-n3.json')])->assertSuccessful();
    $exam = Exam::query()->where('title', 'Thi thử N3 · Buổi trao đổi sách')->sole();

    expect($exam->is_published)->toBeFalse();
    $this->get(route('exams.show', $exam))->assertNotFound();
});
