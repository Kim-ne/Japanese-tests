<?php

use App\Services\ScoreCalculator;

it('scores weighted groups and applies both pass thresholds', function (int $earned, int $passTotal, int $score, bool $passed) {
    $result = (new ScoreCalculator)->calculate([
        1 => ['earned_points' => $earned, 'total_points' => 10, 'max_score' => 60, 'min_score' => 18],
        2 => ['earned_points' => 10, 'total_points' => 10, 'max_score' => 60, 'min_score' => 18],
    ], $passTotal);

    expect($result['total_score'])->toBe($score)
        ->and($result['has_full_structure'])->toBeTrue()
        ->and($result['passed'])->toBe($passed);
})->with([
    'all correct' => [10, 78, 120, true],
    'group cutoff and total cutoff exactly met' => [3, 78, 78, true],
    'group cutoff missed' => [2, 72, 72, false],
    'total cutoff missed' => [3, 79, 78, false],
]);

it('scores zero earned points and omits absent groups from a partial exam', function () {
    $result = (new ScoreCalculator)->calculate([
        1 => ['earned_points' => 0, 'total_points' => 6, 'max_score' => 120, 'min_score' => 38],
        2 => ['earned_points' => 0, 'total_points' => 0, 'max_score' => 60, 'min_score' => 19],
    ], 80);

    expect($result['group_scores'])->toHaveCount(1)
        ->and($result['group_scores'][1]['passed_group'])->toBeFalse()
        ->and($result['total_score'])->toBe(0)
        ->and($result['has_full_structure'])->toBeFalse()
        ->and($result['passed'])->toBeNull();
});
