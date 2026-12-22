<?php

use App\Models\Book;
use App\Models\User;
use Database\Seeders\StudyCurriculumSeeder;

it('provides three public original study lessons with each skill for every JLPT level', function () {
    $this->seed();
    $this->seed(StudyCurriculumSeeder::class);

    foreach (array_keys(config('jlpt.levels')) as $level) {
        $book = Book::query()->where('code', 'study_'.strtolower($level))->with(
            'level',
            'lessons.grammarPoints.grammarExamples',
            'lessons.vocabularies',
            'lessons.kanjis.readings',
        )->sole();

        expect($book->level->code)->toBe($level)
            ->and($book->lessons)->toHaveCount(3);

        foreach ($book->lessons as $lesson) {
            expect($lesson->grammarPoints->first()->grammarExamples)->toHaveCount(2)
                ->and($lesson->vocabularies)->toHaveCount(2)
                ->and($lesson->kanjis->first()->on_readings)->not->toBeEmpty();
        }

        $this->get(route('study.lessons.show', $book->lessons->first()))
            ->assertOk()
            ->assertSee('Âm On')
            ->assertSee('Âm Kun')
            ->assertSee('Đăng nhập để lưu tiến độ');
    }
});

it('keeps existing lesson progress and curated lesson IDs when seeded again', function () {
    $this->seed();
    $this->seed(StudyCurriculumSeeder::class);
    $user = User::factory()->create();
    $original = Book::query()->where('code', 'minna_n5')->sole()->lessons()->firstOrFail();
    $curated = Book::query()->where('code', 'study_n5')->sole()->lessons()->firstOrFail();

    foreach ([$original, $curated] as $lesson) {
        $user->lessonProgress()->create(['lesson_id' => $lesson->id, 'completed_at' => now()]);
    }

    $this->seed(StudyCurriculumSeeder::class);
    $this->assertDatabaseCount('lessons', 18);
    expect($user->lessonProgress()->pluck('lesson_id')->sort()->values()->all())->toBe([$original->id, $curated->id]);
});
