<?php

namespace App\Services;

use finfo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class ExamAudioStorage
{
    private const DISK = 'exam_audio';

    private const MAX_BYTES = 16 * 1024 * 1024;

    private const TYPES = [
        'm4a' => ['audio/mp4', 'audio/x-m4a'],
        'mp3' => ['audio/mpeg'],
        'wav' => ['audio/x-wav', 'audio/wav', 'audio/vnd.wave'],
    ];

    public function upload(string $path, ?string $format = null): string
    {
        $format = strtolower($format ?? pathinfo($path, PATHINFO_EXTENSION));
        if (! isset(self::TYPES[$format])) {
            throw new InvalidArgumentException('Chọn tệp MP3, M4A, WAV hoặc chỉ định --format khi đọc từ stdin.');
        }

        if ($path !== '-' && ! is_file($path)) {
            throw new InvalidArgumentException('Không tìm thấy tệp âm thanh.');
        }

        $input = @fopen($path === '-' ? 'php://stdin' : $path, 'rb');
        if ($input === false) {
            throw new InvalidArgumentException('Không mở được tệp âm thanh.');
        }

        try {
            $buffer = tmpfile();
            if ($buffer === false) {
                throw new RuntimeException('Không tạo được tệp âm thanh tạm.');
            }

            try {
                $size = stream_copy_to_stream($input, $buffer, self::MAX_BYTES + 1);
                if ($size === false || $size === 0 || $size > self::MAX_BYTES) {
                    throw new InvalidArgumentException('Tệp âm thanh phải có dữ liệu và không vượt quá 16 MB.');
                }

                $temporaryPath = stream_get_meta_data($buffer)['uri'];
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
                if (! in_array($mime, self::TYPES[$format], true)) {
                    throw new InvalidArgumentException('Nội dung tệp không khớp với định dạng âm thanh.');
                }

                $name = hash_file('sha256', $temporaryPath).'.'.$format;
                $disk = Storage::disk(self::DISK);
                if (! $disk->exists($name)) {
                    rewind($buffer);
                    $staging = Str::uuid().'.tmp';
                    try {
                        $disk->put($staging, $buffer);
                        $disk->move($staging, $name);
                    } finally {
                        $disk->delete($staging);
                    }
                }

                return $name;
            } finally {
                fclose($buffer);
            }
        } finally {
            fclose($input);
        }
    }

    public function exists(string $name): bool
    {
        return preg_match('/\A[a-f0-9]{64}\.(?:m4a|mp3|wav)\z/', $name) === 1
            && Storage::disk(self::DISK)->exists($name);
    }

    public function path(string $name): string
    {
        abort_unless($this->exists($name), 404);

        return Storage::disk(self::DISK)->path($name);
    }

    public function mimeType(string $name): string
    {
        return self::TYPES[pathinfo($name, PATHINFO_EXTENSION)][0];
    }
}
