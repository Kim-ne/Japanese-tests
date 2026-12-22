<?php

namespace App\Services\Contracts;

use App\Models\Lesson;

interface LessonServiceInterface
{
    public function lesson(int $id, ?int $userId): Lesson;

    public function toggleCompletion(int $userId, int $lessonId): bool;
}
