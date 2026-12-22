<?php

namespace App\Support;

class StudyProgress
{
    public static function percentage(int $completed, int $total): int
    {
        return $total === 0 ? 0 : (int) round($completed / $total * 100);
    }
}
