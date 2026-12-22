<?php

namespace App\Services;

use App\Enums\AttemptSectionClosedBy;
use App\Enums\ExamAttemptStatus;
use App\Events\AttemptSubmitted;
use App\Models\AttemptSection;
use App\Models\ExamAttempt;
use App\Repositories\Contracts\AttemptRepositoryInterface;
use App\Repositories\Contracts\ExamRepositoryInterface;
use App\Services\Contracts\AttemptServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttemptService implements AttemptServiceInterface
{
    public function __construct(
        private AttemptRepositoryInterface $attempts,
        private ExamRepositoryInterface $exams,
    ) {}

    public function start(int $userId, int $examId): AttemptSection
    {
        return DB::transaction(function () use ($userId, $examId): AttemptSection {
            $this->attempts->lockUser($userId);
            $exam = $this->exams->findPublished($examId);
            $attempt = $this->attempts->ongoing($userId, $exam->id);

            if ($attempt !== null) {
                return $this->attempts->active($attempt) ?? abort(409, 'Không có phần thi đang mở.');
            }

            $first = $this->exams->availableSections($exam)->first();
            abort_if($first === null, 409, 'Đề thi chưa có câu hỏi.');

            $now = now();

            return $this->attempts->open($this->attempts->create($userId, $exam, $now), $first, $now);
        }, attempts: 3);
    }

    public function section(int $userId, int $attemptId, int $sectionId): array
    {
        $attempt = $this->attempts->owned($userId, $attemptId);
        $section = $this->attempts->section($attempt, $sectionId);
        abort_unless($attempt->status === ExamAttemptStatus::InProgress && $section->submitted_at === null, 404);

        $now = now();
        $expired = $now->gte($section->expires_at);

        return [
            'attempt' => $attempt,
            'attemptSection' => $section,
            'questions' => $expired ? collect() : $this->attempts->questions($attempt, $section),
            'selectedOptions' => $expired ? [] : $this->attempts->selectedOptions($attempt),
            'serverNow' => $now,
        ];
    }

    public function saveAnswer(int $userId, int $attemptId, int $questionId, int $optionId): void
    {
        DB::transaction(function () use ($userId, $attemptId, $questionId, $optionId): void {
            $attempt = $this->attempts->owned($userId, $attemptId, lock: true);
            $section = $this->attempts->active($attempt);
            abort_unless($attempt->status === ExamAttemptStatus::InProgress && $section !== null, 409, 'Bài thi đã đóng.');

            $now = now();
            abort_if($now->gt($section->expires_at->avoidMutation()->addSeconds(max(0, config('jlpt.grace_seconds')))), 409, 'Phần thi đã hết giờ.');

            if (! $this->attempts->optionIsAvailable($attempt, $section, $questionId, $optionId)) {
                throw ValidationException::withMessages(['option_id' => 'Lựa chọn không thuộc câu hỏi của phần thi hiện tại.']);
            }

            $this->attempts->saveAnswer($attempt, $questionId, $optionId, $now);
        }, attempts: 3);
    }

    public function submit(int $userId, int $attemptId, int $sectionId): ?AttemptSection
    {
        return DB::transaction(function () use ($userId, $attemptId, $sectionId): ?AttemptSection {
            $attempt = $this->attempts->owned($userId, $attemptId, lock: true);
            $section = $this->attempts->section($attempt, $sectionId);

            if ($section->submitted_at !== null) {
                return $this->attempts->active($attempt);
            }

            abort_unless($attempt->status === ExamAttemptStatus::InProgress, 409);
            $now = now();
            $timedOut = $now->gte($section->expires_at);
            $this->attempts->close($section, $timedOut ? AttemptSectionClosedBy::Timeout : AttemptSectionClosedBy::User, $now);

            $available = $this->exams->availableSections($attempt->exam);
            $current = $available->search(fn ($candidate) => $candidate->id === $section->section_id);
            $next = $current === false ? null : $available->get($current + 1);

            if ($next !== null) {
                return $this->attempts->open($attempt, $next, $now);
            }

            $this->attempts->submit($attempt, $timedOut || $this->attempts->hadTimeout($attempt), $now);
            event(new AttemptSubmitted($attempt->id));

            return null;
        }, attempts: 3);
    }

    public function history(int $userId): LengthAwarePaginator
    {
        return $this->attempts->history($userId);
    }

    public function result(int $userId, int $attemptId): ExamAttempt
    {
        return $this->attempts->result($this->submittedAttempt($userId, $attemptId));
    }

    public function review(int $userId, int $attemptId, bool $onlyWrong): array
    {
        $attempt = $this->submittedAttempt($userId, $attemptId);

        return [
            'attempt' => $attempt->load('exam'),
            'questions' => $this->attempts->reviewQuestions($attempt, $onlyWrong),
            'onlyWrong' => $onlyWrong,
        ];
    }

    private function submittedAttempt(int $userId, int $attemptId): ExamAttempt
    {
        $attempt = $this->attempts->owned($userId, $attemptId);
        abort_if($attempt->status === ExamAttemptStatus::InProgress, 404);

        return $attempt;
    }
}
