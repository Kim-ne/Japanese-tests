<?php

namespace App\Services;

final class ScoreCalculator
{
    /**
     * @param  array<int, array{earned_points: int, total_points: int, max_score: int, min_score: int}>  $groups
     */
    public function calculate(array $groups, int $passTotalScore): array
    {
        $scores = [];
        $totalScore = 0;
        $passedAllGroups = true;

        foreach ($groups as $id => $group) {
            if ($group['total_points'] === 0) {
                continue;
            }

            $scaled = (int) round($group['earned_points'] / $group['total_points'] * $group['max_score']);
            $passedGroup = $scaled >= $group['min_score'];
            $scores[$id] = [
                'earned_points' => $group['earned_points'],
                'total_points' => $group['total_points'],
                'scaled_score' => $scaled,
                'passed_group' => $passedGroup,
            ];
            $totalScore += $scaled;
            $passedAllGroups = $passedAllGroups && $passedGroup;
        }

        $hasFullStructure = $groups !== [] && count($scores) === count($groups);

        return [
            'group_scores' => $scores,
            'total_score' => $totalScore,
            'has_full_structure' => $hasFullStructure,
            'passed' => $hasFullStructure ? $passedAllGroups && $totalScore >= $passTotalScore : null,
        ];
    }
}
