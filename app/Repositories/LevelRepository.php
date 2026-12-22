<?php

namespace App\Repositories;

use App\Models\Level;
use App\Repositories\Contracts\LevelRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class LevelRepository implements LevelRepositoryInterface
{
    public function all(?int $userId): Collection
    {
        return $this->withProgress($userId)
            ->orderBy('sort_order')
            ->get();
    }

    public function find(int $id, ?int $userId): Level
    {
        return $this->withProgress($userId)
            ->with(['books' => fn ($books) => $books
                ->withProgressCounts($userId)
                ->orderBy('sort_order')])
            ->findOrFail($id);
    }

    private function withProgress(?int $userId): Builder
    {
        return Level::query()
            ->withCount('lessons')
            ->when($userId !== null, fn (Builder $levels) => $levels->withCount([
                'lessons as completed_lessons_count' => fn (Builder $lessons) => $lessons->completedBy($userId),
            ]));
    }
}
