<?php

namespace App\Repositories\Contracts;

use App\Enums\AttemptSectionClosedBy;
use App\Models\AttemptSection;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamSection;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\LazyCollection;

interface AttemptRepositoryInterface
{
    public function lockUser(int $userId): void;

    public function ongoing(int $userId, int $examId): ?ExamAttempt;

    public function create(int $userId, Exam $exam, CarbonInterface $now): ExamAttempt;

    public function owned(int $userId, int $attemptId, bool $lock = false): ExamAttempt;

    public function active(ExamAttempt $attempt): ?AttemptSection;

    public function expiredSections(CarbonInterface $cutoff): LazyCollection;

    public function lockAttempt(int $attemptId): ?ExamAttempt;

    public function section(ExamAttempt $attempt, int $sectionId): AttemptSection;

    public function open(ExamAttempt $attempt, ExamSection $section, CarbonInterface $now): AttemptSection;

    public function close(AttemptSection $section, AttemptSectionClosedBy $closedBy, CarbonInterface $now): void;

    public function hadTimeout(ExamAttempt $attempt): bool;

    public function questions(ExamAttempt $attempt, AttemptSection $section): Collection;

    public function audioPath(ExamAttempt $attempt, AttemptSection $section, string $source, int $itemId): ?string;

    public function selectedOptions(ExamAttempt $attempt, array $questionIds): array;

    public function optionIsAvailable(ExamAttempt $attempt, AttemptSection $section, int $questionId, int $optionId): bool;

    public function saveAnswer(ExamAttempt $attempt, int $questionId, int $optionId, CarbonInterface $now): void;

    public function submit(ExamAttempt $attempt, bool $timedOut, CarbonInterface $now): void;

    public function history(int $userId): LengthAwarePaginator;

    public function result(ExamAttempt $attempt): ExamAttempt;

    public function reviewQuestions(ExamAttempt $attempt, bool $onlyWrong): Collection;
}
