<?php

namespace Database\Seeders;

use App\Models\ExamPart;
use App\Models\ExamTemplate;
use Illuminate\Database\Seeder;

class SampleN5ExamSeeder extends Seeder
{
    public const TITLE = 'Thi thử N5 · Một buổi ở thư viện';

    public function run(): void
    {
        $template = ExamTemplate::query()->where('name', 'JLPT N5')
            ->whereHas('level', fn ($levels) => $levels->where('code', 'N5'))->firstOrFail();
        $exam = $template->exams()->firstOrCreate(
            ['title' => self::TITLE],
            [
                'description' => 'Đề mẫu tự soạn gồm 6 câu từ vựng, ngữ pháp và đọc hiểu. Đề chưa có phần nghe.',
                'is_published' => true,
                'source_note' => 'original',
            ],
        );

        $sections = $template->examSections()->with('examParts')->get()->keyBy('name');
        $parts = collect(config('jlpt.n5_sample_parts'))->flatMap(function (array $parts, string $code) use ($sections) {
            $section = $sections->get(config("jlpt.section_names.{$code}"));

            return collect($parts)->mapWithKeys(fn (array $part) => [
                $part['type'] => $section->examParts->first(fn (ExamPart $candidate) => $candidate->type === $part['type']
                    && $candidate->mondai_no === $part['mondai_no']
                    && $candidate->instruction === $part['instruction']),
            ]);
        });
        $passage = $exam->passages()->firstOrCreate(
            ['part_id' => $parts['reading']->id],
            ['content' => '土曜日に、エミさんは十時に図書館へ行きます。図書館で日本語の本を二冊借ります。そのあと、駅の近くで友だちと昼ごはんを食べます。午後二時に家へ帰ります。'],
        );

        foreach ($this->questions() as $type => $questions) {
            foreach ($questions as $index => [$content, $options, $correctLabel, $explanation]) {
                $question = $exam->questions()->firstOrCreate(
                    ['part_id' => $parts[$type]->id, 'sort_order' => $index + 1],
                    [
                        'content' => $content,
                        'explanation' => $explanation,
                        'passage_id' => $type === 'reading' ? $passage->id : null,
                        'points' => 1,
                    ],
                );

                foreach ($options as $index => $option) {
                    $question->options()->firstOrCreate(
                        ['label' => $index + 1],
                        ['content' => $option, 'is_correct' => $index + 1 === $correctLabel],
                    );
                }
            }
        }
    }

    private function questions(): array
    {
        return [
            'vocabulary' => [
                ['「駅」の読み方はどれですか。', ['いえ', 'えき', 'みせ', 'まち'], 2, '駅 đọc là えき, nghĩa là ga.'],
                ['紙に名前を書きます。何を使いますか。', ['かさ', 'いす', 'えんぴつ', 'かばん'], 3, 'Dùng えんぴつ (bút chì) để viết tên.'],
            ],
            'grammar' => [
                ['日曜日にバス（　）図書館へ行きます。', ['で', 'を', 'が', 'の'], 1, 'Trợ từ で chỉ phương tiện di chuyển.'],
                ['机の上（　）本が二冊あります。', ['と', 'へ', 'を', 'に'], 4, 'Trong mẫu あります, に đánh dấu nơi đồ vật tồn tại.'],
            ],
            'reading' => [
                ['エミさんは何時に図書館へ行きますか。', ['九時', '十時', '十一時', '二時'], 2, 'Đoạn văn nói Emi đến thư viện lúc 10 giờ.'],
                ['エミさんはどこで友だちと昼ごはんを食べますか。', ['図書館の中', 'エミさんの家', '駅の近く', '学校の前'], 3, 'Emi ăn trưa với bạn ở gần ga.'],
            ],
        ];
    }
}
