<?php

namespace App\Services\Import;

use App\Enums\BookSkill;
use App\Enums\KanjiReadingType;
use App\Models\Book;
use App\Models\Lesson;
use App\Models\Level;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LessonImporter
{
    private const TEXT = 'string|max:16000';

    public function import(array $data): int
    {
        $data = Validator::make($data, $this->rules())->validate();

        if (empty($data['grammar']) && empty($data['vocabulary']) && empty($data['kanji'])) {
            throw ValidationException::withMessages(['lesson' => 'Cần ít nhất một mục ngữ pháp, từ vựng hoặc hán tự.']);
        }

        return DB::transaction(function () use ($data): int {
            $level = Level::query()->where('code', $data['level'])->lockForUpdate()->first();
            if ($level === null) {
                throw ValidationException::withMessages(['level' => 'Chạy db:seed để khởi tạo cấp độ JLPT trước khi nhập.']);
            }

            $book = $this->findOrCreateBook($level, $data['book']);
            if ($book->lessons()->where('number', $data['number'])->exists()) {
                throw ValidationException::withMessages(['number' => 'Số bài này đã tồn tại trong sách.']);
            }

            $lesson = $book->lessons()->create([
                'number' => $data['number'], 'title' => $data['title'], 'sort_order' => $data['number'],
            ]);

            $this->insertGrammar($lesson, $data['grammar'] ?? [], 0);

            foreach ($data['vocabulary'] ?? [] as $index => $word) {
                $lesson->vocabularies()->create([...$word, 'sort_order' => $index + 1]);
            }

            $this->insertKanji($lesson, $data['kanji'] ?? [], 0);

            return $lesson->id;
        }, attempts: 3);
    }

    public function appendMissingKanji(Lesson $lesson, array $entries): void
    {
        $rules = Arr::where($this->rules(), fn ($rule, $key) => $key === 'kanji' || str_starts_with($key, 'kanji.'));
        $validated = Validator::make(['kanji' => $entries], $rules)->validate();
        $current = $lesson->kanjis()->get(['character', 'sort_order']);
        $characters = $current->pluck('character')->all();
        $missing = array_filter(
            $validated['kanji'],
            fn (array $entry) => ! in_array($entry['character'], $characters, true),
        );

        $this->insertKanji($lesson, $missing, (int) $current->max('sort_order'));
    }

    private function insertKanji(Lesson $lesson, array $entries, int $sortOrder): void
    {
        foreach ($entries as $entry) {
            $kanji = $lesson->kanjis()->create([
                ...Arr::except($entry, ['on_readings', 'kun_readings', 'words']),
                'sort_order' => ++$sortOrder,
            ]);

            foreach (KanjiReadingType::cases() as $type) {
                foreach ($entry[$type->value.'_readings'] ?? [] as $readingIndex => $reading) {
                    $kanji->readings()->create(['type' => $type, 'reading' => $reading, 'sort_order' => $readingIndex + 1]);
                }
            }

            $kanji->words()->createMany($entry['words'] ?? []);
        }
    }

    public function appendMissingGrammar(Lesson $lesson, array $points): void
    {
        $rules = Arr::where($this->rules(), fn ($rule, $key) => $key === 'grammar' || str_starts_with($key, 'grammar.'));
        $validated = Validator::make(['grammar' => $points], $rules)->validate();
        $current = $lesson->grammarPoints()->get(['pattern', 'sort_order']);
        $patterns = $current->pluck('pattern')->all();
        $missing = array_values(array_filter(
            $validated['grammar'],
            fn (array $point) => ! in_array($point['pattern'], $patterns, true),
        ));

        $this->insertGrammar($lesson, $missing, (int) $current->max('sort_order'));
    }

    private function insertGrammar(Lesson $lesson, array $points, int $sortOrder): void
    {
        foreach ($points as $point) {
            $grammar = $lesson->grammarPoints()->create([
                ...Arr::except($point, 'examples'),
                'sort_order' => ++$sortOrder,
            ]);

            foreach ($point['examples'] ?? [] as $index => $example) {
                $grammar->grammarExamples()->create([...$example, 'sort_order' => $index + 1]);
            }
        }
    }

    private function findOrCreateBook(Level $level, array $data): Book
    {
        $book = Book::query()->where('code', $data['code'])->lockForUpdate()->first();
        if ($book !== null) {
            if ($book->level_id !== $level->id) {
                throw ValidationException::withMessages(['book.code' => 'Mã sách đã dùng ở cấp độ khác.']);
            }

            return $book;
        }

        if (blank($data['title'] ?? null)) {
            throw ValidationException::withMessages(['book.title' => 'Sách mới cần có tên.']);
        }

        return $level->books()->create([
            'code' => $data['code'],
            'title' => $data['title'],
            'skill' => $data['skill'] ?? BookSkill::Mixed,
            'sort_order' => (int) $level->books()->max('sort_order') + 1,
        ]);
    }

    private function rules(): array
    {
        return [
            'level' => ['required', Rule::in(array_keys(config('jlpt.levels')))],
            'book' => 'required|array:code,title,skill',
            'book.code' => 'required|string|max:255|regex:/^[a-z0-9_\-]+$/',
            'book.title' => 'nullable|string|max:255',
            'book.skill' => ['nullable', Rule::enum(BookSkill::class)],
            'number' => 'required|integer|between:1,65535',
            'title' => 'required|string|max:255',
            'grammar' => 'sometimes|list|max:65535',
            'grammar.*' => 'required|array:pattern,meaning_vi,connection,note,examples',
            'grammar.*.pattern' => 'required|string|max:255',
            'grammar.*.meaning_vi' => 'required|'.self::TEXT,
            'grammar.*.connection' => 'nullable|'.self::TEXT,
            'grammar.*.note' => 'nullable|'.self::TEXT,
            'grammar.*.examples' => 'sometimes|list|max:65535',
            'grammar.*.examples.*' => 'required|array:jp_text,reading,meaning_vi',
            'grammar.*.examples.*.jp_text' => 'required|'.self::TEXT,
            'grammar.*.examples.*.reading' => 'nullable|'.self::TEXT,
            'grammar.*.examples.*.meaning_vi' => 'required|'.self::TEXT,
            'vocabulary' => 'sometimes|list|max:65535',
            'vocabulary.*' => 'required|array:word,reading,meaning_vi,part_of_speech',
            'vocabulary.*.word' => 'required|string|max:255',
            'vocabulary.*.reading' => 'required|string|max:255',
            'vocabulary.*.meaning_vi' => 'required|'.self::TEXT,
            'vocabulary.*.part_of_speech' => 'nullable|string|max:255',
            'kanji' => 'sometimes|list|max:65535',
            'kanji.*' => 'required|array:character,han_viet,meaning_vi,stroke_count,on_readings,kun_readings,words',
            'kanji.*.character' => 'required|string|max:8|distinct',
            'kanji.*.han_viet' => 'nullable|string|max:255',
            'kanji.*.meaning_vi' => 'required|'.self::TEXT,
            'kanji.*.stroke_count' => 'nullable|integer|between:1,255',
            'kanji.*.on_readings' => 'sometimes|list|max:65535',
            'kanji.*.on_readings.*' => 'required|string|max:255',
            'kanji.*.kun_readings' => 'sometimes|list|max:65535',
            'kanji.*.kun_readings.*' => 'required|string|max:255',
            'kanji.*.words' => 'sometimes|list',
            'kanji.*.words.*' => 'required|array:word,reading,meaning_vi',
            'kanji.*.words.*.word' => 'required|string|max:255',
            'kanji.*.words.*.reading' => 'required|string|max:255',
            'kanji.*.words.*.meaning_vi' => 'required|'.self::TEXT,
        ];
    }
}
