<?php

namespace App\Services\Import;

use App\Models\Exam;
use App\Models\ExamPart;
use App\Models\Level;
use App\Services\ExamAudioStorage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ExamImporter
{
    private const TEXT = 'string|max:16000';

    public function __construct(private ExamAudioStorage $audio) {}

    public function import(array $data, bool $publish): int
    {
        $data = Validator::make($data, $this->rules())->validate();
        $this->validateStructure($data);

        return DB::transaction(function () use ($data, $publish): int {
            $level = Level::query()->where('code', $data['level'])->lockForUpdate()->first();
            $template = $level?->examTemplates()->where('name', 'JLPT '.$data['level'])->first();
            if ($template === null) {
                throw ValidationException::withMessages(['level' => 'Chạy db:seed để khởi tạo mẫu đề JLPT trước khi nhập.']);
            }

            if ($template->exams()->where('title', $data['title'])->exists()) {
                throw ValidationException::withMessages(['title' => 'Đề thi cùng tên đã tồn tại ở cấp độ này.']);
            }

            $exam = $template->exams()->create([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'is_published' => $publish,
                'source_note' => 'original',
            ]);
            $sections = $template->examSections()->get()->keyBy('name');
            $groups = $template->scoreGroups()->get()->keyBy('code');

            foreach ($data['parts'] as $index => $inputPart) {
                $section = $sections->get(config('jlpt.section_names.'.$inputPart['section']));
                $group = $groups->get($inputPart['score_group']);
                if ($section === null || $group === null) {
                    throw ValidationException::withMessages(["parts.{$index}" => 'Mẫu đề chưa có phần thi hoặc nhóm điểm này. Chạy lại db:seed.']);
                }

                $part = $section->examParts()->firstOrCreate([
                    'score_group_id' => $group->id,
                    'mondai_no' => $inputPart['mondai_no'],
                    'type' => $inputPart['type'],
                    'instruction' => $inputPart['instruction'],
                    'sort_order' => $inputPart['mondai_no'],
                ]);
                $this->importQuestions($exam, $part, $inputPart['questions']);
            }

            return $exam->id;
        }, attempts: 3);
    }

    private function importQuestions(Exam $exam, ExamPart $part, array $questions): void
    {
        foreach ($questions as $index => $input) {
            $passageText = $input['passage'] ?? null;
            $passageAudio = $input['passage_audio_path'] ?? null;
            $passage = filled($passageText) || filled($passageAudio)
                ? $exam->passages()->firstOrCreate([
                    'part_id' => $part->id, 'content' => $passageText, 'audio_path' => $passageAudio,
                ])
                : null;
            $question = $exam->questions()->create([
                'part_id' => $part->id,
                'passage_id' => $passage?->id,
                'content' => $input['content'],
                'audio_path' => $input['audio_path'] ?? null,
                'explanation' => $input['explanation'] ?? null,
                'points' => $input['points'] ?? 1,
                'sort_order' => $index + 1,
            ]);

            foreach ($input['options'] as $optionIndex => $option) {
                $label = $optionIndex + 1;
                $question->options()->create([
                    'label' => $label,
                    'content' => $option,
                    'is_correct' => $label === (int) $input['correct_option'],
                ]);
            }
        }
    }

    private function validateStructure(array $data): void
    {
        $structure = config('jlpt.levels.'.$data['level']);
        $parts = [];

        foreach ($data['parts'] as $index => $part) {
            $section = $part['section'];
            $sectionConfig = $structure['sections'][$section] ?? null;
            if ($sectionConfig === null) {
                throw ValidationException::withMessages(["parts.{$index}.section" => 'Khối giờ không thuộc cấp này.']);
            }

            $group = $part['score_group'];
            if (! isset($structure['score_groups'][$group]) || ! in_array($group, config("jlpt.section_score_groups.{$section}"), true)) {
                throw ValidationException::withMessages(["parts.{$index}.score_group" => 'Nhóm điểm không hợp lệ cho khối giờ này.']);
            }

            $key = $section.':'.(int) $part['mondai_no'];
            if (isset($parts[$key])) {
                throw ValidationException::withMessages(["parts.{$index}.mondai_no" => 'Số mondai bị trùng trong cùng khối giờ.']);
            }
            $parts[$key] = true;

            foreach ($part['questions'] as $questionIndex => $question) {
                $this->validateAudio($question, $sectionConfig['has_audio'], "parts.{$index}.questions.{$questionIndex}");

                if ((int) $question['correct_option'] > count($question['options'])) {
                    throw ValidationException::withMessages([
                        "parts.{$index}.questions.{$questionIndex}.correct_option" => 'Chỉ chọn một đáp án đúng và số đáp án phải tồn tại.',
                    ]);
                }
            }
        }
    }

    private function validateAudio(array $question, bool $listening, string $field): void
    {
        $audioFields = array_filter([
            'audio_path' => $question['audio_path'] ?? null,
            'passage_audio_path' => $question['passage_audio_path'] ?? null,
        ], fn ($path) => filled($path));

        if ($listening && $audioFields === []) {
            throw ValidationException::withMessages(["{$field}.audio_path" => 'Câu nghe cần audio riêng hoặc audio dùng chung.']);
        }

        foreach ($audioFields as $key => $path) {
            if (! $listening || ! $this->audio->exists($path)) {
                throw ValidationException::withMessages(["{$field}.{$key}" => 'Chỉ dùng mã audio đã tải lên cho câu thuộc phần nghe.']);
            }
        }
    }

    private function rules(): array
    {
        return [
            'level' => ['required', Rule::in(array_keys(config('jlpt.levels')))],
            'title' => 'required|string|max:255',
            'description' => 'nullable|'.self::TEXT,
            'parts' => 'required|list|min:1',
            'parts.*' => 'required|array:section,mondai_no,type,score_group,instruction,questions',
            'parts.*.section' => ['required', Rule::in(array_keys(config('jlpt.section_names')))],
            'parts.*.score_group' => ['required', Rule::in(array_keys(config('jlpt.score_group_names')))],
            'parts.*.mondai_no' => 'required|integer|between:1,65535',
            'parts.*.type' => 'required|alpha_dash:ascii|max:255',
            'parts.*.instruction' => 'required|'.self::TEXT,
            'parts.*.questions' => 'required|list|min:1|max:65535',
            'parts.*.questions.*' => 'required|array:content,explanation,passage,audio_path,passage_audio_path,points,options,correct_option',
            'parts.*.questions.*.content' => 'required|'.self::TEXT,
            'parts.*.questions.*.explanation' => 'nullable|'.self::TEXT,
            'parts.*.questions.*.passage' => 'nullable|'.self::TEXT,
            'parts.*.questions.*.audio_path' => 'nullable|string|max:68',
            'parts.*.questions.*.passage_audio_path' => 'nullable|string|max:68',
            'parts.*.questions.*.points' => 'nullable|integer|between:1,255',
            'parts.*.questions.*.options' => 'required|list|between:2,4',
            'parts.*.questions.*.options.*' => 'required|'.self::TEXT,
            'parts.*.questions.*.correct_option' => 'required|integer|between:1,4',
        ];
    }
}
