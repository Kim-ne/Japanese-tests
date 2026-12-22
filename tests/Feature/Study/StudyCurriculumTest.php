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

            expect($lesson->grammarPoints)->not->toBeEmpty()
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

it('covers each of the 60 N5 source patterns on its assigned public lesson', function () {
    $this->seed();
    $this->seed(StudyCurriculumSeeder::class);
    $lessons = Book::query()->where('code', 'study_n5')->sole()->lessons()->with('grammarPoints')->get()->keyBy('number');
    $index = json_decode(file_get_contents(database_path('data/study/n5-grammar-index.json')), true, flags: JSON_THROW_ON_ERROR);

    expect(array_keys($index))->toBe(range(1, 60));

    foreach (collect($index)->groupBy('lesson') as $number => $entries) {
        $lesson = $lessons->get($number);
        $page = $this->get(route('study.lessons.show', $lesson))->assertOk();

        foreach ($entries as $entry) {
            expect($lesson->grammarPoints->whereStrict('pattern', $entry['pattern']))->toHaveCount(1);
            $page->assertSee($entry['pattern']);
        }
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

    $newPoint = $curated->grammarPoints()->where('pattern', 'N は + vị ngữ')->sole();
    $newPoint->delete();
    $existingPoint = $curated->grammarPoints()->where('pattern', 'N₁ は N₂ です')->sole();
    $existingPoint->update(['note' => 'Ghi chú đã chỉnh sửa']);

    $this->seed(StudyCurriculumSeeder::class);
    $restored = $curated->grammarPoints()->where('pattern', 'N は + vị ngữ')->sole();
    $this->seed(StudyCurriculumSeeder::class);

    expect($curated->grammarPoints()->where('pattern', 'N は + vị ngữ')->sole()->id)->toBe($restored->id)
        ->and($restored->grammarExamples()->count())->toBe(2)
        ->and($existingPoint->fresh()->note)->toBe('Ghi chú đã chỉnh sửa');

    $this->assertDatabaseCount('lessons', 30);
    expect($user->lessonProgress()->pluck('lesson_id')->sort()->values()->all())->toBe([$original->id, $curated->id]);
});
