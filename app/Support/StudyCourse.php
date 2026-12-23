<?php

namespace App\Support;

final class StudyCourse
{
    public static function title(string $level): string
    {
        return match ($level) {
            'N1' => 'Ôn tập N1 theo chủ đề',
            'N2' => 'Ôn tập N2 theo chủ đề',
            'N3' => 'Ôn tập N3 theo chủ đề',
            'N4' => 'Minna no Nihongo II',
            default => 'Minna no Nihongo I',
        };
    }

    public static function routes(string $level): string
    {
        return match ($level) {
            'N1' => 'study.n1',
            'N2' => 'study.n2',
            'N3' => 'study.n3',
            'N4' => 'study.minna.n4',
            default => 'study.minna',
        };
    }
}
