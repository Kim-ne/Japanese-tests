<?php

namespace App\Repositories;

use App\Models\Book;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;
use App\Repositories\Contracts\LessonRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class LessonRepository implements LessonRepositoryInterface
{
    public function find(int $id, ?int $userId): Lesson
    {
        return $this->withContent($userId)->findOrFail($id);
    }

    public function findMinna(int $number, string $tab, ?int $userId, string $level = 'N5'): Lesson
    {
        return $this->withContent($userId)
            ->where('number', $number)
            ->whereHas('book', fn ($books) => $books->where('code', Book::minnaBookCodes($level)[$tab]))
            ->firstOrFail();
    }

    public function minnaLessonList(string $tab = 'grammar', string $level = 'N5'): Collection
    {
        return Lesson::query()
            ->whereHas('book', fn ($books) => $books->where('code', Book::minnaBookCodes($level)[$tab]))
            ->orderBy('number')
            ->get(['id', 'number', 'title']);
    }

    private function withContent(?int $userId): Builder
    {
        return Lesson::query()
            ->withCompletionStatus($userId)
            ->with([
                'book.level',
                'grammarPoints' => fn ($points) => $points->orderBy('sort_order'),
                'grammarPoints.grammarExamples' => fn ($examples) => $examples->orderBy('sort_order'),
                'vocabularies' => fn ($words) => $words->orderBy('sort_order'),
                'kanjis' => fn ($kanjis) => $kanjis->orderBy('sort_order'),
                'kanjis.readings' => fn ($readings) => $readings->orderBy('sort_order'),
                'kanjis.words' => fn ($words) => $words->orderBy('id'),
            ]);
    }

    public function minnaCompanionLessons(Lesson $lesson): Collection
    {
        $codes = Book::minnaBookCodes($lesson->book->level->code);
        if (! in_array($lesson->book->code, $codes, true)) {
            return new Collection;
        }

        return Lesson::query()
            ->where('number', $lesson->number)
            ->where('book_id', '!=', $lesson->book_id)
            ->whereHas('book', fn ($books) => $books->whereIn('code', array_values($codes)))
            ->with('book')
            ->get()
            ->sortBy('book.sort_order');
    }

    public function lockUser(int $userId): void
    {
        User::query()->lockForUpdate()->findOrFail($userId);
    }

    public function findProgress(int $userId, int $lessonId): ?LessonProgress
    {
        return LessonProgress::query()
            ->where('user_id', $userId)
            ->where('lesson_id', $lessonId)
            ->lockForUpdate()
            ->first();
    }

    public function createProgress(int $userId, int $lessonId): void
    {
        LessonProgress::query()->create([
            'user_id' => $userId,
            'lesson_id' => $lessonId,
            'completed_at' => now(),
        ]);
    }

    public function deleteProgress(LessonProgress $progress): void
    {
        $progress->delete();
    }
}
