<?php

namespace App\Services;

use App\Services\Contracts\ContentImportServiceInterface;
use App\Services\Import\ContentFile;
use App\Services\Import\ExamImporter;
use App\Services\Import\LessonImporter;
use InvalidArgumentException;

class ContentImportService implements ContentImportServiceInterface
{
    public function __construct(
        private ContentFile $files,
        private LessonImporter $lessons,
        private ExamImporter $exams,
    ) {}

    public function import(string $kind, string $path, ?string $format, bool $publish): int
    {
        if (! in_array($kind, ['lesson', 'exam'], true) || ($kind === 'lesson' && $publish)) {
            throw new InvalidArgumentException('Chọn lesson hoặc exam. Chỉ đề thi hỗ trợ --publish.');
        }

        $format = strtolower($format ?? pathinfo($path, PATHINFO_EXTENSION));
        if (! in_array($format, ['csv', 'json'], true)) {
            throw new InvalidArgumentException('Chọn tệp .csv, .json hoặc dùng --format=csv|json khi đọc từ stdin.');
        }

        $data = $this->files->read($kind, $path, $format);

        return $kind === 'lesson' ? $this->lessons->import($data) : $this->exams->import($data, $publish);
    }
}
