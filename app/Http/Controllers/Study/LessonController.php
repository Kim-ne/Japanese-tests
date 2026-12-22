<?php

namespace App\Http\Controllers\Study;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Services\Contracts\LessonServiceInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LessonController extends Controller
{
    public function __construct(private LessonServiceInterface $study) {}

    public function show(Request $request, Lesson $lesson): View
    {
        return view('study.lesson', ['lesson' => $this->study->lesson($lesson->id, $request->user()?->id)]);
    }

    public function complete(Request $request, Lesson $lesson): RedirectResponse
    {
        $completed = $this->study->toggleCompletion($request->user()->id, $lesson->id);

        return to_route('study.lessons.show', $lesson)
            ->with('status', $completed ? 'Đã lưu tiến độ học.' : 'Đã bỏ đánh dấu bài học.');
    }
}
