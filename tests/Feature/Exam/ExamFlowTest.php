<?php

use App\Enums\AttemptSectionClosedBy;
use App\Enums\ExamAttemptStatus;
use App\Events\AttemptSubmitted;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\User;
use Database\Seeders\SampleN5ExamSeeder;

beforeEach(function () {
    $this->seed();
    $this->exam = Exam::query()->where('title', SampleN5ExamSeeder::TITLE)->firstOrFail();
    $this->sections = $this->exam->template->examSections()->where('has_audio', false)->orderBy('sort_order')->get();
    $this->user = User::factory()->create();
});

function choice(Question $question, bool $correct = true): array
{
    return ['question_id' => $question->id, 'option_id' => $question->options()->where('is_correct', $correct)->firstOrFail()->id];
}

it('publishes an original N5 sample and requires authentication to start', function () {
    $this->get(route('exams.index'))->assertOk()->assertSee($this->exam->title);
    $this->get(route('exams.show', $this->exam))->assertOk()->assertSee('Đăng nhập để làm bài');
    $this->post(route('exams.start', $this->exam))->assertRedirect(route('login'));
    $this->assertDatabaseCount('exam_attempts', 0);

    $this->seed();
    $this->assertDatabaseCount('exams', 1);
    $this->assertDatabaseCount('questions', 6);
    foreach ($this->exam->questions as $question) {
        expect($question->options()->where('is_correct', true)->count())->toBe(1);
    }
});

it('resumes an attempt, autosaves choices and scores exactly once after the final section', function () {
    $this->travelTo(now()->startOfSecond());
    [$first, $second] = [$this->sections[0], $this->sections[1]];
    $this->actingAs($this->user)->post(route('exams.start', $this->exam));
    $attempt = ExamAttempt::query()->sole();
    $firstPath = route('attempts.sections.show', [$attempt, $first]);
    $this->post(route('exams.start', $this->exam))->assertRedirect($firstPath);
    $this->assertDatabaseCount('exam_attempts', 1);

    $firstState = $attempt->attemptSections()->sole();
    expect($firstState->expires_at->equalTo(now()->addMinutes($first->duration_min)))->toBeTrue();
    $questions = $this->exam->questions()->whereHas('part', fn ($parts) => $parts->where('section_id', $first->id))->get();
    $question = $questions->first();
    $this->get($firstPath)->assertOk()->assertSee($question->content)->assertDontSee('is_correct')
        ->assertDontSee('explanation')->assertDontSee($question->explanation);
    $this->get(route('attempts.show', $attempt))->assertNotFound();

    $answerRoute = route('attempts.answers.store', $attempt);
    $this->postJson($answerRoute, choice($question, false))->assertNoContent();
    $this->postJson($answerRoute, choice($question))->assertNoContent();
    $this->assertDatabaseCount('attempt_answers', 1);
    $this->assertDatabaseHas('attempt_answers', [...choice($question), 'attempt_id' => $attempt->id, 'is_correct' => null]);
    expect($this->get($firstPath)->getContent())->toMatch('/value="'.choice($question)['option_id'].'"\s+checked/');

    $this->travel(2)->minutes();
    $this->post(route('attempts.sections.submit', [$attempt, $first]))
        ->assertRedirect(route('attempts.sections.show', [$attempt, $second]));
    $this->get($firstPath)->assertNotFound();
    $this->postJson($answerRoute, choice($question))->assertUnprocessable();

    $secondState = $attempt->attemptSections()->where('section_id', $second->id)->sole();
    expect($secondState->expires_at->equalTo(now()->addMinutes($second->duration_min)))->toBeTrue();
    $secondQuestion = $this->exam->questions()->whereHas('part', fn ($parts) => $parts->where('section_id', $second->id))->firstOrFail();
    $this->postJson($answerRoute, ['question_id' => $secondQuestion->id, 'option_id' => choice($question)['option_id']])->assertUnprocessable();
    $this->postJson($answerRoute, choice($secondQuestion))->assertNoContent();

    expect(app('events')->getListeners(AttemptSubmitted::class))->toHaveCount(1);
    $submitUrl = route('attempts.sections.submit', [$attempt, $second]);
    $this->post($submitUrl)->assertRedirect(route('attempts.show', $attempt));
    $this->post($submitUrl)->assertRedirect(route('attempts.show', $attempt));
    event(new AttemptSubmitted($attempt->id));
    $this->assertDatabaseCount('attempt_group_scores', 1);
    $this->assertDatabaseHas('attempt_answers', ['attempt_id' => $attempt->id, 'question_id' => $question->id, 'is_correct' => true]);

    expect($attempt->fresh()->status)->toBe(ExamAttemptStatus::Submitted)
        ->and($attempt->fresh()->total_score)->toBe(40)
        ->and($attempt->fresh()->passed)->toBeNull();
    $this->get(route('attempts.show', $attempt))->assertOk()->assertSee('40 / 120')
        ->assertSee('chưa thể kết luận đỗ hay trượt');
});

it('enforces the server deadline and closes expired sections as timeouts', function () {
    $this->travelTo(now()->startOfSecond());
    [$first, $second] = [$this->sections[0], $this->sections[1]];
    $this->actingAs($this->user)->post(route('exams.start', $this->exam));
    $attempt = ExamAttempt::query()->sole();
    $firstState = $attempt->attemptSections()->sole();
    $question = $this->exam->questions()->whereHas('part', fn ($parts) => $parts->where('section_id', $first->id))->firstOrFail();
    $answerRoute = route('attempts.answers.store', $attempt);

    $this->travelTo($firstState->expires_at->copy()->addSeconds(config('jlpt.grace_seconds')));
    $this->postJson($answerRoute, choice($question))->assertNoContent();
    $this->travel(1)->second();
    $this->postJson($answerRoute, choice($question, false))->assertConflict();
    $this->get(route('attempts.sections.show', [$attempt, $first]))->assertOk()->assertDontSee($question->content);
    $this->post(route('attempts.sections.submit', [$attempt, $first]))
        ->assertRedirect(route('attempts.sections.show', [$attempt, $second]));

    expect($firstState->fresh()->closed_by)->toBe(AttemptSectionClosedBy::Timeout);
    $this->assertDatabaseHas('attempt_answers', ['attempt_id' => $attempt->id, ...choice($question)]);
    $secondState = $attempt->attemptSections()->where('section_id', $second->id)->sole();
    $this->travelTo($secondState->expires_at);
    $this->post(route('attempts.sections.submit', [$attempt, $second]))->assertRedirect(route('attempts.show', $attempt));
    expect($secondState->fresh()->closed_by)->toBe(AttemptSectionClosedBy::Timeout)
        ->and($attempt->fresh()->status)->toBe(ExamAttemptStatus::AutoSubmitted)
        ->and($attempt->fresh()->total_score)->toBe(20);
});

it('rejects attempts, sections and answers outside the signed-in user and exam', function () {
    [$first, $second] = [$this->sections[0], $this->sections[1]];
    $this->actingAs($this->user)->post(route('exams.start', $this->exam));
    $attempt = ExamAttempt::query()->sole();
    $question = $this->exam->questions()->firstOrFail();
    $this->get(route('attempts.sections.show', [$attempt, $second]))->assertNotFound();
    $this->post(route('attempts.sections.submit', [$attempt, $second]))->assertNotFound();

    $this->actingAs(User::factory()->create());
    $this->get(route('attempts.sections.show', [$attempt, $first]))->assertNotFound();
    $this->postJson(route('attempts.answers.store', $attempt), choice($question))->assertNotFound();
    $this->post(route('attempts.sections.submit', [$attempt, $first]))->assertNotFound();
    $this->get(route('attempts.show', $attempt))->assertNotFound();
});
