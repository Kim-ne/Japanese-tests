<?php

namespace App\Repositories;

use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;
use App\Repositories\Contracts\LessonRepositoryInterface;

class LessonRepository implements LessonRepositoryInterface
{
    public function find(int $id, ?int $userId): Lesson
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
            ])
            ->findOrFail($id);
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
