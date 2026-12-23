<?php

use App\Enums\BookSkill;
use App\Models\Book;
use App\Models\Level;
use App\Models\User;
use Database\Seeders\N5GrammarSeeder;
use Database\Seeders\N5KanjiSeeder;
use Database\Seeders\N5VocabularySeeder;
use Database\Seeders\StudyCurriculumSeeder;

it('publishes all source kanji in 25 linked Minna lessons and preserves progress on reseeding', function () {
    $this->seed();
    $this->seed(StudyCurriculumSeeder::class);
    $book = Book::query()->where('code', N5KanjiSeeder::BOOK_CODE)->sole();
    $lessons = $book->lessons()->with('kanjis.words', 'kanjis.readings')->orderBy('number')->get();
    $kanji = $lessons->pluck('kanjis')->collapse();

    expect($book->level->code)->toBe('N5')
        ->and($book->skill)->toBe(BookSkill::Kanji)
        ->and($lessons->pluck('number')->all())->toBe(range(1, 25))
        ->and($kanji->pluck('character')->unique())->toHaveCount(82)
        ->and($kanji)->toHaveCount(82);

    $vocabulary = Book::query()->where('code', N5VocabularySeeder::BOOK_CODE)->sole()->lessons()->get()->keyBy('number');
    $grammar = Book::query()->where('code', N5GrammarSeeder::BOOK_CODE)->sole()->lessons()->get()->keyBy('number');

    foreach ($lessons as $lesson) {
        $vocabLesson = $vocabulary->get($lesson->number);
        $grammarLesson = $grammar->get($lesson->number);
        expect($lesson->title)->toBe($vocabLesson->title)
            ->and($lesson->title)->toBe($grammarLesson->title)
            ->and($lesson->kanjis->count())->toBeGreaterThanOrEqual(2);
        $page = $this->get(route('study.lessons.show', $lesson))
            ->assertOk()
            ->assertSee('Âm On')
            ->assertSee('Âm Kun')
            ->assertSee(route('study.lessons.show', $vocabLesson))
            ->assertSee(route('study.lessons.show', $grammarLesson));

        foreach ($lesson->kanjis as $entry) {
            expect($entry->on_readings)->not->toBeEmpty()
                ->and($entry->stroke_count)->toBeGreaterThan(0)
                ->and($entry->words->count())->toBeGreaterThanOrEqual(2);
            $page->assertSee($entry->character);
        }
    }

    $progress = User::factory()->create()->lessonProgress()->create([
        'lesson_id' => $lessons->first()->id,
        'completed_at' => now(),
    ]);
    $this->seed(N5KanjiSeeder::class);

    expect($book->lessons()->orderBy('number')->pluck('id')->all())->toBe($lessons->modelKeys())
        ->and($book->lessons()->withCount('kanjis')->get()->sum('kanjis_count'))->toBe(82)
        ->and($progress->fresh()->completed_at)->not->toBeNull();
});

it('keeps the previous thematic lessons and their completion data when the Minna book is added', function () {
    $this->seed();
    $oldBook = Level::query()->where('code', 'N5')->sole()->books()->create([
        'code' => 'study_n5_kanji',
        'title' => 'Hán tự N5 theo chủ đề',
        'skill' => BookSkill::Kanji,
        'sort_order' => 1,
    ]);
    $lesson = $oldBook->lessons()->create(['number' => 1, 'title' => 'Số đếm', 'sort_order' => 1]);
    $progress = User::factory()->create()->lessonProgress()->create([
        'lesson_id' => $lesson->id,
        'completed_at' => now(),
    ]);

    $this->seed(N5KanjiSeeder::class);

    expect($progress->fresh()->lesson_id)->toBe($lesson->id)
        ->and($oldBook->fresh()->sort_order)->toBeGreaterThan(Book::query()->where('code', N5KanjiSeeder::BOOK_CODE)->sole()->sort_order);
    $this->get(route('study.lessons.show', $lesson))->assertOk()->assertSee('Số đếm');
});
