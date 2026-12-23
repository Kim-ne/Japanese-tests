<?php

namespace App\Http\Controllers\Study;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Services\Contracts\BookServiceInterface;
use Illuminate\Http\Request;
use Inertia\Response;

class BookController extends Controller
{
    public function __construct(private BookServiceInterface $study) {}

    public function somatome(Request $request): Response
    {
        return $this->show($request, Book::query()->where('code', Book::N3_SOMATOME_VOCAB)->firstOrFail());
    }

    public function show(Request $request, Book $book): Response
    {
        $book = $this->study->book($book->id, $request->user()?->id);

        $lessons = StudyPage::lessons($book->lessons, $book);
        $weeks = $book->code === Book::N3_SOMATOME_VOCAB ? $lessons->chunk(7)->map->values()->values() : null;

        return StudyPage::render('book', [
            'book' => $book->only(['title', 'lessons_count', 'completed_lessons_count']),
            'level' => ['code' => $book->level->code, 'href' => route('study.levels.show', $book->level)],
            'lessons' => $lessons,
            'weeks' => $weeks,
        ], 'study.book', compact('book', 'lessons', 'weeks'));
    }
}
