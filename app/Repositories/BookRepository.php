<?php

namespace App\Repositories;

use App\Models\Book;
use App\Repositories\Contracts\BookRepositoryInterface;

class BookRepository implements BookRepositoryInterface
{
    public function find(int $id, ?int $userId): Book
    {
        return Book::query()
            ->withProgressCounts($userId)
            ->with([
                'level',
                'lessons' => fn ($lessons) => $lessons
                    ->withCompletionStatus($userId)
                    ->orderBy('sort_order'),
            ])
            ->findOrFail($id);
    }
}
