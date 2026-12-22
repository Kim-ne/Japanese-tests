<?php

namespace App\Listeners;

use App\Enums\ExamAttemptStatus;
use App\Events\AttemptSubmitted;
use App\Repositories\AttemptScoringRepository;
use App\Services\ScoreCalculator;
use Illuminate\Support\Facades\DB;

class ScoreAttempt
{
    public function __construct(
        private AttemptScoringRepository $attempts,
        private ScoreCalculator $calculator,
    ) {}

    public function handle(AttemptSubmitted $event): void
    {
        DB::transaction(function () use ($event): void {
            $attempt = $this->attempts->lock($event->attemptId);
            if ($attempt->status === ExamAttemptStatus::InProgress || $attempt->total_score !== null) {
                return;
            }

            $this->attempts->load($attempt);
            $template = $attempt->exam->template;
            $groups = $template->scoreGroups->mapWithKeys(fn ($group) => [$group->id => [
                'max_score' => $group->max_score,
                'min_score' => $group->min_score,
                'earned_points' => 0,
                'total_points' => 0,
            ]])->all();
            $answers = $attempt->answers->keyBy('question_id');

            foreach ($attempt->exam->questions as $question) {
                $group = $question->part->score_group_id;
                $answer = $answers->get($question->id);
                $option = $answer?->option;
                $correct = $option?->question_id === $question->id && $option->is_correct;
                $answer?->update(['is_correct' => $correct]);

                if (isset($groups[$group])) {
                    $groups[$group]['total_points'] += $question->points;
                    $groups[$group]['earned_points'] += $correct ? $question->points : 0;
                }
            }

            $this->attempts->save($attempt, $this->calculator->calculate($groups, $template->pass_total_score));
        });
    }
}
