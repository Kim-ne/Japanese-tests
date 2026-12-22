<?php

namespace App\Repositories\Contracts;

use App\Models\Book;

interface BookRepositoryInterface
{
    public function find(int $id, ?int $userId): Book;
}
