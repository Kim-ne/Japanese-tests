<?php

namespace App\Services\Contracts;

use App\Models\Lesson;
use Illuminate\Database\Eloquent\Collection;

interface LessonServiceInterface
{
    public function lesson(int $id, ?int $userId): Lesson;

    public function minnaLesson(int $number, string $tab, ?int $userId, string $level = 'N5'): Lesson;

    public function minnaLessonList(string $tab = 'grammar', string $level = 'N5'): Collection;

    public function minnaCompanionLessons(Lesson $lesson): Collection;

    public function toggleCompletion(int $userId, int $lessonId): bool;
}
