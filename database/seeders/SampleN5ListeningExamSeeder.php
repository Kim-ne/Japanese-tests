<?php

namespace Database\Seeders;

use App\Models\Exam;
use App\Services\ExamAudioStorage;
use App\Services\Import\ExamImporter;
use Illuminate\Database\Seeder;

class SampleN5ListeningExamSeeder extends Seeder
{
    public const TITLE = 'Thi thử N5 có nghe · Hẹn gặp ở ga';

    public function run(ExamAudioStorage $audio, ExamImporter $importer): void
    {
        $station = $audio->upload(base_path('examples/listening/station.m4a'));
        $library = $audio->upload(base_path('examples/listening/library.m4a'));

        if (Exam::query()->where('title', self::TITLE)->whereHas('template.level', fn ($levels) => $levels->where('code', 'N5'))->exists()) {
            return;
        }

        $importer->import([
            'level' => 'N5',
            'title' => self::TITLE,
            'description' => 'Đề mẫu tự soạn gồm 5 câu, có đủ ba phần làm bài và hai nhóm điểm N5.',
            'parts' => [
                [
                    'section' => 'vocabulary', 'score_group' => 'language_knowledge_reading',
                    'mondai_no' => 1, 'type' => 'vocabulary', 'instruction' => 'Chọn cách đọc đúng.',
                    'questions' => [
                        [
                            'content' => '「友だち」の読み方はどれですか。',
                            'options' => ['ともだち', 'とまだち', 'ともしち', 'どもだち'],
                            'correct_option' => 1,
                            'explanation' => '友だち đọc là ともだち, nghĩa là bạn bè.',
                        ],
                    ],
                ],
                [
                    'section' => 'grammar_reading', 'score_group' => 'language_knowledge_reading',
                    'mondai_no' => 1, 'type' => 'grammar', 'instruction' => 'Điền trợ từ phù hợp.',
                    'questions' => [
                        [
                            'content' => '朝七時（　）家を出ます。',
                            'options' => ['を', 'が', 'に', 'も'],
                            'correct_option' => 3,
                            'explanation' => 'Trợ từ に đánh dấu mốc giờ cụ thể.',
                        ],
                    ],
                ],
                [
                    'section' => 'grammar_reading', 'score_group' => 'language_knowledge_reading',
                    'mondai_no' => 2, 'type' => 'reading', 'instruction' => 'Đọc đoạn văn rồi trả lời.',
                    'questions' => [
                        [
                            'passage' => 'ゆきさんは日曜日にパンを作ります。月曜日に、作ったパンを学校へ持っていきます。',
                            'content' => 'ゆきさんはいつパンを学校へ持っていきますか。',
                            'options' => ['土曜日', '日曜日', '月曜日', '火曜日'],
                            'correct_option' => 3,
                            'explanation' => 'Yuki mang bánh mì đến trường vào thứ Hai.',
                        ],
                    ],
                ],
                [
                    'section' => 'listening', 'score_group' => 'listening',
                    'mondai_no' => 1, 'type' => 'listening', 'instruction' => 'Nghe đoạn audio, sau đó chọn câu trả lời.',
                    'questions' => [
                        [
                            'content' => 'さとうさんは何時に友だちに会いますか。',
                            'audio_path' => $station,
                            'options' => ['午前九時', '午後一時', '午後三時', '午後五時'],
                            'correct_option' => 3,
                            'explanation' => 'Satō gặp bạn lúc 3 giờ chiều.',
                        ],
                        [
                            'content' => '図書館は何曜日が休みですか。',
                            'passage_audio_path' => $library,
                            'options' => ['月曜日', '火曜日', '土曜日', '日曜日'],
                            'correct_option' => 4,
                            'explanation' => 'Thư viện nghỉ vào Chủ nhật.',
                        ],
                    ],
                ],
            ],
        ], publish: true);
    }
}
