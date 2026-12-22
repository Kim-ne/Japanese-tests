<?php

namespace App\Repositories\Contracts;

use App\Models\Lesson;
use App\Models\LessonProgress;

interface LessonRepositoryInterface
{
    public function find(int $id, ?int $userId): Lesson;

    public function lockUser(int $userId): void;

    public function findProgress(int $userId, int $lessonId): ?LessonProgress;

    public function createProgress(int $userId, int $lessonId): void;

    public function deleteProgress(LessonProgress $progress): void;
}
