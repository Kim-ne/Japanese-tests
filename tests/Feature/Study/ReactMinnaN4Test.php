<?php

use App\Models\Book;
use App\Models\User;
use Database\Seeders\N4MinnaSeeder;
use Database\Seeders\StudyCurriculumSeeder;

beforeEach(function () {
    $this->seed();
    $this->seed(StudyCurriculumSeeder::class);
});

it('lists Minna II and renders 25 lessons with three React study tabs', function () {
    $initial = $this->get('/minna/n4')->assertOk()->viewData('page');
    $headers = ['X-Inertia' => 'true', 'X-Inertia-Version' => $initial['version']];
    $this->get('/minna/n4', $headers)
        ->assertOk()->assertJsonPath('component', 'Study')
        ->assertJsonPath('props.courseTitle', 'Minna no Nihongo II')
        ->assertJsonCount(25, 'props.lessons');

    foreach (range(26, 50) as $number) {
        foreach (['grammar', 'vocab', 'kanji'] as $tab) {
            $response = $this->get("/minna/n4/{$number}/{$tab}", $headers)->assertOk()
                ->assertJsonPath('props.lesson.number', $number)
                ->assertJsonPath('props.tab', $tab)
                ->assertJsonPath('props.nextUrl', $number < 50 ? url('/minna/n4/'.($number + 1).'/'.$tab) : null);
            expect($response->json('props.lesson.'.$tab))->not->toBeEmpty();
            if ($tab === 'vocab') {
                $response->assertJsonCount(17, 'props.lesson.vocab')->assertJsonPath('props.vocabularyPractice', true);
            } elseif ($tab === 'kanji') {
                $response->assertJsonCount(8, 'props.lesson.kanji')->assertJsonPath('props.kanjiPractice', true);
            } else {
                $response->assertJsonCount(3, 'props.grammarPractice');
                foreach ($response->json('props.grammarPractice') as $exercise) {
                    expect(substr_count($exercise['prompt'], '［　］'))->toBe(1)
                        ->and(array_unique($exercise['options']))->toHaveCount(4)
                        ->and($exercise['options'])->toContain($exercise['correct']);
                }
            }
        }
    }

    $this->get('/minna/n4/26')->assertOk()->assertSee('Giải thích tình huống');
    $this->get('/minna/n4/25')->assertNotFound();
    $this->get('/minna/26')->assertNotFound();
});

it('stores progress for the selected N4 tab without replacing records on reseed', function () {
    $user = User::factory()->create();
    $kanji = Book::where('code', Book::N4_MINNA_BOOK_CODES['kanji'])->sole()->lessons()->where('number', 26)->sole();
    $grammar = Book::where('code', Book::N4_MINNA_BOOK_CODES['grammar'])->sole()->lessons()->where('number', 26)->sole();
    $this->post('/minna/n4/26/kanji/complete')->assertRedirect(route('login'));

    $this->actingAs($user)->post('/minna/n4/26/kanji/complete')->assertRedirect(url('/minna/n4/26/kanji'));
    $this->seed(N4MinnaSeeder::class);

    expect($user->lessonProgress()->where('lesson_id', $kanji->id)->exists())->toBeTrue()
        ->and($user->lessonProgress()->where('lesson_id', $grammar->id)->exists())->toBeFalse()
        ->and($kanji->book->lessons()->count())->toBe(25);
});

it('adds missing N4 vocabulary to an existing lesson without replacing saved data', function () {
    $lesson = Book::where('code', Book::N4_MINNA_BOOK_CODES['vocab'])->sole()->lessons()->where('number', 26)->sole();
    $original = $lesson->vocabularies()->where('word', '遅れる')->sole();
    $original->update(['meaning_vi' => 'Đến trễ']);
    $lesson->vocabularies()->where('sort_order', '>', 5)->delete();
    $user = User::factory()->create();
    $this->actingAs($user)->post('/minna/n4/26/vocab/complete')->assertRedirect();

    $this->seed(N4MinnaSeeder::class);
    $this->seed(N4MinnaSeeder::class);

    expect($lesson->vocabularies()->count())->toBe(17)
        ->and($original->fresh()->meaning_vi)->toBe('Đến trễ')
        ->and($user->lessonProgress()->where('lesson_id', $lesson->id)->exists())->toBeTrue();
});

it('adds missing N4 kanji without replacing the lesson or its existing entries', function () {
    $lesson = Book::where('code', Book::N4_MINNA_BOOK_CODES['kanji'])->sole()->lessons()->where('number', 26)->sole();
    $original = $lesson->kanjis()->where('character', '遅')->sole();
    $original->update(['meaning_vi' => 'Chậm, trễ']);
    $lesson->kanjis()->where('sort_order', '>', 2)->delete();

    $this->seed(N4MinnaSeeder::class);
    $this->seed(N4MinnaSeeder::class);

    $new = $lesson->kanjis()->where('character', '用')->sole();
    expect($lesson->kanjis()->count())->toBe(8)
        ->and($original->fresh()->meaning_vi)->toBe('Chậm, trễ')
        ->and($new->readings()->where('reading', 'ヨウ')->exists())->toBeTrue()
        ->and($new->words()->where('word', '用事')->exists())->toBeTrue();
});

it('appends N4 grammar once while preserving the lesson and existing examples', function () {
    $lesson = Book::where('code', Book::N4_MINNA_BOOK_CODES['grammar'])->sole()->lessons()->where('number', 26)->sole();
    $original = $lesson->grammarPoints()->where('pattern', '～んです')->sole();
    $original->update(['meaning_vi' => 'Giải thích bối cảnh']);
    $lesson->grammarPoints()->where('sort_order', '>', 3)->delete();
    $user = User::factory()->create();
    $this->actingAs($user)->post('/minna/n4/26/grammar/complete')->assertRedirect();

    $this->seed(N4MinnaSeeder::class);
    $this->seed(N4MinnaSeeder::class);

    expect($lesson->grammarPoints()->count())->toBe(5)
        ->and($original->fresh()->meaning_vi)->toBe('Giải thích bối cảnh')
        ->and($lesson->grammarPoints()->where('pattern', '～からです')->sole()->grammarExamples()->count())->toBe(1)
        ->and($user->lessonProgress()->where('lesson_id', $lesson->id)->exists())->toBeTrue();
});
