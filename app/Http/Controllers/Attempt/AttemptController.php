<?php

namespace App\Http\Controllers\Attempt;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewAttemptRequest;
use App\Http\Requests\SaveAttemptAnswerRequest;
use App\Http\Resources\QuestionResource;
use App\Services\Contracts\AttemptServiceInterface;
use App\Services\ExamAudioStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AttemptController extends Controller
{
    public function __construct(private AttemptServiceInterface $attempts) {}

    public function section(Request $request, int $attempt, int $section): Response
    {
        $data = $this->attempts->section($request->user()->id, $attempt, $section);
        $data['questions'] = collect(QuestionResource::collection($data['questions'])->resolve($request))
            ->groupBy('part.id');

        return response()->view('attempts.section', $data)->header('Cache-Control', 'no-store');
    }

    public function audio(Request $request, ExamAudioStorage $audio, int $attempt, int $section, string $source, int $item): BinaryFileResponse
    {
        $name = $this->attempts->audioPath($request->user()->id, $attempt, $section, $source, $item);

        return response()->file($audio->path($name), [
            'Content-Type' => $audio->mimeType($name),
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ])->setPrivate();
    }

    public function saveAnswer(SaveAttemptAnswerRequest $request, int $attempt): Response
    {
        $this->attempts->saveAnswer($request->user()->id, $attempt, $request->integer('question_id'), $request->integer('option_id'));

        return response()->noContent();
    }

    public function submit(Request $request, int $attempt, int $section): RedirectResponse
    {
        $next = $this->attempts->submit($request->user()->id, $attempt, $section);

        return $next === null
            ? to_route('attempts.show', $attempt)
            : to_route('attempts.sections.show', [$attempt, $next->section_id]);
    }

    public function index(Request $request): Response
    {
        return response()->view('attempts.index', ['attempts' => $this->attempts->history($request->user()->id)])
            ->header('Cache-Control', 'no-store');
    }

    public function review(ReviewAttemptRequest $request, int $attempt): Response
    {
        $onlyWrong = $request->validated('filter', 'wrong') !== 'all';
        $data = $this->attempts->review($request->user()->id, $attempt, $onlyWrong);

        return response()->view('attempts.review', $data)->header('Cache-Control', 'no-store');
    }

    public function show(Request $request, int $attempt): Response
    {
        return response()->view('attempts.result', ['attempt' => $this->attempts->result($request->user()->id, $attempt)])
            ->header('Cache-Control', 'no-store');
    }
}
