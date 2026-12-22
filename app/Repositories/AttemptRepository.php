<?php

namespace App\Repositories;

use App\Enums\AttemptSectionClosedBy;
use App\Enums\ExamAttemptStatus;
use App\Models\AttemptSection;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamSection;
use App\Models\QuestionOption;
use App\Models\User;
use App\Repositories\Contracts\AttemptRepositoryInterface;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

class AttemptRepository implements AttemptRepositoryInterface
{
    public function lockUser(int $userId): void
    {
        User::query()->lockForUpdate()->findOrFail($userId);
    }

    public function ongoing(int $userId, int $examId): ?ExamAttempt
    {
        return ExamAttempt::query()
            ->where('user_id', $userId)
            ->where('exam_id', $examId)
            ->where('status', ExamAttemptStatus::InProgress)
            ->lockForUpdate()
            ->latest('id')->first();
    }

    public function create(int $userId, Exam $exam, CarbonInterface $now): ExamAttempt
    {
        $presentGroups = $exam->questions()->join('exam_parts', 'exam_parts.id', '=', 'questions.part_id')
            ->distinct()->pluck('exam_parts.score_group_id');
        $hasFullStructure = $exam->template->scoreGroups()->exists()
            && ! $exam->template->scoreGroups()->whereNotIn('id', $presentGroups)->exists();

        return $exam->examAttempts()->create([
            'user_id' => $userId,
            'status' => ExamAttemptStatus::InProgress,
            'started_at' => $now,
            'has_full_structure' => $hasFullStructure,
        ]);
    }

    public function owned(int $userId, int $attemptId, bool $lock = false): ExamAttempt
    {
        return ExamAttempt::query()->where('user_id', $userId)
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->findOrFail($attemptId);
    }

    public function active(ExamAttempt $attempt): ?AttemptSection
    {
        return $attempt->attemptSections()->whereNull('submitted_at')->with('section')->first();
    }

    public function section(ExamAttempt $attempt, int $sectionId): AttemptSection
    {
        return $attempt->attemptSections()->with('section')->where('section_id', $sectionId)->firstOrFail();
    }

    public function open(ExamAttempt $attempt, ExamSection $section, CarbonInterface $now): AttemptSection
    {
        return $attempt->attemptSections()->create([
            'section_id' => $section->id,
            'started_at' => $now,
            'expires_at' => $now->avoidMutation()->addMinutes($section->duration_min),
        ]);
    }

    public function close(AttemptSection $section, AttemptSectionClosedBy $closedBy, CarbonInterface $now): void
    {
        $section->update(['submitted_at' => $now, 'closed_by' => $closedBy]);
    }

    public function hadTimeout(ExamAttempt $attempt): bool
    {
        return $attempt->attemptSections()->where('closed_by', AttemptSectionClosedBy::Timeout)->exists();
    }

    public function questions(ExamAttempt $attempt, AttemptSection $section): Collection
    {
        return $attempt->exam->questions()
            ->whereHas('part', fn ($parts) => $parts->where('section_id', $section->section_id))
            ->join('exam_parts', 'exam_parts.id', '=', 'questions.part_id')
            ->orderBy('exam_parts.sort_order')
            ->orderBy('questions.sort_order')
            ->orderBy('questions.id')
            ->select('questions.*')
            ->with([
                'options' => fn ($options) => $options->select('id', 'question_id', 'label', 'content')->orderBy('label'),
                'part:id,mondai_no,instruction',
                'passage:id,content',
            ])
            ->get();
    }

    public function selectedOptions(ExamAttempt $attempt): array
    {
        return $attempt->answers()->pluck('option_id', 'question_id')->all();
    }

    public function optionIsAvailable(ExamAttempt $attempt, AttemptSection $section, int $questionId, int $optionId): bool
    {
        return QuestionOption::query()->whereKey($optionId)->where('question_id', $questionId)
            ->whereHas('question', fn ($questions) => $questions->where('exam_id', $attempt->exam_id)
                ->whereHas('part', fn ($parts) => $parts->where('section_id', $section->section_id)))
            ->exists();
    }

    public function saveAnswer(ExamAttempt $attempt, int $questionId, int $optionId, CarbonInterface $now): void
    {
        $attempt->answers()->updateOrCreate(
            ['question_id' => $questionId],
            ['option_id' => $optionId, 'answered_at' => $now],
        );
    }

    public function submit(ExamAttempt $attempt, bool $timedOut, CarbonInterface $now): void
    {
        $attempt->update([
            'status' => $timedOut ? ExamAttemptStatus::AutoSubmitted : ExamAttemptStatus::Submitted,
            'submitted_at' => $now,
        ]);
    }

    public function result(ExamAttempt $attempt): ExamAttempt
    {
        return $attempt->load(['exam.template.level', 'groupScores.scoreGroup']);
    }
}
