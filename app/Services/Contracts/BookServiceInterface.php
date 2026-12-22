<?php

namespace App\Services\Contracts;

use App\Models\Book;

interface BookServiceInterface
{
    public function book(int $id, ?int $userId): Book;
}
