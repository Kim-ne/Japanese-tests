<?php

namespace Database\Seeders;

use App\Enums\KanjiReadingType;
use App\Models\Book;
use Illuminate\Database\Seeder;

class SampleN5ContentSeeder extends Seeder
{
    public function run(): void
    {
        $book = Book::query()->where('code', BookSeeder::N5_SAMPLE_CODE)->firstOrFail();

        foreach ($this->lessons() as $number => $content) {
            $lesson = $book->lessons()->firstOrCreate(
                ['number' => $number],
                ['title' => $content['title'], 'sort_order' => $number],
            );

            $grammar = $lesson->grammarPoints()->firstOrCreate(
                ['pattern' => $content['pattern']],
                ['meaning_vi' => $content['meaning'], 'connection' => $content['connection'], 'sort_order' => 1],
            );

            foreach ($content['examples'] as $index => [$japanese, $reading, $meaning]) {
                $grammar->grammarExamples()->firstOrCreate(
                    ['jp_text' => $japanese],
                    ['reading' => $reading, 'meaning_vi' => $meaning, 'sort_order' => $index + 1],
                );
            }

            foreach ($content['words'] as $index => [$word, $reading, $meaning]) {
                $lesson->vocabularies()->firstOrCreate(
                    ['word' => $word],
                    ['reading' => $reading, 'meaning_vi' => $meaning, 'part_of_speech' => 'Danh từ', 'sort_order' => $index + 1],
                );
            }

            $kanji = $lesson->kanjis()->firstOrCreate(
                ['character' => $content['kanji']['character']],
                [
                    'han_viet' => $content['kanji']['han_viet'],
                    'meaning_vi' => $content['kanji']['meaning'],
                    'stroke_count' => $content['kanji']['stroke_count'],
                    'sort_order' => 1,
                ],
            );

            foreach ([KanjiReadingType::On, KanjiReadingType::Kun] as $type) {
                foreach ($content['kanji'][$type->value] as $index => $reading) {
                    $kanji->readings()->firstOrCreate(
                        ['type' => $type, 'reading' => $reading],
                        ['sort_order' => $index + 1],
                    );
                }
            }

            foreach ($content['kanji']['words'] as [$word, $reading, $meaning]) {
                $kanji->words()->firstOrCreate(
                    ['word' => $word],
                    ['reading' => $reading, 'meaning_vi' => $meaning],
                );
            }
        }
    }

    private function lessons(): array
    {
        return [
            1 => [
                'title' => 'Giới thiệu bản thân',
                'pattern' => 'N₁ は N₂ です',
                'meaning' => 'N₁ là N₂. Dùng để giới thiệu tên, nghề nghiệp hoặc vai trò.',
                'connection' => 'Danh từ chỉ chủ đề + は + danh từ chỉ danh tính hoặc vai trò + です.',
                'examples' => [
                    ['わたしは図書館の職員です。', 'わたしは としょかんの しょくいんです。', 'Tôi là nhân viên thư viện.'],
                    ['森さんは写真家です。', 'もりさんは しゃしんかです。', 'Anh Mori là nhiếp ảnh gia.'],
                ],
                'words' => [
                    ['職員', 'しょくいん', 'nhân viên'],
                    ['写真家', 'しゃしんか', 'nhiếp ảnh gia'],
                    ['友達', 'ともだち', 'bạn bè'],
                ],
                'kanji' => [
                    'character' => '人', 'han_viet' => 'Nhân', 'meaning' => 'người', 'stroke_count' => 2,
                    'on' => ['ジン', 'ニン'], 'kun' => ['ひと'],
                    'words' => [['三人', 'さんにん', 'ba người'], ['日本人', 'にほんじん', 'người Nhật']],
                ],
            ],
            2 => [
                'title' => 'Đồ vật quanh mình',
                'pattern' => 'この／その／あの + N',
                'meaning' => 'Chỉ một đồ vật đi kèm danh từ. この gần người nói, その gần người nghe, あの xa cả hai.',
                'connection' => 'この, その hoặc あの đứng ngay trước danh từ.',
                'examples' => [
                    ['この本は八百円です。', 'このほんは はっぴゃくえんです。', 'Cuốn sách này giá 800 yên.'],
                    ['その時計は父のです。', 'そのとけいは ちちのです。', 'Chiếc đồng hồ đó là của bố tôi.'],
                ],
                'words' => [
                    ['本', 'ほん', 'sách'],
                    ['時計', 'とけい', 'đồng hồ'],
                    ['鉛筆', 'えんぴつ', 'bút chì'],
                ],
                'kanji' => [
                    'character' => '本', 'han_viet' => 'Bản', 'meaning' => 'sách, gốc', 'stroke_count' => 5,
                    'on' => ['ホン'], 'kun' => ['もと'],
                    'words' => [['本屋', 'ほんや', 'hiệu sách'], ['絵本', 'えほん', 'sách tranh']],
                ],
            ],
            3 => [
                'title' => 'Hỏi và nói về địa điểm',
                'pattern' => 'N₁ は N₂ の近くです',
                'meaning' => 'N₁ ở gần N₂. Dùng một địa điểm quen thuộc để chỉ vị trí.',
                'connection' => 'Địa điểm cần nói đến + は + địa điểm làm mốc + の近くです.',
                'examples' => [
                    ['公園は川の近くです。', 'こうえんは かわの ちかくです。', 'Công viên ở gần sông.'],
                    ['わたしの家は山の近くです。', 'わたしのいえは やまの ちかくです。', 'Nhà của tôi ở gần núi.'],
                ],
                'words' => [
                    ['公園', 'こうえん', 'công viên'],
                    ['駅', 'えき', 'ga'],
                    ['近く', 'ちかく', 'khu vực gần đó'],
                ],
                'kanji' => [
                    'character' => '山', 'han_viet' => 'Sơn', 'meaning' => 'núi', 'stroke_count' => 3,
                    'on' => ['サン'], 'kun' => ['やま'],
                    'words' => [['火山', 'かざん', 'núi lửa'], ['山道', 'やまみち', 'đường núi']],
                ],
            ],
        ];
    }
}
