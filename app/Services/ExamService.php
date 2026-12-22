<?php

namespace App\Services;

use App\Repositories\Contracts\ExamRepositoryInterface;
use App\Services\Contracts\ExamServiceInterface;
use Illuminate\Database\Eloquent\Collection;

class ExamService implements ExamServiceInterface
{
    public function __construct(private ExamRepositoryInterface $exams) {}

    public function exams(): Collection
    {
        return $this->exams->published();
    }

    public function details(int $examId): array
    {
        $exam = $this->exams->findPublished($examId);

        return ['exam' => $exam, 'sections' => $this->exams->availableSections($exam)];
    }
}
