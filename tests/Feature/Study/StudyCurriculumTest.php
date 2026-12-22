<?php

use App\Models\Book;
use App\Models\User;
use Database\Seeders\StudyCurriculumSeeder;

it('provides public study lessons with each skill for every JLPT level', function () {
    $this->seed();
    $this->seed(StudyCurriculumSeeder::class);

    foreach (array_keys(config('jlpt.levels')) as $level) {
        $book = Book::query()->where('code', 'study_'.strtolower($level))->with(
            'level',
            'lessons.grammarPoints.grammarExamples',
            'lessons.vocabularies',
            'lessons.kanjis.readings',
            'lessons.kanjis.words',
        )->sole();

        expect($book->level->code)->toBe($level)
            ->and($book->lessons->pluck('number')->sort()->values()->all())->toBe(range(1, $level === 'N5' ? 15 : 3));

        foreach ($book->lessons as $lesson) {
            $expanded = $level === 'N5' && $lesson->number > 3;

            expect($lesson->grammarPoints)->toHaveCount($expanded ? 2 : 1)
                ->and($lesson->vocabularies)->toHaveCount($expanded ? 5 : 2)
                ->and($lesson->kanjis)->toHaveCount($expanded ? 2 : 1);

            foreach ($lesson->grammarPoints as $point) {
                expect($point->grammarExamples)->toHaveCount(2);
            }

            foreach ($lesson->kanjis as $kanji) {
                expect($kanji->on_readings)->not->toBeEmpty()
                    ->and($kanji->words)->toHaveCount($expanded ? 2 : 1);

                if ($expanded) {
                    expect($kanji->kun_readings)->not->toBeEmpty();
                }
            }

            if ($expanded) {
                $this->get(route('study.lessons.show', $lesson))
                    ->assertOk()
                    ->assertSee($lesson->grammarPoints->first()->pattern)
                    ->assertSee($lesson->vocabularies->first()->word)
                    ->assertSee($lesson->kanjis->first()->han_viet)
                    ->assertSee('Đăng nhập để lưu tiến độ');
            }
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
    $this->assertDatabaseCount('lessons', 30);
    expect($user->lessonProgress()->pluck('lesson_id')->sort()->values()->all())->toBe([$original->id, $curated->id]);
});
