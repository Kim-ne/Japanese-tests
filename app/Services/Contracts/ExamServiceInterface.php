<?php

namespace App\Services\Contracts;

use Illuminate\Database\Eloquent\Collection;

interface ExamServiceInterface
{
    public function exams(): Collection;

    public function details(int $examId): array;
}
