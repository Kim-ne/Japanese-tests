<?php

namespace App\Repositories;

use App\Models\Exam;
use App\Repositories\Contracts\ExamRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class ExamRepository implements ExamRepositoryInterface
{
    public function published(): Collection
    {
        return Exam::query()->where('is_published', true)->with('template.level')->orderBy('id')->get();
    }

    public function findPublished(int $examId): Exam
    {
        return Exam::query()->where('is_published', true)->with('template.level')->findOrFail($examId);
    }

    public function availableSections(Exam $exam): Collection
    {
        return $exam->template->examSections()
            ->whereHas('examParts.questions', fn ($questions) => $questions->where('exam_id', $exam->id))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }
}
