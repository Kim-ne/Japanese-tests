<?php

use App\Enums\AttemptSectionClosedBy;
use App\Enums\ExamAttemptStatus;
use App\Events\AttemptSubmitted;
use App\Models\Exam;
use App\Models\User;
use App\Services\Contracts\AttemptServiceInterface;
use Database\Seeders\SampleN5ExamSeeder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

beforeEach(function () {
    $this->seed();
    $this->travelTo(now()->startOfSecond());
    $this->exam = Exam::query()->where('title', SampleN5ExamSeeder::TITLE)->firstOrFail();
    $this->user = User::factory()->create();
    $this->actingAs($this->user)->post(route('exams.start', $this->exam));
    $this->attempt = $this->user->examAttempts()->sole();
    $this->section = $this->attempt->attemptSections()->sole();
});

it('automatically submits and scores a browserless attempt just once', function () {
    $question = $this->exam->questions()->whereHas('part', fn ($parts) => $parts->where('section_id', $this->section->section_id))->firstOrFail();
    $option = $question->options()->where('is_correct', true)->firstOrFail();
    $this->postJson(route('attempts.answers.store', $this->attempt), [
        'question_id' => $question->id,
        'option_id' => $option->id,
    ])->assertNoContent();
    auth()->logout();

    $events = [];
    Event::listen(AttemptSubmitted::class, function (AttemptSubmitted $event) use (&$events): void {
        $events[] = $event->attemptId;
    });
    Log::spy();

    $this->travelTo($this->section->expires_at->copy()->addSeconds(config('jlpt.grace_seconds') + 1));
    $this->artisan('attempts:close-expired')->expectsOutput('Closed 1 expired attempt(s); 0 failed.')->assertSuccessful();

    $submitted = $this->attempt->fresh();
    $score = $submitted->groupScores()->sole();

    expect($submitted->status)->toBe(ExamAttemptStatus::AutoSubmitted)
        ->and($submitted->total_score)->toBe(20)
        ->and($submitted->passed)->toBeNull()
        ->and($this->section->fresh()->closed_by)->toBe(AttemptSectionClosedBy::Timeout)
        ->and($score->earned_points)->toBe(1)
        ->and($score->total_points)->toBe(6)
        ->and($this->attempt->activeSection()->exists())->toBeFalse();

    $this->assertDatabaseHas('attempt_answers', [
        'attempt_id' => $submitted->id, 'question_id' => $question->id, 'is_correct' => true,
    ]);
    $this->travel(1)->minute();
    $this->artisan('attempts:close-expired')->expectsOutput('Closed 0 expired attempt(s); 0 failed.')->assertSuccessful();

    expect($events)->toBe([$submitted->id])
        ->and($this->attempt->fresh()->submitted_at->equalTo($submitted->submitted_at))->toBeTrue()
        ->and($this->attempt->groupScores()->sole()->id)->toBe($score->id);
    Log::shouldHaveReceived('info')->once()->with('Expired exam attempt auto-submitted.', [
        'attempt_id' => $submitted->id,
        'attempt_section_id' => $this->section->id,
    ]);

    $this->actingAs($this->user)->get(route('attempts.show', $submitted))->assertOk()->assertSee('20 / 120');
});

it('leaves sections in progress at the inclusive end of the grace period', function () {
    $this->travelTo($this->section->expires_at->copy()->addSeconds(config('jlpt.grace_seconds')));
    $this->artisan('attempts:close-expired')->expectsOutput('Closed 0 expired attempt(s); 0 failed.')->assertSuccessful();

    expect($this->attempt->fresh()->status)->toBe(ExamAttemptStatus::InProgress)
        ->and($this->section->fresh()->submitted_at)->toBeNull();
});

it('ignores the old section if a browser submission won the race', function () {
    $this->travelTo($this->section->expires_at->copy()->addSeconds(config('jlpt.grace_seconds') + 1));
    $service = app(AttemptServiceInterface::class);
    $candidate = $service->expiredSections()->first();
    expect($candidate)->not->toBeNull();

    $this->post(route('attempts.sections.submit', [$this->attempt, $this->section->section_id]))->assertRedirect();
    $next = $this->attempt->activeSection()->firstOrFail();
    $this->travelTo($next->expires_at->copy()->addSeconds(config('jlpt.grace_seconds') + 1));

    expect($service->closeExpired($candidate->attempt_id, $candidate->id))->toBeFalse()
        ->and($next->fresh()->submitted_at)->toBeNull();

    $this->artisan('attempts:close-expired')->expectsOutput('Closed 1 expired attempt(s); 0 failed.')->assertSuccessful();
    expect($this->attempt->fresh()->total_score)->toBe(0)
        ->and($next->fresh()->closed_by)->toBe(AttemptSectionClosedBy::Timeout);
});
