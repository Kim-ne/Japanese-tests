<?php

use App\Models\Book;
use App\Models\User;
use Database\Seeders\N3CourseSeeder;
use Database\Seeders\N3SomatomeVocabularySeeder;

beforeEach(function () {
    $this->seed();
    $this->seed(N3CourseSeeder::class);
    $this->seed(N3SomatomeVocabularySeeder::class);
});

it('groups the N3 vocabulary into six weeks and links it from the vocabulary tab', function () {
    $index = $this->get('/study/n3/vocab')->assertOk()->assertSee('Từ vựng N3 theo Sōmatome')->viewData('page');
    $headers = ['X-Inertia' => 'true', 'X-Inertia-Version' => $index['version']];
    $response = $this->get('/study/n3/vocab', $headers)->assertOk()->assertJsonCount(6, 'props.weeks');
    $this->get('/study/n3/7/vocab', $headers)->assertJsonPath('props.somatomeUrl', url('/study/n3/vocab'));

    foreach ($response->json('props.weeks') as $week => $lessons) {
        expect($lessons)->toHaveCount(7);
        foreach ($lessons as $day => $lesson) {
            $review = $day === 6;
            $this->get($lesson['href'], $headers)->assertOk()
                ->assertJsonPath('props.lessonLabel', sprintf('Tuần %d · Ngày %d', $week + 1, $day + 1))
                ->assertJsonPath('props.vocabularyPractice', true)
                ->assertJsonPath('props.weeklyReview', $review)
                ->assertJsonCount($review ? 12 : 8, 'props.lesson.vocab');
        }
    }
});

it('preserves completion for a Sōmatome day when the vocabulary is reseeded', function () {
    $book = Book::where('code', Book::N3_SOMATOME_VOCAB)->sole();
    $lesson = $book->lessons()->where('number', 1)->sole();
    $url = route('study.lessons.complete', $lesson);
    $this->post($url)->assertRedirect(route('login'));
    $user = User::factory()->create();
    $this->actingAs($user)->post($url)->assertRedirect(route('study.lessons.show', $lesson));
    $this->seed(N3SomatomeVocabularySeeder::class);

    expect($book->lessons()->count())->toBe(42)
        ->and($user->lessonProgress()->where('lesson_id', $lesson->id)->exists())->toBeTrue();
});
