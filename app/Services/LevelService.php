<?php

namespace App\Services;

use App\Models\Level;
use App\Repositories\Contracts\LevelRepositoryInterface;
use App\Services\Contracts\LevelServiceInterface;
use App\Support\StudyProgress;
use Illuminate\Database\Eloquent\Collection;

class LevelService implements LevelServiceInterface
{
    public function __construct(private LevelRepositoryInterface $levels) {}

    public function levels(?int $userId): Collection
    {
        return $this->levels->all($userId)->each(function (Level $level): void {
            $level->completion_percentage = StudyProgress::percentage($level->completed_lessons_count ?? 0, $level->lessons_count);
        });
    }

    public function level(int $id, ?int $userId): Level
    {
        $level = $this->levels->find($id, $userId);
        $level->completion_percentage = StudyProgress::percentage($level->completed_lessons_count ?? 0, $level->lessons_count);

        foreach ($level->books as $book) {
            $book->completion_percentage = StudyProgress::percentage($book->completed_lessons_count ?? 0, $book->lessons_count);
        }

        return $level;
    }
}
