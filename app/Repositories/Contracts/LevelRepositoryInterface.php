<?php

namespace App\Repositories\Contracts;

use App\Models\Level;
use Illuminate\Database\Eloquent\Collection;

interface LevelRepositoryInterface
{
    public function all(?int $userId): Collection;

    public function find(int $id, ?int $userId): Level;
}
