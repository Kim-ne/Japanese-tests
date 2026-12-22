<?php

namespace App\Services\Import;

use InvalidArgumentException;
use JsonException;

class ContentFile
{
    public function read(string $kind, string $path, string $format): array
    {
        if ($path !== '-' && ! is_file($path)) {
            throw new InvalidArgumentException('Không tìm thấy tệp nhập.');
        }

        $stream = @fopen($path === '-' ? 'php://stdin' : $path, 'rb');
        if ($stream === false) {
            throw new InvalidArgumentException('Không đọc được tệp nhập.');
        }

        try {
            if ($format === 'json') {
                $contents = stream_get_contents($stream);
                if ($contents === false) {
                    throw new InvalidArgumentException('Không đọc hết được tệp JSON.');
                }

                return $this->json($contents);
            }

            return $this->csv($kind, $stream);
        } finally {
            fclose($stream);
        }
    }

    private function json(string $contents): array
    {
        try {
            $data = json_decode($this->withoutBom($contents), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException('JSON không hợp lệ: '.$exception->getMessage(), previous: $exception);
        }

        if (! is_array($data) || array_is_list($data)) {
            throw new InvalidArgumentException('Tệp JSON phải chứa một đối tượng bài học hoặc đề thi.');
        }

        return $data;
    }

    private function csv(string $kind, $stream): array
    {
        $header = fgetcsv($stream, escape: '');
        if ($header === false || ! is_string($header[0])) {
            throw new InvalidArgumentException('Tệp CSV thiếu dòng tiêu đề.');
        }

        $header[0] = $this->withoutBom($header[0]);
        $header = array_map('trim', $header);
        if (! in_array('record_type', $header, true) || count($header) !== count(array_unique($header))) {
            throw new InvalidArgumentException('Tiêu đề CSV phải có record_type và mỗi tên cột chỉ xuất hiện một lần.');
        }

        $types = $kind === 'lesson' ? [
            'lesson' => ['level', 'book_code', 'book_title', 'book_skill', 'number', 'title'],
            'grammar' => ['ref', 'pattern', 'meaning_vi', 'connection', 'note'],
            'example' => ['ref', 'jp_text', 'reading', 'meaning_vi'],
            'vocab' => ['word', 'reading', 'meaning_vi', 'part_of_speech'],
            'kanji' => ['ref', 'character', 'meaning_vi', 'han_viet', 'stroke_count', 'on_readings', 'kun_readings'],
            'kanji_word' => ['ref', 'word', 'reading', 'meaning_vi'],
        ] : [
            'exam' => ['level', 'title', 'description'],
            'question' => [
                'section', 'score_group', 'mondai_no', 'type', 'instruction', 'content', 'explanation',
                'passage', 'audio_path', 'passage_audio_path', 'points', 'option_1', 'option_2', 'option_3', 'option_4', 'correct_option',
            ],
        ];

        $unknownColumns = array_diff($header, ['record_type', ...array_merge(...array_values($types))]);
        if ($unknownColumns !== []) {
            throw new InvalidArgumentException('Cột CSV không hợp lệ: '.implode(', ', $unknownColumns));
        }

        $rows = [];
        $record = 1;
        while (($values = fgetcsv($stream, escape: '')) !== false) {
            $record++;
            if ($values === [null]) {
                continue;
            }

            if (count($values) !== count($header) || ! mb_check_encoding($values, 'UTF-8')) {
                throw new InvalidArgumentException("Bản ghi CSV {$record} phải dùng UTF-8 và có đủ số cột.");
            }

            $row = array_filter(array_combine($header, array_map('trim', $values)), fn ($value) => $value !== '');
            $type = $row['record_type'] ?? '';
            unset($row['record_type']);
            if (! isset($types[$type]) || array_diff(array_keys($row), $types[$type]) !== []) {
                throw new InvalidArgumentException("Bản ghi CSV {$record} có loại hoặc cột dữ liệu không phù hợp.");
            }

            $rows[$type][] = $row;
        }

        $metadata = $rows[$kind] ?? [];
        if (count($metadata) !== 1) {
            throw new InvalidArgumentException("Tệp CSV phải có đúng một bản ghi {$kind}.");
        }

        return $kind === 'lesson'
            ? $this->lesson($metadata[0], $rows)
            : $this->exam($metadata[0], $rows['question'] ?? []);
    }

    private function lesson(array $meta, array $rows): array
    {
        $grammar = $this->linkRows($rows['grammar'] ?? [], $rows['example'] ?? [], 'examples');
        $kanji = $this->linkRows($rows['kanji'] ?? [], $rows['kanji_word'] ?? [], 'words');

        foreach ($kanji as &$item) {
            foreach (['on_readings', 'kun_readings'] as $key) {
                if (isset($item[$key])) {
                    $item[$key] = array_map('trim', explode('|', $item[$key]));
                }
            }
        }
        unset($item);

        return [
            'level' => $meta['level'] ?? null,
            'book' => [
                'code' => $meta['book_code'] ?? null,
                'title' => $meta['book_title'] ?? null,
                'skill' => $meta['book_skill'] ?? null,
            ],
            'number' => $meta['number'] ?? null,
            'title' => $meta['title'] ?? null,
            'grammar' => $grammar,
            'vocabulary' => $rows['vocab'] ?? [],
            'kanji' => $kanji,
        ];
    }

    private function linkRows(array $parents, array $children, string $childKey): array
    {
        $byRef = [];
        foreach ($parents as $parent) {
            $ref = $parent['ref'] ?? '';
            if ($ref === '' || isset($byRef[$ref])) {
                throw new InvalidArgumentException("Mỗi bản ghi cha của {$childKey} cần một ref duy nhất.");
            }

            unset($parent['ref']);
            $byRef[$ref] = [...$parent, $childKey => []];
        }

        foreach ($children as $child) {
            $ref = $child['ref'] ?? '';
            if (! isset($byRef[$ref])) {
                throw new InvalidArgumentException("Không tìm thấy ref {$ref} cho bản ghi {$childKey}.");
            }

            unset($child['ref']);
            $byRef[$ref][$childKey][] = $child;
        }

        return array_values($byRef);
    }

    private function exam(array $meta, array $rows): array
    {
        $parts = [];
        foreach ($rows as $row) {
            $part = array_intersect_key($row, array_flip(['section', 'score_group', 'mondai_no', 'type', 'instruction']));
            $key = ($part['section'] ?? '').':'.($part['mondai_no'] ?? '');
            if (isset($parts[$key]) && $parts[$key]['metadata'] !== $part) {
                throw new InvalidArgumentException("Các câu thuộc {$key} phải cùng nhóm điểm, dạng câu và hướng dẫn.");
            }

            $question = array_diff_key($row, $part);
            $question['options'] = [];
            for ($index = 0; $index < 4; $index++) {
                $column = 'option_'.($index + 1);
                if (isset($question[$column])) {
                    $question['options'][$index] = $question[$column];
                    unset($question[$column]);
                }
            }

            $parts[$key]['metadata'] = $part;
            $parts[$key]['questions'][] = $question;
        }

        return [...$meta, 'parts' => array_values(array_map(
            fn (array $part) => [...$part['metadata'], 'questions' => $part['questions']],
            $parts,
        ))];
    }

    private function withoutBom(string $text): string
    {
        return str_starts_with($text, "\xEF\xBB\xBF") ? substr($text, 3) : $text;
    }
}
