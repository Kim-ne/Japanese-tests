<?php

namespace App\Console\Commands;

use App\Services\ExamAudioStorage;
use Illuminate\Console\Command;
use InvalidArgumentException;

class UploadJlptAudio extends Command
{
    protected $signature = 'jlpt:audio
        {file : Đường dẫn tệp hoặc - để đọc từ stdin}
        {--format= : mp3, m4a hoặc wav, bắt buộc khi đọc từ stdin}';

    protected $description = 'Lưu tệp âm thanh riêng tư và in mã dùng khi nhập đề JLPT';

    public function handle(ExamAudioStorage $audio): int
    {
        try {
            $this->line($audio->upload($this->argument('file'), $this->option('format')));
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
