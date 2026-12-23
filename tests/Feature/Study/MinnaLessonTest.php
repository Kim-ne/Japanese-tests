<?php

use App\Models\Book;
use App\Models\User;
use Database\Seeders\StudyCurriculumSeeder;

beforeEach(function () {
    $this->seed();
    $this->seed(StudyCurriculumSeeder::class);
});

it('opens all 25 Minna lessons with a matching section for each tab', function () {
    $books = Book::query()->whereIn('code', array_values(Book::N5_MINNA_BOOK_CODES))->get()->keyBy('code');
    $index = $this->get(route('study.minna.index'))->assertOk();
    $firstBook = $books[Book::N5_MINNA_BOOK_CODES['grammar']];
    $this->get(route('study.levels.show', $firstBook->level))
        ->assertOk()->assertSee(route('study.minna.index'));

    foreach ($firstBook->lessons()->orderBy('number')->get() as $lesson) {
        $number = $lesson->number;
        $index->assertSee(route('study.minna.show', $number));

        foreach (['grammar' => 'grammar-title', 'vocab' => 'vocabulary-title', 'kanji' => 'kanji-title'] as $tab => $section) {
            $this->get(route('study.minna.show', [$number, $tab]))
                ->assertOk()
                ->assertSee("Bài {$number}. {$lesson->title}")
                ->assertSee('aria-current="page"', false)
                ->assertSee('id="'.$section.'"', false);
        }
    }

    $this->get('/minna/1')->assertOk()->assertSee('id="grammar-title"', false)->assertDontSee('id="kanji-title"', false);
    $this->get('/minna/1/elsewhere')->assertNotFound();
    $this->get('/minna/26')->assertNotFound();
});

it('keeps section progress separate and returns the learner to the selected tab', function () {
    $user = User::factory()->create();
    $grammar = Book::query()->where('code', Book::N5_MINNA_BOOK_CODES['grammar'])->sole()->lessons()->where('number', 1)->sole();
    $kanji = Book::query()->where('code', Book::N5_MINNA_BOOK_CODES['kanji'])->sole()->lessons()->where('number', 1)->sole();
    $user->lessonProgress()->create(['lesson_id' => $grammar->id, 'completed_at' => now()]);

    $complete = route('study.minna.complete', [1, 'kanji']);
    $page = route('study.minna.show', [1, 'kanji']);
    $this->post($complete)->assertRedirect(route('login'));
    $this->actingAs($user)->get(route('study.minna.show', [1, 'grammar']))->assertSee('Đã học · Bỏ đánh dấu');
    $this->get($page)->assertSee('Đánh dấu đã học phần này');

    $this->post($complete)->assertRedirect($page);
    expect($user->lessonProgress()->whereIn('lesson_id', [$grammar->id, $kanji->id])->count())->toBe(2);
    $this->get($page)->assertSee('Đã học · Bỏ đánh dấu');

    $this->post($complete)->assertRedirect($page);
    expect($user->lessonProgress()->pluck('lesson_id')->all())->toBe([$grammar->id]);
});

it('navigates between lessons in the same tab and stops at the course boundaries', function () {
    foreach (['grammar', 'vocab', 'kanji'] as $tab) {
        $this->get(route('study.minna.show', [1, $tab]))
            ->assertOk()
            ->assertSee(route('study.minna.show', [2, $tab]))
            ->assertDontSee('rel="prev"', false);

        $this->get(route('study.minna.show', [13, $tab]))
            ->assertOk()
            ->assertSee(route('study.minna.show', [12, $tab]))
            ->assertSee(route('study.minna.show', [14, $tab]));

        $this->get(route('study.minna.show', [25, $tab]))
            ->assertOk()
            ->assertSee(route('study.minna.show', [24, $tab]))
            ->assertDontSee('rel="next"', false);
    }
});
