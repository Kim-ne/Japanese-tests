<?php

namespace App\Console\Commands;

use App\Services\Contracts\ContentImportServiceInterface;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ImportJlptContent extends Command
{
    protected $signature = 'jlpt:import
        {kind : lesson hoặc exam}
        {file : Đường dẫn tới tệp hoặc - để đọc từ stdin}
        {--format= : csv hoặc json, bắt buộc nếu đọc từ stdin}
        {--publish : Công khai đề thi vừa nhập}';

    protected $description = 'Nhập một bài học hoặc một đề thi JLPT từ tệp CSV/JSON';

    public function handle(ContentImportServiceInterface $importer): int
    {
        try {
            $kind = $this->argument('kind');
            $id = $importer->import($kind, $this->argument('file'), $this->option('format'), (bool) $this->option('publish'));
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->error("{$field}: {$message}");
                }
            }

            return self::FAILURE;
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Đã nhập '.($kind === 'lesson' ? 'bài học' : 'đề thi')." #{$id}.");

        return self::SUCCESS;
    }
}
