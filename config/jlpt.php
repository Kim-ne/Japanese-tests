<?php

$threeGroups = [
    'language_knowledge' => ['max_score' => 60, 'min_score' => 19],
    'reading' => ['max_score' => 60, 'min_score' => 19],
    'listening' => ['max_score' => 60, 'min_score' => 19],
];

$twoGroups = [
    'language_knowledge_reading' => ['max_score' => 120, 'min_score' => 38],
    'listening' => ['max_score' => 60, 'min_score' => 19],
];

return [
    // Số liệu tạm theo Phụ lục A của JLPT_PLAN.md, chưa đối chiếu nguồn chính thức.
    'total_score' => 180,
    'grace_seconds' => (int) env('JLPT_GRACE_SECONDS', 5),

    'levels' => [
        'N1' => [
            'pass_total_score' => 100,
            'score_groups' => $threeGroups,
            'sections' => [
                'language_knowledge_reading' => ['duration_min' => 110, 'has_audio' => false],
                'listening' => ['duration_min' => 60, 'has_audio' => true],
            ],
        ],
        'N2' => [
            'pass_total_score' => 90,
            'score_groups' => $threeGroups,
            'sections' => [
                'language_knowledge_reading' => ['duration_min' => 105, 'has_audio' => false],
                'listening' => ['duration_min' => 50, 'has_audio' => true],
            ],
        ],
        'N3' => [
            'pass_total_score' => 95,
            'score_groups' => $threeGroups,
            'sections' => [
                'vocabulary' => ['duration_min' => 30, 'has_audio' => false],
                'grammar_reading' => ['duration_min' => 70, 'has_audio' => false],
                'listening' => ['duration_min' => 40, 'has_audio' => true],
            ],
        ],
        'N4' => [
            'pass_total_score' => 90,
            'score_groups' => $twoGroups,
            'sections' => [
                'vocabulary' => ['duration_min' => 25, 'has_audio' => false],
                'grammar_reading' => ['duration_min' => 55, 'has_audio' => false],
                'listening' => ['duration_min' => 35, 'has_audio' => true],
            ],
        ],
        'N5' => [
            'pass_total_score' => 80,
            'score_groups' => $twoGroups,
            'sections' => [
                'vocabulary' => ['duration_min' => 20, 'has_audio' => false],
                'grammar_reading' => ['duration_min' => 40, 'has_audio' => false],
                'listening' => ['duration_min' => 30, 'has_audio' => true],
            ],
        ],
    ],
];
