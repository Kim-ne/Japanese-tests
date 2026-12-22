<?php

namespace App\Services\Contracts;

use App\Models\AttemptSection;
use App\Models\ExamAttempt;

interface AttemptServiceInterface
{
    public function start(int $userId, int $examId): AttemptSection;

    public function section(int $userId, int $attemptId, int $sectionId): array;

    public function saveAnswer(int $userId, int $attemptId, int $questionId, int $optionId): void;

    public function submit(int $userId, int $attemptId, int $sectionId): ?AttemptSection;

    public function result(int $userId, int $attemptId): ExamAttempt;
}
