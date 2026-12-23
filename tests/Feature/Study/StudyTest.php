<?php

use App\Models\Book;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\User;
use Database\Seeders\BookSeeder;
use Database\Seeders\StudyCurriculumSeeder;

beforeEach(function () {
    $this->seed();
});

it('lets guests read older N5 lessons from direct links', function () {
    $level = Level::query()->where('code', 'N5')->firstOrFail();
    $book = Book::query()->where('code', BookSeeder::N5_SAMPLE_CODE)->firstOrFail();
    $lesson = $book->lessons()->where('number', 1)->firstOrFail();

    $this->get(route('study.levels.index'))
        ->assertOk()
        ->assertSee($level->name)
        ->assertDontSee('bài đã học');

    $this->get(route('study.levels.show', $level))
        ->assertOk()
        ->assertDontSee($book->title);

    $this->get(route('study.books.show', $book))
        ->assertOk()
        ->assertSee($lesson->title)
        ->assertDontSee('Chưa học');

    $this->get(route('study.lessons.show', $lesson))
        ->assertOk()
        ->assertSee('わたしは図書館の職員です。')
        ->assertSee('しょくいん')
        ->assertSee('<ruby>', escape: false)
        ->assertSee('Âm On')
        ->assertSee('ジン')
        ->assertSee('Âm Kun')
        ->assertSee('ひと')
        ->assertSee('Đăng nhập để lưu tiến độ')
        ->assertDontSee('Đánh dấu đã học');

    $this->post(route('study.lessons.complete', $lesson))->assertRedirect(route('login'));
    $this->assertDatabaseCount('lesson_progress', 0);
});

it('toggles progress for the signed-in user and recalculates it for the book and level', function () {
    $book = Book::query()->where('code', BookSeeder::N5_SAMPLE_CODE)->firstOrFail();
    $lesson = $book->lessons()->where('number', 1)->firstOrFail();
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $otherUser->lessonProgress()->create(['lesson_id' => $lesson->id, 'completed_at' => now()]);

    $this->actingAs($user)->get(route('study.books.show', $book))->assertSee('0%');

    $this->post(route('study.lessons.complete', $lesson), ['user_id' => $otherUser->id])
        ->assertRedirect(route('study.lessons.show', $lesson));

    $this->assertDatabaseHas('lesson_progress', ['user_id' => $user->id, 'lesson_id' => $lesson->id]);
    $this->get(route('study.lessons.show', $lesson))->assertSee('Đã học · Bỏ đánh dấu');
    $this->get(route('study.books.show', $book))->assertSee('33%')->assertSee('Đã học');
    $this->get(route('study.levels.show', $book->level))->assertSee('33%');
    $this->get(route('study.levels.index'))->assertSee('33%');

    $this->post(route('study.lessons.complete', $lesson))->assertRedirect(route('study.lessons.show', $lesson));

    $this->assertDatabaseMissing('lesson_progress', ['user_id' => $user->id, 'lesson_id' => $lesson->id]);
    $this->assertDatabaseHas('lesson_progress', ['user_id' => $otherUser->id, 'lesson_id' => $lesson->id]);
    $this->get(route('study.books.show', $book))->assertSee('0%')->assertSee('Chưa học');
});

it('aggregates progress across books in a level and handles levels without lessons', function () {
    $book = Book::query()->where('code', BookSeeder::N5_SAMPLE_CODE)->firstOrFail();
    $extraBook = Book::factory()->for($book->level)->create();
    $extraLesson = Lesson::factory()->for($extraBook)->create();
    $emptyLevel = Level::query()->where('code', 'N4')->firstOrFail();
    $user = User::factory()->create();
    $user->lessonProgress()->create(['lesson_id' => $extraLesson->id, 'completed_at' => now()]);

    $this->actingAs($user)->get(route('study.levels.show', $book->level))->assertSee('25%');
    $this->get(route('study.books.show', $extraBook))->assertSee('100%');
    $this->get(route('study.levels.show', $emptyLevel))->assertOk()->assertSee('Cấp độ này chưa có bài ôn tập.');
    $this->get(route('study.lessons.show', 999999))->assertNotFound();
});

it('seeds sample content repeatedly while preserving progress and edited lesson titles', function () {
    $lesson = Lesson::query()->firstOrFail();
    $lesson->update(['title' => 'Bài của Kim']);
    $user = User::factory()->create();
    $user->lessonProgress()->create(['lesson_id' => $lesson->id, 'completed_at' => now()]);

    $this->seed();

    $this->assertDatabaseCount('levels', 5);
    $this->assertDatabaseCount('lessons', 3);
    $this->assertDatabaseCount('grammar_examples', 6);
    $this->assertDatabaseCount('users', 1);
    $this->assertDatabaseHas('lessons', ['id' => $lesson->id, 'title' => 'Bài của Kim']);
    $this->assertDatabaseHas('lesson_progress', ['user_id' => $user->id, 'lesson_id' => $lesson->id]);
});

it('hides the requested N5 and N4 books from the study catalogue', function () {
    $this->seed(StudyCurriculumSeeder::class);
    $levels = Level::query()->whereIn('code', ['N4', 'N5'])->get()->keyBy('code');
    Book::factory()->for($levels['N4'])->create([
        'code' => 'minna_n4',
        'title' => 'Ôn tập N4 theo chủ đề Minna no Nihongo',
    ]);
    Book::factory()->for($levels['N5'])->create([
        'code' => 'study_n5_kanji',
        'title' => 'Hán tự N5 theo chủ đề',
    ]);

    foreach ([
        'N5' => ['minna_n5', 'study_n5', 'study_n5_kanji'],
        'N4' => ['minna_n4', 'study_n4'],
    ] as $level => $hiddenCodes) {
        $page = $this->get(route('study.levels.show', $levels[$level]))->assertOk();
        $codes = collect($page->viewData('page')['props']['books'])->pluck('code')->all();
        $legacyBooks = Book::query()->whereIn('code', $hiddenCodes)->get();
        expect($legacyBooks)->toHaveCount(count($hiddenCodes))
            ->and(array_intersect($codes, $hiddenCodes))->toBe([])
            ->and($codes)->toContain(...array_values(Book::minnaBookCodes($level)));

        foreach ($legacyBooks as $legacyBook) {
            $page->assertDontSee($legacyBook->title);
        }
    }
});
