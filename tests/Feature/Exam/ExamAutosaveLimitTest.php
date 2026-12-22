<?php

use App\Models\Exam;
use App\Models\User;
use Database\Seeders\SampleN5ExamSeeder;
use Illuminate\Support\Facades\DB;

it('limits autosave writes per user without affecting another account', function () {
    config(['jlpt.autosave_per_minute' => 2]);
    $this->seed();
    $this->travelTo(now()->startOfSecond());
    $exam = Exam::query()->where('title', SampleN5ExamSeeder::TITLE)->sole();
    $user = User::factory()->create();
    $this->actingAs($user)->post(route('exams.start', $exam))->assertRedirect();
    $attempt = $user->examAttempts()->sole();
    $question = $exam->questions()->whereHas('part', fn ($parts) => $parts
        ->where('section_id', $attempt->activeSection()->sole()->section_id))->firstOrFail();
    $optionIds = $question->options()->orderBy('label')->limit(2)->pluck('id');
    $route = route('attempts.answers.store', $attempt);

    foreach ([$optionIds[0], $optionIds[1]] as $optionId) {
        $this->postJson($route, ['question_id' => $question->id, 'option_id' => $optionId])->assertNoContent();
    }

    $this->postJson($route, ['question_id' => $question->id, 'option_id' => $optionIds[0]])->assertTooManyRequests();
    expect($attempt->answers()->sole()->option_id)->toBe($optionIds[1]);

    $otherUser = User::factory()->create();
    $this->actingAs($otherUser)->post(route('exams.start', $exam))->assertRedirect();
    $this->postJson(route('attempts.answers.store', $otherUser->examAttempts()->sole()), [
        'question_id' => $question->id, 'option_id' => $optionIds[0],
    ])->assertNoContent();

    $this->travel(61)->seconds();
    $this->actingAs($user)->postJson($route, ['question_id' => $question->id, 'option_id' => $optionIds[0]])->assertNoContent();
});

it('serves the health check only while the configured database can answer', function () {
    $this->get('/up')->assertOk();
    config(['app.debug' => false]);
    DB::shouldReceive('select')->with('SELECT 1')->once()->andThrow(new RuntimeException('private failure detail'));
    $this->get('/up')->assertServerError()->assertDontSee('private failure detail');
});
