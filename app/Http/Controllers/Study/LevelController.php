<?php

namespace App\Http\Controllers\Study;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Level;
use App\Services\Contracts\LevelServiceInterface;
use App\Support\StudyCourse;
use Illuminate\Http\Request;
use Inertia\Response;

class LevelController extends Controller
{
    private const HIDDEN_BOOK_CODES = [
        'N5' => ['minna_n5', 'study_n5', 'study_n5_kanji'],
        'N4' => ['minna_n4', 'study_n4'],
    ];

    public function __construct(private LevelServiceInterface $study) {}

    public function index(Request $request): Response
    {
        $levels = $this->study->levels($request->user()?->id);

        return StudyPage::render('levels', ['levels' => $levels->map(fn ($level) => [
            ...$level->only(['id', 'code', 'name', 'lessons_count', 'completed_lessons_count']),
            'href' => route('study.levels.show', $level),
        ])], 'study.levels', ['levels' => $levels]);
    }

    public function show(Request $request, Level $level): Response
    {
        $level = $this->study->level($level->id, $request->user()?->id);

        $minnaCode = Book::minnaBookCodes($level->code)['grammar'] ?? null;
        $courseBook = $minnaCode === null ? null : $level->books->firstWhere('code', $minnaCode);
        $course = $courseBook ? [
            'title' => StudyCourse::title($level->code),
            'href' => route(StudyCourse::routes($level->code).'.index'),
            'lessons_count' => $courseBook->lessons_count,
        ] : null;

        $books = $level->books->whereNotIn('code', self::HIDDEN_BOOK_CODES[$level->code] ?? [])->values();

        return StudyPage::render('level', [
            'level' => $level->only(['code', 'name', 'lessons_count', 'completed_lessons_count']),
            'minna' => $course,
            'books' => $books->map(fn ($book) => [
                ...$book->only(['id', 'title', 'code', 'skill', 'lessons_count', 'completed_lessons_count']),
                'href' => $book->code === Book::N3_SOMATOME_VOCAB ? route('study.n3.somatome') : route('study.books.show', $book),
            ]),
        ], 'study.level', compact('level', 'course', 'books'));
    }
}
