# Nhập bài học và đề thi JLPT

Sau khi Docker chạy, khởi tạo các cấp độ, template và dữ liệu mẫu bằng `docker compose exec app php artisan db:seed`. Mỗi tệp nhập một bài hoặc một đề. Dùng UTF-8.

## Nhập thử

Hai định dạng trong thư mục này chứa cùng dữ liệu. Chọn một tệp cho mỗi nội dung.

```sh
docker compose exec -T app php artisan jlpt:import lesson - --format=csv < examples/import/lesson-n4.csv
docker compose exec -T app php artisan jlpt:import exam - --format=json --publish < examples/import/exam-n3.json
```

Bạn có thể thay đường dẫn phía sau dấu `<` bằng tệp riêng. Nếu tệp đã nằm trong container, truyền đường dẫn đó thay cho `-`. Lệnh sẽ nhận định dạng từ đuôi tệp.

Bài học xuất hiện trong mục **Ôn tập**. Đề mới ở trạng thái nháp mặc định. Dùng `--publish` khi muốn đề xuất hiện trong mục **Thi thử** ngay lúc nhập. Chỉ nhập nội dung tự soạn hoặc do bạn tự nhập theo quy tắc dự án.

Lệnh trả về mã bản ghi để mở `/lessons/{id}` hoặc `/exams/{id}`. Lỗi dữ liệu hủy cả lần nhập. Số bài trùng trong một sách hoặc tên đề trùng trong cùng cấp báo lỗi để tránh ghi đè nội dung đã dùng.

## Bài học

- JSON dùng các danh sách `grammar`, `vocabulary`, `kanji`. Mỗi điểm ngữ pháp có thể có `examples`. Mỗi hán tự có thể có `on_readings`, `kun_readings` và `words`.
- CSV có một dòng `lesson` với cấp, mã sách, số và tên bài. Dùng các loại dòng `grammar`, `example`, `vocab`, `kanji`, `kanji_word`. Dùng cùng `ref` để gắn dòng ví dụ vào điểm ngữ pháp hoặc dòng từ ví dụ vào hán tự. Nếu một chữ có nhiều âm, phân cách các âm cùng loại bằng `|`.
- Sách mới cần mã và tên. Loại sách nhận `grammar`, `vocab`, `kanji` hoặc `mixed`. Nếu dùng mã sách đã có, bài phải cùng cấp với sách.

## Đề thi

- JSON dùng `parts`, mỗi mondai chứa danh sách `questions`. CSV dùng một dòng `exam`, rồi một dòng `question` cho mỗi câu. Các câu chung mondai dùng cùng `section`, `score_group`, `mondai_no`, `type` và `instruction`.
- Mỗi câu có 2 đến 4 lựa chọn. `correct_option` là số thứ tự của **một** đáp án đúng, tính từ 1. Có thể khai báo `explanation`, `points` (mặc định 1) và `passage` (đoạn văn dùng chung nếu lặp lại nguyên văn trong cùng mondai).
- N4–N5 dùng `vocabulary` và `grammar_reading`, cả hai thuộc nhóm `language_knowledge_reading`. N3 dùng `vocabulary` cho `language_knowledge`, và `grammar_reading` cho `language_knowledge` hoặc `reading`. N1–N2 dùng khối giờ `language_knowledge_reading`, với nhóm điểm `language_knowledge` hoặc `reading`.
- Thời lượng và ngưỡng điểm lấy từ `config/jlpt.php`, theo số liệu tạm đã dùng trong dự án. Mỗi tệp khai báo mondai và số câu của đề đó. Phần nghe dùng khối giờ và nhóm điểm `listening`.

## Gắn âm thanh cho phần nghe

```sh
docker compose exec -T app php artisan jlpt:audio - --format=m4a < examples/listening/station.m4a
```

Lệnh in một mã tệp. Gán mã đó vào `audio_path` để phát cho một câu hoặc `passage_audio_path` để dùng chung cho nhiều câu trong cùng mondai. Hai trường này có cùng tên trong JSON và CSV. Mỗi câu nghe cần ít nhất một trong hai trường. Chọn MP3, M4A hoặc WAV có kích thước tối đa 16 MB. Đoạn audio chỉ được phát trong phần thi nghe đang mở của người làm bài.
