<?php

namespace App\Repositories\Contracts;

use App\Models\Lesson;
use App\Models\LessonProgress;
use Illuminate\Database\Eloquent\Collection;

interface LessonRepositoryInterface
{
    public function find(int $id, ?int $userId): Lesson;

    public function findMinna(int $number, string $tab, ?int $userId, string $level = 'N5'): Lesson;

    public function minnaLessonList(string $tab = 'grammar', string $level = 'N5'): Collection;

    public function minnaCompanionLessons(Lesson $lesson): Collection;

    public function lockUser(int $userId): void;

    public function findProgress(int $userId, int $lessonId): ?LessonProgress;

    public function createProgress(int $userId, int $lessonId): void;

    public function deleteProgress(LessonProgress $progress): void;
}
