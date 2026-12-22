<?php

namespace App\Repositories\Contracts;

use App\Models\Exam;
use Illuminate\Database\Eloquent\Collection;

interface ExamRepositoryInterface
{
    public function published(): Collection;

    public function findPublished(int $examId): Exam;

    public function availableSections(Exam $exam): Collection;
}
