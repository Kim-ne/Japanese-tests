<?php

namespace App\Services\Contracts;

use App\Models\Level;
use Illuminate\Database\Eloquent\Collection;

interface LevelServiceInterface
{
    public function levels(?int $userId): Collection;

    public function level(int $id, ?int $userId): Level;
}
