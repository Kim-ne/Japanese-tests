<?php

namespace App\Repositories;

use App\Models\ExamAttempt;

class AttemptScoringRepository
{
    public function lock(int $attemptId): ExamAttempt
    {
        return ExamAttempt::query()->lockForUpdate()->findOrFail($attemptId);
    }

    public function load(ExamAttempt $attempt): ExamAttempt
    {
        return $attempt->load([
            'exam.template.scoreGroups',
            'exam.questions.part',
            'answers.option:id,question_id,is_correct',
        ]);
    }

    public function save(ExamAttempt $attempt, array $result): void
    {
        foreach ($result['group_scores'] as $scoreGroupId => $score) {
            $attempt->groupScores()->create(['score_group_id' => $scoreGroupId, ...$score]);
        }

        $attempt->update([
            'total_score' => $result['total_score'],
            'passed' => $result['passed'],
            'has_full_structure' => $result['has_full_structure'],
        ]);
    }
}
