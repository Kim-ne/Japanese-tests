<?php

namespace App\Services\Contracts;

use App\Models\AttemptSection;
use App\Models\ExamAttempt;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\LazyCollection;

interface AttemptServiceInterface
{
    public function start(int $userId, int $examId): AttemptSection;

    public function section(int $userId, int $attemptId, int $sectionId): array;

    public function audioPath(int $userId, int $attemptId, int $sectionId, string $source, int $itemId): string;

    public function saveAnswer(int $userId, int $attemptId, int $questionId, int $optionId): void;

    public function submit(int $userId, int $attemptId, int $sectionId): ?AttemptSection;

    public function expiredSections(): LazyCollection;

    public function closeExpired(int $attemptId, int $attemptSectionId): bool;

    public function history(int $userId): LengthAwarePaginator;

    public function result(int $userId, int $attemptId): ExamAttempt;

    public function review(int $userId, int $attemptId, bool $onlyWrong): array;
}
