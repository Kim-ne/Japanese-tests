<?php

namespace App\Http\Controllers\Study;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Lesson;
use App\Services\Contracts\LessonServiceInterface;
use App\Support\StudyCourse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class LessonController extends Controller
{
    public function __construct(private LessonServiceInterface $study) {}

    public function show(Request $request, Lesson $lesson): Response
    {
        $lesson = $this->study->lesson($lesson->id, $request->user()?->id);

        $minnaCompanions = $this->study->minnaCompanionLessons($lesson);

        $unifiedLesson = $minnaCompanions->isNotEmpty()
            ? route(StudyCourse::routes($lesson->book->level->code).'.show', [$lesson->number, $lesson->book->skill->value])
            : null;

        $isSomatome = $lesson->book->code === Book::N3_SOMATOME_VOCAB;
        $label = $isSomatome ? sprintf('Tuần %d · Ngày %d', intdiv($lesson->number - 1, 7) + 1, ($lesson->number - 1) % 7 + 1) : null;
        $nearby = $isSomatome
            ? $lesson->book->lessons()->whereIn('number', [$lesson->number - 1, $lesson->number + 1])->pluck('id', 'number')
            : collect();
        $previousUrl = $nearby->has($lesson->number - 1) ? route('study.lessons.show', $nearby[$lesson->number - 1]) : null;
        $nextUrl = $nearby->has($lesson->number + 1) ? route('study.lessons.show', $nearby[$lesson->number + 1]) : null;

        return StudyPage::render('lesson', [
            'lessonLabel' => $label,
            'vocabularyPractice' => $isSomatome,
            'previousUrl' => $previousUrl,
            'nextUrl' => $nextUrl,
            'weeklyReview' => $isSomatome && $lesson->number % 7 === 0,
            'lesson' => StudyPage::lesson($lesson),
            'level' => ['code' => $lesson->book->level->code, 'href' => route('study.levels.show', $lesson->book->level)],
            'course' => ['title' => $lesson->book->title, 'href' => $isSomatome ? route('study.n3.somatome') : route('study.books.show', $lesson->book)],
            'completionUrl' => route('study.lessons.complete', $lesson),
            'unifiedLesson' => $unifiedLesson,
        ], 'study.lesson', compact('lesson', 'minnaCompanions', 'unifiedLesson', 'label'));
    }

    public function complete(Request $request, Lesson $lesson): RedirectResponse
    {
        $completed = $this->study->toggleCompletion($request->user()->id, $lesson->id);

        return to_route('study.lessons.show', $lesson)
            ->with('status', $completed ? 'Đã lưu tiến độ học.' : 'Đã bỏ đánh dấu bài học.');
    }
}
