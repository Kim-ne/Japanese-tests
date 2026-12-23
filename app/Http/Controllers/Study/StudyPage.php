<?php

namespace App\Http\Controllers\Study;

use App\Models\Book;
use App\Models\Lesson;
use App\Support\StudyCourse;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class StudyPage
{
    public static function render(string $page, array $props, string $fallback, array $data): Response
    {
        Inertia::setRootView('study.react');

        return Inertia::render('Study', [
            'page' => $page,
            'signedIn' => request()->user() !== null,
            'csrfToken' => csrf_token(),
            'status' => session('status'),
            ...$props,
        ])->withViewData([
            'studyFallbackView' => $fallback,
            'studyFallbackData' => $data,
        ]);
    }

    public static function lesson(Lesson $lesson): array
    {
        return [
            'id' => $lesson->id,
            'number' => $lesson->number,
            'title' => $lesson->title,
            'completed' => (bool) $lesson->is_completed,
            'grammar' => $lesson->grammarPoints->map(fn ($point) => [
                'id' => $point->id,
                'pattern' => $point->pattern,
                'meaning' => $point->meaning_vi,
                'connection' => $point->connection,
                'note' => $point->note,
                'examples' => $point->grammarExamples->map->only(['id', 'jp_text', 'reading', 'meaning_vi']),
            ]),
            'vocab' => $lesson->vocabularies->map->only(['id', 'word', 'reading', 'meaning_vi', 'part_of_speech']),
            'kanji' => $lesson->kanjis->map(fn ($kanji) => [
                ...$kanji->only(['id', 'character', 'meaning_vi', 'han_viet', 'stroke_count']),
                'on' => $kanji->on_readings->pluck('reading'),
                'kun' => $kanji->kun_readings->pluck('reading'),
                'words' => $kanji->words->map->only(['id', 'word', 'reading', 'meaning_vi']),
            ]),
        ];
    }

    public static function lessons(Collection $lessons, ?Book $book = null, string $level = 'N5'): Collection
    {
        $tab = $book && in_array($book->code, Book::minnaBookCodes($book->level->code), true)
            ? $book->skill->value
            : null;

        $route = StudyCourse::routes($book?->level->code ?? $level).'.show';

        return $lessons->map(fn ($lesson) => [
            'id' => $lesson->id,
            'number' => $lesson->number,
            'title' => $lesson->title,
            'completed' => (bool) $lesson->is_completed,
            'href' => $book
                ? ($tab ? route($route, [$lesson->number, $tab]) : route('study.lessons.show', $lesson))
                : route($route, $lesson->number),
        ]);
    }
}
