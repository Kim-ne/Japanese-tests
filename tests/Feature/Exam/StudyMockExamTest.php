<?php

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use Database\Seeders\SampleN1ExamSeeder;
use Database\Seeders\SampleN2ExamSeeder;
use Database\Seeders\SampleN3ExamSeeder;
use Database\Seeders\SampleN4ExamSeeder;
use Database\Seeders\SampleN5MinnaExamSeeder;
use Illuminate\Support\Facades\Storage;

it('publishes each study mock once and scores its timed sections', function (string $level, string $title, string $seeder, array $minutes, array $counts, array $groupResults) {
    Storage::fake('exam_audio');
    $this->seed();
    $this->seed($seeder);
    $this->seed($seeder);
    $exam = Exam::query()->where('title', $title)->sole();
    expect($exam->template->level->code)->toBe($level);
    $sections = $exam->template->examSections()->orderBy('sort_order')->get();
    $questions = $exam->questions()->with(['part', 'options'])->orderBy('id')->get();
    expect($sections->pluck('duration_min')->all())->toBe($minutes)
        ->and($questions)->toHaveCount(array_sum($counts))
        ->and(Storage::disk('exam_audio')->allFiles())->toHaveCount($counts[array_key_last($counts)]);
    $this->get(route('exams.index'))->assertOk()->assertSee($exam->title);

    $user = User::factory()->create();
    $this->travelTo(now()->startOfSecond());
    $this->actingAs($user)->post(route('exams.start', $exam))->assertRedirect();
    $attempt = ExamAttempt::query()->sole();
    $audioQuestion = $questions->firstWhere('audio_path', '!=', null);
    $audioUrl = route('attempts.sections.audio', [$attempt, $sections->last(), 'question', $audioQuestion]);
    $this->get($audioUrl)->assertNotFound();

    foreach ($sections as $index => $section) {
        $active = $attempt->activeSection()->sole();
        expect($active->section_id)->toBe($section->id)
            ->and($active->expires_at->equalTo(now()->addMinutes($section->duration_min)))->toBeTrue();
        $current = $questions->where('part.section_id', $section->id)->values();
        expect($current)->toHaveCount($counts[$index]);

        $page = $this->get(route('attempts.sections.show', [$attempt, $section]))->assertOk()->assertDontSee('is_correct');
        if ($section->has_audio) {
            $page->assertSee('<audio', escape: false)->assertDontSee($audioQuestion->audio_path);
            foreach ($current as $question) {
                $this->get(route('attempts.sections.audio', [$attempt, $section, 'question', $question]), ['Range' => 'bytes=0-63'])
                    ->assertStatus(206)->assertHeader('Content-Type', 'audio/mp4');
            }
        }

        foreach ($current as $position => $question) {
            $wrong = $position === 0 && ($index === 0 || $section->has_audio);
            $choice = $question->options->firstWhere('is_correct', ! $wrong);
            $this->postJson(route('attempts.answers.store', $attempt), [
                'question_id' => $question->id,
                'option_id' => $choice->id,
            ])->assertNoContent();
        }
        $this->travel(1)->minute();
        $this->post(route('attempts.sections.submit', [$attempt, $section]))->assertRedirect();
    }

    $total = array_sum(array_column($groupResults, 0));
    expect($attempt->fresh()->total_score)->toBe($total)
        ->and($attempt->fresh()->passed)->toBeTrue();
    $result = $this->get(route('attempts.show', $attempt))->assertOk()->assertSee($total.' / 180');
    foreach ($groupResults as [$score, $maximum]) {
        $result->assertSee($score.' / '.$maximum);
    }
    $this->get(route('attempts.review', $attempt))->assertOk()->assertSee($audioQuestion->explanation);
    $this->get($audioUrl)->assertNotFound();
})->with([
    'N1' => ['N1', 'Thi thử N1 · Ôn tập 8 chủ đề', SampleN1ExamSeeder::class, [110, 55], [23, 7], [[56, 60], [60, 60], [51, 60]]],
    'N2' => ['N2', 'Thi thử N2 · Ôn tập 8 chủ đề', SampleN2ExamSeeder::class, [105, 50], [18, 6], [[55, 60], [60, 60], [50, 60]]],
    'N3' => ['N3', 'Thi thử N3 · Ôn tập 12 chủ đề', SampleN3ExamSeeder::class, [30, 70, 40], [12, 16, 10], [[57, 60], [60, 60], [54, 60]]],
    'N4' => ['N4', 'Thi thử N4 · Ôn tập Minna II', SampleN4ExamSeeder::class, [25, 55, 35], [12, 14, 8], [[115, 120], [53, 60]]],
    'N5' => ['N5', 'Thi thử N5 · Ôn tập Minna I', SampleN5MinnaExamSeeder::class, [20, 40, 30], [10, 12, 8], [[115, 120], [53, 60]]],
]);
