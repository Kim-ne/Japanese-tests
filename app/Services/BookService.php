<?php

namespace App\Services;

use App\Models\Book;
use App\Repositories\Contracts\BookRepositoryInterface;
use App\Services\Contracts\BookServiceInterface;
use App\Support\StudyProgress;

class BookService implements BookServiceInterface
{
    public function __construct(private BookRepositoryInterface $books) {}

    public function book(int $id, ?int $userId): Book
    {
        $book = $this->books->find($id, $userId);
        $book->completion_percentage = StudyProgress::percentage($book->completed_lessons_count ?? 0, $book->lessons_count);

        return $book;
    }
}
