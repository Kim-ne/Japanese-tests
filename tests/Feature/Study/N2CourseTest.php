<?php

use App\Models\Book;
use App\Models\Level;
use App\Models\User;
use Database\Seeders\N2CourseSeeder;

beforeEach(function () {
    $this->seed();
    $this->seed(N2CourseSeeder::class);
});

it('opens all N2 lesson tabs with practice and keeps the tab in lesson links', function () {
    $level = Level::query()->where('code', 'N2')->sole();
    $this->get(route('study.levels.show', $level))->assertOk()->assertSee('/study/n2');
    $index = $this->get('/study/n2')->assertOk()->viewData('page');
    $headers = ['X-Inertia' => 'true', 'X-Inertia-Version' => $index['version']];
    $this->get('/study/n2', $headers)->assertJsonCount(8, 'props.lessons');

    foreach (range(1, 8) as $lesson) {
        foreach (['grammar' => 3, 'vocab' => 8, 'kanji' => 5] as $tab => $count) {
            $page = $this->get("/study/n2/{$lesson}/{$tab}", $headers)->assertOk()
                ->assertJsonPath('props.tab', $tab)->assertJsonCount($count, 'props.lesson.'.$tab)
                ->assertJsonPath('props.nextUrl', $lesson < 8 ? url('/study/n2/'.($lesson + 1).'/'.$tab) : null);
            if ($tab === 'grammar') {
                $page->assertJsonCount(3, 'props.grammarPractice');
                foreach ($page->json('props.grammarPractice') as $question) {
                    expect(substr_count($question['prompt'], '［　］'))->toBe(1)
                        ->and(array_unique($question['options']))->toHaveCount(4)
                        ->and($question['options'])->toContain($question['correct']);
                }
            } else {
                $key = $tab === 'vocab' ? 'vocabularyPractice' : 'kanjiPractice';
                $page->assertJsonPath('props.'.$key, true);
            }
        }
    }
});

it('saves signed-in N2 progress by tab and preserves it on reseed', function () {
    $user = User::factory()->create();
    $kanji = Book::where('code', Book::N2_COURSE_BOOK_CODES['kanji'])->sole()->lessons()->where('number', 1)->sole();
    $grammar = Book::where('code', Book::N2_COURSE_BOOK_CODES['grammar'])->sole()->lessons()->where('number', 1)->sole();
    $url = '/study/n2/1/kanji';
    $this->post($url.'/complete')->assertRedirect(route('login'));
    $this->actingAs($user)->post($url.'/complete')->assertRedirect(url($url));
    $this->seed(N2CourseSeeder::class);

    expect($user->lessonProgress()->where('lesson_id', $kanji->id)->exists())->toBeTrue()
        ->and($user->lessonProgress()->where('lesson_id', $grammar->id)->exists())->toBeFalse()
        ->and($kanji->book->lessons()->count())->toBe(8);
});
