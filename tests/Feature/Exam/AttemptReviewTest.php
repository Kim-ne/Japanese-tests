<?php

use App\Enums\ExamAttemptStatus;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use Database\Seeders\SampleN5ExamSeeder;

beforeEach(function () {
    $this->seed();
    $this->exam = Exam::query()->where('title', SampleN5ExamSeeder::TITLE)->firstOrFail();
    $this->sections = $this->exam->template->examSections()->where('has_audio', false)->orderBy('sort_order')->get();
    $this->user = User::factory()->create();
});

it('shows the signed-in user only their attempts, including old and unfinished attempts', function () {
    $this->actingAs($this->user);
    $this->get(route('attempts.index'))->assertOk()->assertSee('Bạn chưa làm đề thi thử nào.');
    $this->post(route('exams.start', $this->exam));
    $ongoing = $this->user->examAttempts()->sole();
    $done = ExamAttempt::factory()->for($this->user)->for($this->exam)->create([
        'status' => ExamAttemptStatus::AutoSubmitted,
        'started_at' => now()->subDay(),
        'submitted_at' => now()->subDay()->addHour(),
        'total_score' => 40,
    ]);
    $done->groupScores()->create([
        'score_group_id' => $this->exam->template->scoreGroups()->where('code', 'language_knowledge_reading')->firstOrFail()->id,
        'earned_points' => 2,
        'total_points' => 6,
        'scaled_score' => 40,
        'passed_group' => true,
    ]);
    $foreignExam = $this->exam->template->exams()->create(['title' => 'Đề riêng của người khác', 'is_published' => false]);
    $foreign = ExamAttempt::factory()->for($foreignExam, 'exam')->create([
        'status' => ExamAttemptStatus::Submitted,
        'total_score' => 73,
        'submitted_at' => now(),
    ]);

    $this->get(route('attempts.index'))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertSeeInOrder(['Đang làm', '40 / 120', 'Chưa đủ nhóm điểm', 'Tự nộp do hết giờ'])
        ->assertSee(route('attempts.sections.show', [$ongoing, $this->sections[0]]))
        ->assertSee(route('attempts.show', $done))
        ->assertDontSee($foreignExam->title)
        ->assertDontSee(route('attempts.show', $foreign));
    $this->get(route('attempts.show', $done))->assertOk()->assertSee('40 / 120')
        ->assertSee(route('attempts.review', [$done, 'filter' => 'wrong']));
    $this->get(route('attempts.show', $foreign))->assertNotFound();
    $this->get(route('attempts.review', [$foreign, 'filter' => 'wrong']))->assertNotFound();
});

it('keeps the review locked until the final section has been submitted', function () {
    $this->post(route('exams.start', $this->exam))->assertRedirect(route('login'));
    $this->actingAs($this->user)->post(route('exams.start', $this->exam));
    $attempt = $this->user->examAttempts()->sole();
    $review = route('attempts.review', [$attempt, 'filter' => 'all']);

    $this->get($review)->assertNotFound();
    $this->post(route('attempts.sections.submit', [$attempt, $this->sections[0]]));
    $this->get($review)->assertNotFound();
    $this->get(route('attempts.show', $attempt))->assertNotFound();
    $this->post(route('attempts.sections.submit', [$attempt, $this->sections[1]]));
    $this->get($review)->assertOk()->assertSee('Chưa chọn đáp án');

    auth()->logout();
    $this->get(route('attempts.index'))->assertRedirect(route('login'));
    $this->get($review)->assertRedirect(route('login'));
});

it('shows selected and correct answers for this attempt and treats blanks as wrong', function () {
    $this->actingAs($this->user)->post(route('exams.start', $this->exam));
    $attempt = $this->user->examAttempts()->sole();
    [$right, $wrong] = $this->exam->questions()->whereHas('part', fn ($parts) => $parts->where('section_id', $this->sections[0]->id))
        ->orderBy('sort_order')->get()->values()->all();
    $unanswered = $this->exam->questions()->whereHas('part', fn ($parts) => $parts->where('section_id', $this->sections[1]->id))->firstOrFail();
    $rightOption = $right->options()->where('is_correct', true)->firstOrFail();
    $selectedOption = $wrong->options()->where('is_correct', false)->orderByDesc('label')->firstOrFail();
    $correctOption = $wrong->options()->where('is_correct', true)->firstOrFail();

    $this->postJson(route('attempts.answers.store', $attempt), ['question_id' => $right->id, 'option_id' => $rightOption->id])->assertNoContent();
    $this->postJson(route('attempts.answers.store', $attempt), ['question_id' => $wrong->id, 'option_id' => $selectedOption->id])->assertNoContent();
    $this->post(route('attempts.sections.submit', [$attempt, $this->sections[0]]));
    $this->post(route('attempts.sections.submit', [$attempt, $this->sections[1]]));

    $foreignAttempt = ExamAttempt::factory()->for($this->exam)->create(['status' => ExamAttemptStatus::Submitted]);
    $foreignAttempt->answers()->create([
        'question_id' => $unanswered->id,
        'option_id' => $unanswered->options()->where('is_correct', true)->firstOrFail()->id,
        'is_correct' => true,
        'answered_at' => now(),
    ]);

    $this->get(route('attempts.review', [$attempt, 'filter' => 'wrong']))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertDontSee($right->content)
        ->assertSee($wrong->content)
        ->assertSee($unanswered->content)
        ->assertSeeInOrder(['Đáp án bạn chọn', $selectedOption->content, 'Đáp án đúng', $correctOption->content, $wrong->explanation])
        ->assertSee('Chưa chọn đáp án');
    $this->get(route('attempts.review', $attempt))->assertOk()->assertDontSee($right->content);
    $this->get(route('attempts.review', [$attempt, 'filter' => 'all']))->assertOk()
        ->assertSeeInOrder([$right->content, $wrong->content, $unanswered->content]);
});
