<?php

namespace App\Services;

use App\Models\Lesson;
use App\Repositories\Contracts\LessonRepositoryInterface;
use App\Services\Contracts\LessonServiceInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class LessonService implements LessonServiceInterface
{
    public function __construct(private LessonRepositoryInterface $lessons) {}

    public function lesson(int $id, ?int $userId): Lesson
    {
        return $this->lessons->find($id, $userId);
    }

    public function minnaLesson(int $number, string $tab, ?int $userId, string $level = 'N5'): Lesson
    {
        return $this->lessons->findMinna($number, $tab, $userId, $level);
    }

    public function minnaLessonList(string $tab = 'grammar', string $level = 'N5'): Collection
    {
        return $this->lessons->minnaLessonList($tab, $level);
    }

    public function minnaCompanionLessons(Lesson $lesson): Collection
    {
        return $this->lessons->minnaCompanionLessons($lesson);
    }

    public function toggleCompletion(int $userId, int $lessonId): bool
    {
        return DB::transaction(function () use ($userId, $lessonId): bool {
            // Lock the owner so simultaneous requests are serialized even before a progress row exists.
            $this->lessons->lockUser($userId);
            $progress = $this->lessons->findProgress($userId, $lessonId);

            if ($progress !== null) {
                $this->lessons->deleteProgress($progress);

                return false;
            }

            $this->lessons->createProgress($userId, $lessonId);

            return true;
        }, attempts: 3);
    }
}
