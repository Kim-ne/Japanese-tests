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
    'autosave_per_minute' => (int) env('JLPT_AUTOSAVE_PER_MINUTE', 120),

    'score_group_names' => [
        'language_knowledge' => 'Kiến thức ngôn ngữ',
        'reading' => 'Đọc hiểu',
        'language_knowledge_reading' => 'Kiến thức ngôn ngữ và Đọc hiểu',
        'listening' => 'Nghe hiểu',
    ],
    'section_names' => [
        'language_knowledge_reading' => 'Từ vựng, Ngữ pháp và Đọc hiểu',
        'vocabulary' => 'Từ vựng',
        'grammar_reading' => 'Ngữ pháp và Đọc hiểu',
        'listening' => 'Nghe hiểu',
    ],
    'section_score_groups' => [
        'language_knowledge_reading' => ['language_knowledge', 'reading'],
        'vocabulary' => ['language_knowledge', 'language_knowledge_reading'],
        'grammar_reading' => ['language_knowledge', 'reading', 'language_knowledge_reading'],
        'listening' => ['listening'],
    ],

    // Mondai của đề mẫu tự soạn. Đề nhập mới khai báo các mondai trong tệp.
    'n5_sample_parts' => [
        'vocabulary' => [
            ['mondai_no' => 1, 'type' => 'vocabulary', 'instruction' => 'Chọn cách đọc hoặc từ phù hợp.'],
        ],
        'grammar_reading' => [
            ['mondai_no' => 1, 'type' => 'grammar', 'instruction' => 'Chọn từ thích hợp để điền vào chỗ trống.'],
            ['mondai_no' => 2, 'type' => 'reading', 'instruction' => 'Đọc đoạn văn và chọn câu trả lời.'],
        ],
    ],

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
