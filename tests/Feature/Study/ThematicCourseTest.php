<?php

use App\Models\Book;
use App\Models\Level;
use App\Models\User;
use Database\Seeders\N1CourseSeeder;
use Database\Seeders\N2CourseSeeder;

dataset('thematic courses', [
    'N1' => ['N1', N1CourseSeeder::class],
    'N2' => ['N2', N2CourseSeeder::class],
]);

it('opens all thematic lesson tabs with practice and preserves the selected tab in lesson links', function (string $levelCode, string $seeder) {
    $this->seed();
    $this->seed($seeder);
    $courseUrl = '/study/'.strtolower($levelCode);
    $level = Level::query()->where('code', $levelCode)->sole();
    $this->get(route('study.levels.show', $level))->assertOk()->assertSee($courseUrl);
    $index = $this->get($courseUrl)->assertOk()->viewData('page');
    $headers = ['X-Inertia' => 'true', 'X-Inertia-Version' => $index['version']];
    $this->get($courseUrl, $headers)->assertJsonCount(8, 'props.lessons');

    foreach (range(1, 8) as $lesson) {
        foreach (['grammar' => 3, 'vocab' => 8, 'kanji' => 5] as $tab => $count) {
            $page = $this->get("{$courseUrl}/{$lesson}/{$tab}", $headers)->assertOk()
                ->assertJsonPath('props.tab', $tab)->assertJsonCount($count, 'props.lesson.'.$tab)
                ->assertJsonPath('props.previousUrl', $lesson > 1 ? url($courseUrl.'/'.($lesson - 1).'/'.$tab) : null)
                ->assertJsonPath('props.nextUrl', $lesson < 8 ? url($courseUrl.'/'.($lesson + 1).'/'.$tab) : null);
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
})->with('thematic courses');

it('saves signed-in thematic progress by tab and preserves it on reseed', function (string $levelCode, string $seeder) {
    $this->seed();
    $this->seed($seeder);
    $bookCodes = Book::minnaBookCodes($levelCode);
    $user = User::factory()->create();
    $kanji = Book::where('code', $bookCodes['kanji'])->sole()->lessons()->where('number', 1)->sole();
    $grammar = Book::where('code', $bookCodes['grammar'])->sole()->lessons()->where('number', 1)->sole();
    $url = '/study/'.strtolower($levelCode).'/1/kanji';
    $this->post($url.'/complete')->assertRedirect(route('login'));
    $this->actingAs($user)->post($url.'/complete')->assertRedirect(url($url));
    $this->seed($seeder);

    expect($user->lessonProgress()->where('lesson_id', $kanji->id)->exists())->toBeTrue()
        ->and($user->lessonProgress()->where('lesson_id', $grammar->id)->exists())->toBeFalse()
        ->and($kanji->book->lessons()->count())->toBe(8);
})->with('thematic courses');
