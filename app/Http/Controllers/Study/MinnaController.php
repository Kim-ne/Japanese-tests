<?php

namespace App\Http\Controllers\Study;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Services\Contracts\LessonServiceInterface;
use App\Support\StudyCourse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Response;

class MinnaController extends Controller
{
    public function __construct(private LessonServiceInterface $study) {}

    public function index(Request $request): Response
    {
        $level = $request->route('courseLevel', 'N5');
        $courseTitle = StudyCourse::title($level);
        $routePrefix = StudyCourse::routes($level);
        $lessons = $this->study->minnaLessonList(level: $level);

        return StudyPage::render('minna-index', [
            'lessons' => StudyPage::lessons($lessons, level: $level),
            'courseTitle' => $courseTitle,
        ], 'study.minna.index', compact('lessons', 'courseTitle', 'routePrefix'));
    }

    public function show(Request $request, int $number, string $tab = 'grammar'): Response
    {
        $level = $request->route('courseLevel', 'N5');
        $courseTitle = StudyCourse::title($level);
        $routePrefix = StudyCourse::routes($level);
        $lesson = $this->study->minnaLesson($number, $tab, $request->user()?->id, $level);
        $lessons = $this->study->minnaLessonList($tab, $level);

        $previousLesson = $lessons->last(fn ($entry) => $entry->number < $lesson->number);
        $nextLesson = $lessons->first(fn ($entry) => $entry->number > $lesson->number);
        $hasPractice = in_array($level, ['N1', 'N2', 'N3', 'N4'], true);
        $practiceFile = strtolower($level).'-grammar-practice.json';
        $tabs = ['grammar' => 'Ngữ pháp', 'vocab' => 'Từ vựng', 'kanji' => 'Kanji'];

        $somatomeUrl = $level === 'N3' && $tab === 'vocab' && Book::where('code', Book::N3_SOMATOME_VOCAB)->exists()
            ? route('study.n3.somatome')
            : null;

        return StudyPage::render('minna-lesson', [
            'somatomeUrl' => $somatomeUrl,
            'lesson' => StudyPage::lesson($lesson),
            'tab' => $tab,
            'vocabularyPractice' => $hasPractice,
            'kanjiPractice' => $hasPractice,
            'grammarPractice' => $hasPractice && $tab === 'grammar'
                ? File::json(database_path('data/study/'.$practiceFile))[$number] ?? []
                : [],
            'tabs' => collect($tabs)->map(fn ($title, $key) => [
                'title' => $title,
                'href' => route($routePrefix.'.show', [$number, $key]),
            ]),
            'course' => ['href' => route($routePrefix.'.index'), 'title' => $courseTitle],
            'previousUrl' => $previousLesson ? route($routePrefix.'.show', [$previousLesson->number, $tab]) : null,
            'nextUrl' => $nextLesson ? route($routePrefix.'.show', [$nextLesson->number, $tab]) : null,
            'completionUrl' => route($routePrefix.'.complete', [$number, $tab]),
        ], 'study.minna.lesson', compact('lesson', 'tab', 'tabs', 'previousLesson', 'nextLesson', 'courseTitle', 'routePrefix', 'somatomeUrl'));
    }

    public function complete(Request $request, int $number, string $tab): RedirectResponse
    {
        $userId = $request->user()->id;
        $level = $request->route('courseLevel', 'N5');
        $routePrefix = StudyCourse::routes($level);
        $lesson = $this->study->minnaLesson($number, $tab, $userId, $level);
        $completed = $this->study->toggleCompletion($userId, $lesson->id);

        return to_route($routePrefix.'.show', [$number, $tab])
            ->with('status', $completed ? 'Đã lưu tiến độ học.' : 'Đã bỏ đánh dấu bài học.');
    }
}
