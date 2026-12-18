<?php

use App\Enums\ExamAttemptStatus;
use App\Enums\KanjiReadingType;
use App\Models\ExamAttempt;
use App\Models\Lesson;
use App\Models\Question;

it('keeps exam sections and scoring groups in the same template as their question', function () {
    $question = Question::factory()->create();
    $attempt = ExamAttempt::factory()->for($question->exam)->create();
    $correctOption = $question->options()->create(['label' => 1, 'content' => '答え', 'is_correct' => true]);

    expect($question->part->section->template_id)->toBe($question->exam->template_id)
        ->and($question->part->scoreGroup->template_id)->toBe($question->exam->template_id)
        ->and($attempt->refresh()->status)->toBe(ExamAttemptStatus::InProgress)
        ->and($attempt->user->examAttempts()->first()->is($attempt))->toBeTrue()
        ->and($correctOption->toArray())->not->toHaveKey('is_correct');
});

it('separates the on and kun readings of a kanji', function () {
    $lesson = Lesson::factory()->create();
    $kanji = $lesson->kanjis()->create(['character' => '山', 'meaning_vi' => 'núi', 'sort_order' => 1]);

    $kanji->readings()->createMany([
        ['type' => KanjiReadingType::On, 'reading' => 'サン', 'sort_order' => 1],
        ['type' => KanjiReadingType::Kun, 'reading' => 'やま', 'sort_order' => 2],
    ]);

    expect($kanji->on_readings->pluck('reading')->all())->toBe(['サン'])
        ->and($kanji->kun_readings->pluck('reading')->all())->toBe(['やま']);
});
