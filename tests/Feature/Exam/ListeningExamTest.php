<?php

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use App\Services\Import\ExamImporter;
use Database\Seeders\SampleN5ListeningExamSeeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Storage::fake('exam_audio');
    $this->seed();
    $this->seed(SampleN5ListeningExamSeeder::class);
    $this->exam = Exam::query()->where('title', SampleN5ListeningExamSeeder::TITLE)->sole();
    $this->sections = $this->exam->template->examSections()->orderBy('sort_order')->get();
    $this->user = User::factory()->create();
    $this->travelTo(now()->startOfSecond());
});

it('plays authorized listening audio and scores both groups in a complete N5 exam', function () {
    $this->actingAs($this->user)->post(route('exams.start', $this->exam))->assertRedirect();
    $attempt = ExamAttempt::query()->sole();
    expect($attempt->has_full_structure)->toBeTrue();

    $listening = $this->sections->last();
    $questions = $this->exam->questions()->with('part')->get();
    $listenQuestions = $questions->where('part.section_id', $listening->id)->values();
    $question = $listenQuestions->first();
    $passage = $listenQuestions->last()->passage;
    $questionAudio = route('attempts.sections.audio', [$attempt, $listening, 'question', $question]);
    $passageAudio = route('attempts.sections.audio', [$attempt, $listening, 'passage', $passage]);
    $this->get($questionAudio)->assertNotFound();

    foreach ($this->sections as $section) {
        $active = $attempt->activeSection()->sole();
        expect($active->section_id)->toBe($section->id)
            ->and($active->expires_at->equalTo(now()->addMinutes($section->duration_min)))->toBeTrue();

        if ($section->has_audio) {
            $this->get(route('attempts.sections.show', [$attempt, $section]))
                ->assertOk()
                ->assertSee('<audio', escape: false)
                ->assertSee($questionAudio)
                ->assertSee($passageAudio)
                ->assertDontSee($question->audio_path)
                ->assertDontSee('is_correct');
            $this->get($questionAudio)->assertOk()->assertHeader('Content-Type', 'audio/mp4')
                ->assertHeader('Cache-Control', 'no-store, private');
            $this->get($passageAudio, ['Range' => 'bytes=0-63'])->assertStatus(206)
                ->assertHeader('Content-Range', 'bytes 0-63/'.Storage::disk('exam_audio')->size($passage->audio_path));
            $this->get(route('attempts.sections.audio', [$attempt, $section, 'question', $questions->first()]))->assertNotFound();
            $this->actingAs(User::factory()->create())->get($questionAudio)->assertNotFound();
            $this->actingAs($this->user);
        }

        foreach ($questions->where('part.section_id', $section->id) as $currentQuestion) {
            $correct = $currentQuestion->options()->where('is_correct', true)->sole();
            $this->postJson(route('attempts.answers.store', $attempt), [
                'question_id' => $currentQuestion->id, 'option_id' => $correct->id,
            ])->assertNoContent();
        }

        $this->travel(1)->minute();
        $this->post(route('attempts.sections.submit', [$attempt, $section]))->assertRedirect();
    }

    $result = $attempt->fresh();
    expect($result->has_full_structure)->toBeTrue()
        ->and($result->passed)->toBeTrue()
        ->and($result->total_score)->toBe(180)
        ->and($result->groupScores()->whereHas('scoreGroup', fn ($groups) => $groups->where('code', 'listening'))->sole()->scaled_score)->toBe(60);
    $this->get(route('attempts.show', $attempt))->assertOk()->assertSee('180 / 180')->assertSee('60 / 60');
    $this->get($questionAudio)->assertNotFound();
});

it('rejects audio after the listening deadline even before the attempt is submitted', function () {
    $this->actingAs($this->user)->post(route('exams.start', $this->exam));
    $attempt = ExamAttempt::query()->sole();
    foreach ($this->sections->take(2) as $section) {
        $this->post(route('attempts.sections.submit', [$attempt, $section]));
    }

    $current = $attempt->activeSection()->sole();
    $question = $this->exam->questions()->whereNotNull('audio_path')->sole();
    $url = route('attempts.sections.audio', [$attempt, $current->section_id, 'question', $question]);
    $this->get($url)->assertOk();
    $this->travelTo($current->expires_at);
    $this->get($url)->assertNotFound();
});

it('stores verified audio and rejects missing or invalid media in a listening import', function () {
    $this->seed(SampleN5ListeningExamSeeder::class);
    $this->artisan('jlpt:audio', ['file' => base_path('examples/listening/station.m4a')])->assertSuccessful();
    $this->artisan('jlpt:audio', ['file' => base_path('README.md'), '--format' => 'm4a'])->assertFailed();
    expect(Storage::disk('exam_audio')->allFiles())->toHaveCount(2)
        ->and(Exam::query()->where('title', SampleN5ListeningExamSeeder::TITLE)->count())->toBe(1);

    $data = [
        'level' => 'N5',
        'title' => 'Nhập thử đoạn nghe',
        'parts' => [[
            'section' => 'listening', 'score_group' => 'listening', 'mondai_no' => 1,
            'type' => 'listening', 'instruction' => 'Nghe rồi trả lời.',
            'questions' => [['content' => '何時ですか。', 'options' => ['朝', '夜'], 'correct_option' => 1]],
        ]],
    ];

    $importer = app(ExamImporter::class);
    expect(fn () => $importer->import($data, false))->toThrow(ValidationException::class);
    $data['parts'][0]['questions'][0]['audio_path'] = '../station.m4a';
    expect(fn () => $importer->import($data, false))->toThrow(ValidationException::class);
    $data['parts'][0]['questions'][0]['audio_path'] = $this->exam->questions()->whereNotNull('audio_path')->sole()->audio_path;
    $imported = Exam::query()->findOrFail($importer->import($data, true));
    expect($imported->questions()->sole()->audio_path)->toBe($data['parts'][0]['questions'][0]['audio_path']);
});
