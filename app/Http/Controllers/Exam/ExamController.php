<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Services\Contracts\AttemptServiceInterface;
use App\Services\Contracts\ExamServiceInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ExamController extends Controller
{
    public function __construct(private ExamServiceInterface $exams, private AttemptServiceInterface $attempts) {}

    public function index(): View
    {
        return view('exams.index', ['exams' => $this->exams->exams()]);
    }

    public function show(int $exam): View
    {
        return view('exams.show', $this->exams->details($exam));
    }

    public function start(Request $request, int $exam): RedirectResponse
    {
        $active = $this->attempts->start($request->user()->id, $exam);

        return to_route('attempts.sections.show', [$active->attempt_id, $active->section_id]);
    }
}
