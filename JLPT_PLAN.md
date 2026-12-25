# JLPT Study & Mock Test: Kế hoạch triển khai (dành cho Agent)

> File này là nguồn sự thật duy nhất của dự án. Agent đọc toàn bộ trước khi viết code.
> Chủ dự án: Kim (fresher Laravel). Ngôn ngữ giao tiếp: **tiếng Việt**. Tên class, biến, bảng, cột: **tiếng Anh**.

---

## 0. Quy tắc làm việc cho Agent (đọc kỹ)

1. Làm **tuần tự theo Phase** ở mục 10. Xong một Phase thì **dừng lại**, báo cáo: đã làm gì, chạy lệnh nào, kết quả test, và chờ Kim xác nhận trước khi sang Phase tiếp theo.
2. **Không đoán mò.** Thiếu thông tin hoặc yêu cầu hiểu được nhiều cách thì hỏi Kim trước, không tự quyết.
3. Không cài thêm package ngoài danh sách ở mục 4. Cần package mới thì đề xuất lý do và chờ Kim đồng ý.
4. Mỗi Phase: viết code → viết test → chạy test → chạy `vendor/bin/pint` (hoặc formatter của dự án) → báo cáo. Không báo "xong" khi test còn đỏ.
5. Commit nhỏ, thông điệp rõ ràng (ví dụ `feat(study): add lesson progress toggle`). Không commit file `.env`, secrets hay file âm thanh nặng.
6. Giải thích code cho Kim theo kiểu **từng bước, từng đoạn làm gì và vì sao chọn cách đó** (Kim đang học). Giữ ngắn gọn, đúng trọng tâm.
7. **Không bao giờ** gửi `is_correct` hoặc đáp án đúng xuống trình duyệt khi người dùng đang làm bài.
8. **Không sao chép nguyên văn** nội dung sách hay đề thi thật (xem mục 3).
9. Mọi con số về cấu trúc/điểm JLPT trong file này là **tham khảo, chưa được kiểm chứng**. Đặt chúng trong `config/jlpt.php` và seeder, đừng rải rác trong code. Kim sẽ kiểm chứng với nguồn chính thức (jlpt.jp) trước khi dùng.

---

## 1. Mục tiêu & phạm vi

Web ôn tập và thi thử JLPT, từ N5 đến N1.

### 1.1. Phần ôn tập
- Chia theo cấp độ N5 → N1; mỗi cấp gồm **ngữ pháp, từ vựng, hán tự**.
- Chia theo **bài (lesson)** theo đường dẫn
  - N5: https://drive.google.com/drive/folders/14cvGKUh4Gu7ojd2JE6FzWL5hCTSFwhaz?usp=sharing
  - N4: https://drive.google.com/drive/folders/1NYvAK33-8mNmLh7k0ErBPGko0s9eEU3G?usp=sharing
  - N3: https://drive.google.com/drive/folders/1lwUZCcGfAl2HwhrQVz-R4s-dXMEKpuZD?usp=sharing
  - N2: https://drive.google.com/drive/folders/1lCVccq1e-dCWKR8CzZX7EbmRkuLPah7F?usp=sharing
  - N1: https://drive.google.com/drive/folders/1451604QICFd_zpWxYXLz5jJj6z2Xh4RI?usp=sharing
- Mỗi điểm ngữ pháp có **một vài ví dụ** (câu tiếng Nhật, cách đọc, nghĩa tiếng Việt).
- Hán tự (theo Shinkanzen Master): hiển thị rõ **âm On (音読み)** và **âm Kun (訓読み)**, kèm nghĩa, Hán Việt, từ ví dụ.
- Có nút **đánh dấu "Đã học"** khi hoàn thành một bài.

### 1.2. Phần thi thử
- Đề trắc nghiệm hoàn chỉnh, dựa theo **cấu trúc đề JLPT** (các phần, dạng mondai, thời lượng).
- **Đồng hồ đếm ngược**; hết giờ thì **bắt buộc nộp** (cả khi người dùng đã đóng trình duyệt).
- **Chấm điểm** theo cấu trúc thi thật (điểm theo từng nhóm, điểm liệt, điểm đỗ).
- **Lưu lịch sử** các lần làm bài, **xem lại và sửa** các câu đã chọn sai.
- Tham khảo thêm từ phần tài liệu mình đã cung cấp

### 1.3. Ngoài phạm vi (MVP)
- Thanh toán, mạng xã hội, ứng dụng mobile native, nhận diện giọng nói.
- Phần nghe (聴解) chỉ làm ở Phase 7 (tùy chọn), nhưng **schema phải hỗ trợ sẵn** `audio_path`.

---

## 2. Quyết định đã chốt (MẶC ĐỊNH, Kim sửa nếu khác)

> Các mục này là mặc định do Claude đề xuất vì Kim chưa trả lời. Agent hỏi lại Kim nếu thấy mâu thuẫn.

| # | Quyết định | Mặc định |
|---|---|---|
| D1 | Frontend | **Phương án A**: Blade + Bootstrap 5 + Alpine.js +Shadcn  |
| D2 | Người dùng | Chỉ Kim dùng (cá nhân), nhưng vẫn có đăng nhập để lưu tiến độ/lịch sử |
| D3 | Phần nghe | Hoãn đến Phase 7; schema sẵn sàng |
| D4 | Ngôn ngữ giải thích | Tiếng Việt |
| D5 | Dữ liệu mẫu | Agent soạn **dữ liệu mẫu gốc cho N5** (tự viết ví dụ), Kim bổ sung sau |
| D6 | Vai trò | Một vai trò `user`; trang admin nhập liệu để Phase 6 |
| D7 | Làm trước | **N5 hoàn chỉnh** rồi mới nhân rộng N4 → N1 |

---

## 3. Ràng buộc nội dung & bản quyền

Kim không phải luật sư và Claude cũng vậy; đây là hướng an toàn:

- Sách Minna no Nihongo, Shinkanzen Master, Soumatome và đề JLPT các năm trước đều có bản quyền.
- Bám theo cấu trúc sách để đưa ra bài ôn tập. Không cần giống 100% có thể dựa vào sách để viết bài ôn tương tự.
- **Được dùng**: cấu trúc (số bài, tên bài/chủ đề, dạng câu hỏi, số câu mỗi mondai, thời lượng).
- **Không dùng nguyên văn**: câu ví dụ, bài đọc, câu hỏi, giải thích trong sách/đề thật.
- Mọi ví dụ, câu hỏi, bài đọc trong seeder phải do Agent **tự soạn mới** hoặc do Kim tự nhập.
- Cột `source_note` trên bảng `exams` ghi `original` cho đề tự soạn.
- Nếu sau này mở cho người khác dùng công khai, cần Kim xem lại vấn đề bản quyền trước.

---

## 4. Stack & package

| Phần | Lựa chọn |
|---|---|
| Ngôn ngữ / Framework | PHP 8.3, **Laravel 12** |
| DB | MySQL |
| Auth | Laravel Breeze (Blade) |
| Frontend | Blade, Bootstrap 5, **Alpine.js** (đồng hồ, tương tác làm bài),Shadcn       |
| Tiếng Nhật | Thẻ `<ruby>` cho furigana; font Noto Sans JP |
| Test | Pest (hoặc PHPUnit nếu Kim muốn) |
| Format | Laravel Pint |
| Hạ tầng | Docker Compose (php-fpm/nginx, mysql, phpmyadmin), GitHub Actions |
| Admin nhập liệu (Phase 6) | Filament **hoặc** import CSV/JSON qua Artisan command. Kiểm tra phiên bản Filament tương thích Laravel 12 trước khi cài; hỏi Kim chọn |

Package ngoài danh sách (ví dụ Livewire, Inertia, Excel) cần Kim đồng ý trước.

---

## 5. Kiến trúc & quy ước

Bám theo mô hình Kim đang dùng ở dự án khác: **Controller mỏng → Service → Repository**, thêm **Event/Listener (Observer)**.

```
app
├── Events            AttemptSubmitted, SectionExpired ...
├── Listeners         ScoreAttempt ...
├── Http
│   ├── Controllers   Study/*, Exam/*, Attempt/*
│   ├── Requests      FormRequest cho mọi input (validate ở đây)
│   └── Resources     QuestionResource (ẨN is_correct), AttemptResource ...
├── Models
├── Repositories
│   ├── Contracts     *RepositoryInterface
│   └── *Repository
├── Services
│   ├── Contracts     *ServiceInterface
│   └── *Service
├── Console/Commands  CloseExpiredAttempts
└── Support           (helper nhỏ nếu cần)
config/jlpt.php       thời lượng, thang điểm, điểm đỗ, điểm liệt (xem Phụ lục A)
```

Quy ước:
- Controller **không** chứa logic nghiệp vụ; chỉ nhận request → gọi Service → trả view/JSON.
- Service dùng Interface, bind trong `AppServiceProvider`.
- Repository chỉ chứa truy vấn DB.
- **Lưu ý Laravel 12**: listener có thể được **tự động phát hiện (auto-discovery)**. Nếu đăng ký thêm thủ công trong `EventServiceProvider`, listener có thể chạy **hai lần**. Agent phải kiểm tra và chọn **một** cách đăng ký, rồi viết test xác nhận listener chạy đúng một lần.
- Dùng Eloquent relationship, eager loading (`with`) để tránh N+1.
- Mọi thao tác ghi nhiều bảng dùng `DB::transaction`.

---

## 6. Cơ sở dữ liệu (migration)

Quy ước: khóa chính `id` (bigIncrements), khóa ngoại `constrained()`, xóa cha thì `cascadeOnDelete()` với dữ liệu nội dung; timestamps mặc định. Tên bảng số nhiều, snake_case.

### 6.1. Nội dung học

| Bảng | Cột | Ghi chú |
|---|---|---|
| `levels` | `code` string(2) unique (N5..N1), `name`, `sort_order` | |
| `books` | `level_id` FK, `code` string unique, `title`, `skill` enum(`grammar`,`vocab`,`kanji`,`mixed`), `sort_order` | Ví dụ code: `minna_n5`, `shinkanzen_n3_grammar` |
| `lessons` | `book_id` FK, `number` smallint, `title`, `sort_order` | `unique(book_id, number)` |
| `grammar_points` | `lesson_id` FK, `pattern`, `meaning_vi` text, `connection` text null, `note` text null, `sort_order` | `connection` = cách chia/kết hợp |
| `grammar_examples` | `grammar_point_id` FK, `jp_text`, `reading` null, `meaning_vi`, `sort_order` | Mỗi điểm ngữ pháp nên có vài ví dụ |
| `vocabularies` | `lesson_id` FK, `word`, `reading`, `meaning_vi`, `part_of_speech` null, `sort_order` | |
| `kanjis` | `lesson_id` FK, `character` string(8), `han_viet` null, `meaning_vi`, `stroke_count` null, `sort_order` | `unique(lesson_id, character)` |
| `kanji_readings` | `kanji_id` FK, `type` enum(`on`,`kun`), `reading`, `sort_order` | Một chữ có nhiều âm On/Kun, nên tách bảng |
| `kanji_words` | `kanji_id` FK, `word`, `reading`, `meaning_vi` | Từ ví dụ chứa chữ Hán |
| `lesson_progress` | `user_id` FK, `lesson_id` FK, `completed_at` | `unique(user_id, lesson_id)`; có dòng = đã học |

### 6.2. Thi thử

Cấu trúc đề tách làm **template** (cấu trúc theo cấp) và **exam** (một đề cụ thể).
Thời gian JLPT chia theo **khối giờ** (section) khác với **nhóm tính điểm** (score group), nên có hai bảng riêng.

| Bảng | Cột | Ghi chú |
|---|---|---|
| `exam_templates` | `level_id` FK, `name`, `total_score` smallint default 180, `pass_total_score` smallint | Giá trị lấy từ `config/jlpt.php` |
| `template_score_groups` | `template_id` FK, `code` string (`language_knowledge`,`reading`,`listening`), `name`, `max_score`, `min_score` | `min_score` = điểm liệt của nhóm |
| `exam_sections` | `template_id` FK, `name`, `duration_min` smallint, `has_audio` bool, `sort_order` | Mỗi section = một khối giờ riêng |
| `exam_parts` | `section_id` FK, `score_group_id` FK, `mondai_no` smallint, `type` string, `instruction` text, `sort_order` | Một part thuộc đúng một nhóm điểm |
| `exams` | `template_id` FK, `title`, `description` null, `is_published` bool, `source_note` null | |
| `passages` | `exam_id` FK, `part_id` FK, `content` text null, `image_path` null, `audio_path` null | Bài đọc / bài nghe dùng chung nhiều câu |
| `questions` | `exam_id` FK, `part_id` FK, `passage_id` FK null, `content` text, `image_path` null, `audio_path` null, `explanation` text null, `points` tinyint default 1, `sort_order` | |
| `question_options` | `question_id` FK, `label` tinyint (1–4), `content` text, `is_correct` bool | Chỉ có **một** đáp án đúng mỗi câu (validate khi nhập) |
| `exam_attempts` | `user_id` FK, `exam_id` FK, `status` enum(`in_progress`,`submitted`,`auto_submitted`), `started_at`, `submitted_at` null, `total_score` smallint null, `passed` bool null, `has_full_structure` bool | `passed` = null nếu đề thiếu nhóm điểm (ví dụ chưa có phần nghe) |
| `attempt_sections` | `attempt_id` FK, `section_id` FK, `started_at`, `expires_at`, `submitted_at` null, `closed_by` enum(`user`,`timeout`) null | `unique(attempt_id, section_id)`; mỗi khối giờ có đồng hồ riêng |
| `attempt_answers` | `attempt_id` FK, `question_id` FK, `option_id` FK null, `is_correct` bool null, `answered_at` | `unique(attempt_id, question_id)` |
| `attempt_group_scores` | `attempt_id` FK, `score_group_id` FK, `earned_points`, `total_points`, `scaled_score`, `passed_group` bool | Kết quả theo từng nhóm điểm |

Index gợi ý: `exam_attempts(user_id, status)`, `attempt_sections(expires_at)`, `attempt_answers(attempt_id, is_correct)`, `questions(exam_id, part_id, sort_order)`.

---

## 7. Models & quan hệ (tóm tắt)

- `Level` hasMany `Book`, `ExamTemplate`
- `Book` belongsTo `Level`, hasMany `Lesson`
- `Lesson` belongsTo `Book`; hasMany `GrammarPoint`, `Vocabulary`, `Kanji`; hasMany `LessonProgress`
- `GrammarPoint` hasMany `GrammarExample`
- `Kanji` hasMany `KanjiReading`, `KanjiWord`; accessor tiện lợi `onReadings`, `kunReadings`
- `ExamTemplate` hasMany `TemplateScoreGroup`, `ExamSection`, `Exam`
- `ExamSection` hasMany `ExamPart`; `ExamPart` belongsTo `TemplateScoreGroup`
- `Exam` hasMany `Question`, `Passage`, `ExamAttempt`
- `Question` hasMany `QuestionOption`; belongsTo `ExamPart`, `Passage`
- `ExamAttempt` belongsTo `User`, `Exam`; hasMany `AttemptSection`, `AttemptAnswer`, `AttemptGroupScore`
- `User` hasMany `LessonProgress`, `ExamAttempt`

Dùng `$casts` cho enum/bool/datetime. Mỗi model khai báo `$fillable`.

---

## 8. Nghiệp vụ chính

### 8.1. Đánh dấu "Đã học"
- `POST /lessons/{lesson}/complete` bật/tắt (toggle): có dòng `lesson_progress` = đã học.
- Trang danh sách bài hiển thị trạng thái đã học; trang cấp độ/sách hiển thị **% hoàn thành** = số bài đã học / tổng số bài.

### 8.2. Luồng làm bài

1. **Bắt đầu**: `POST /exams/{exam}/start` → tạo `exam_attempts` (`in_progress`) và `attempt_sections` cho section đầu tiên với `expires_at = now() + duration_min`.
2. **Làm bài**: trang section hiển thị câu hỏi (qua `QuestionResource`, **không có** `is_correct`). Mỗi lần chọn đáp án → AJAX `POST /attempts/{attempt}/answers` để **autosave**.
3. **Chuyển section**: người dùng nộp section (hoặc hết giờ) → đóng `attempt_sections` hiện tại, mở section kế tiếp (có `expires_at` riêng). **Không cho quay lại** section đã đóng (giống thi thật).
4. **Kết thúc**: nộp section cuối → `status = submitted`, phát event `AttemptSubmitted`.
5. **Chấm điểm**: listener `ScoreAttempt` (xem 8.4) ghi `is_correct`, `attempt_group_scores`, `total_score`, `passed`.

### 8.3. Đồng hồ & bắt buộc nộp bài

- **Server là nguồn sự thật**: `expires_at` do server tính.
- Khi trả trang làm bài, gửi kèm `expires_at` và `server_now` để JS tính độ lệch đồng hồ, rồi đếm ngược trong Alpine.js. Về 0 thì tự submit form.
- `POST answers` và `POST submit` kiểm tra: attempt thuộc user, section còn mở, `now() <= expires_at + grace`. Grace cấu hình trong `config/jlpt.php` (mặc định vài giây, cho độ trễ mạng); quá grace thì từ chối đáp án mới.
- Artisan command `attempts:close-expired` chạy **mỗi phút** bằng Scheduler (`routes/console.php`): tìm `attempt_sections` quá hạn mà chưa nộp → đóng với `closed_by = timeout`, đặt attempt `auto_submitted`, phát `AttemptSubmitted`. Câu chưa trả lời tính là sai.
- Command phải **idempotent** (chạy lại không chấm hai lần) và dùng `lockForUpdate` trong transaction.
- Docker dev: thêm service chạy `php artisan schedule:work`.

### 8.4. Chấm điểm

Cho mỗi `score_group` của template:
- `earned_points` = tổng `points` của các câu **đúng** thuộc nhóm
- `total_points` = tổng `points` của mọi câu thuộc nhóm
- `scaled_score = round(earned_points / total_points * max_score)`
- `passed_group = scaled_score >= min_score`

Tổng điểm = tổng `scaled_score`; `passed = total >= pass_total_score` **và** mọi `passed_group` đều đúng.

Lưu ý quan trọng:
- Kỳ thi thật dùng quy đổi điểm theo độ khó, nên cách trên chỉ là **mô phỏng gần đúng**. Giao diện phải ghi rõ dòng này ở trang kết quả.
- Nếu đề **thiếu nhóm điểm** (ví dụ chưa có phần nghe): `has_full_structure = false`, `passed = null`; chỉ hiển thị điểm từng nhóm đã có, không kết luận đỗ/trượt.
- Logic chấm tách thành class riêng (`ScoreCalculator`), **thuần**, dễ test.

### 8.5. Lịch sử & sửa câu sai

- `GET /attempts`: danh sách lần làm (ngày, đề, tổng điểm, đỗ/trượt).
- `GET /attempts/{attempt}`: điểm từng nhóm + biểu đồ/bảng.
- `GET /attempts/{attempt}/review?filter=wrong`: chỉ hiển thị câu sai, kèm đáp án đã chọn, đáp án đúng, giải thích. Chỉ cho xem **sau khi nộp**.
- Sau này (không nằm trong MVP): "sổ câu sai" gộp nhiều lần thi, ôn lại câu sai.

---

## 9. Routes & màn hình (đề xuất)

**Ôn tập** (cần đăng nhập)

| Method | URI | Mục đích |
|---|---|---|
| GET | `/levels` | Danh sách N5..N1 + % hoàn thành |
| GET | `/levels/{level}` | Các sách của cấp, chia ngữ pháp/từ vựng/hán tự |
| GET | `/books/{book}` | Danh sách bài của sách |
| GET | `/lessons/{lesson}` | Nội dung bài (ngữ pháp + ví dụ / từ vựng / hán tự On–Kun) |
| POST | `/lessons/{lesson}/complete` | Toggle đã học |

**Thi thử**

| Method | URI | Mục đích |
|---|---|---|
| GET | `/exams` | Danh sách đề theo cấp |
| GET | `/exams/{exam}` | Thông tin đề, cấu trúc, thời lượng |
| POST | `/exams/{exam}/start` | Bắt đầu làm bài |
| GET | `/attempts/{attempt}/sections/{section}` | Trang làm bài |
| POST | `/attempts/{attempt}/answers` | Autosave đáp án (AJAX) |
| POST | `/attempts/{attempt}/sections/{section}/submit` | Nộp section |
| GET | `/attempts` | Lịch sử |
| GET | `/attempts/{attempt}` | Kết quả |
| GET | `/attempts/{attempt}/review` | Xem lại, lọc câu sai |

Mọi route kiểm tra quyền sở hữu (user chỉ thấy attempt của mình), dùng Policy hoặc kiểm tra trong Service.

---

## 10. Các Phase triển khai

> Mỗi Phase có **Việc cần làm** và **Nghiệm thu**. Agent dừng sau mỗi Phase.

### Phase 0: Chốt phạm vi (Kim làm cùng Agent)
- [ ] Kim xác nhận hoặc sửa bảng quyết định ở mục 2.
- [ ] Kim kiểm chứng số liệu Phụ lục A với jlpt.jp (hoặc chấp nhận dùng tạm).
- **Nghiệm thu**: mục 2 và Phụ lục A được Kim xác nhận.

### Phase 1: Khung dự án
- [ ] `docker-compose.yml` (app, nginx, mysql, phpmyadmin), `.env.example`, healthcheck cho DB.
- [ ] Cài Laravel 12, Breeze (Blade), Bootstrap 5, Alpine.js.
- [ ] Tạo toàn bộ **migration** mục 6, **model** + quan hệ mục 7, factory cho các model chính.
- [ ] `config/jlpt.php` (cấu trúc, điểm, grace), chưa hard-code số trong code.
- [ ] Pest: cấu hình, 1 test ví dụ chạy được. GitHub Actions: cài, cache composer, chạy test.
- **Nghiệm thu**: `docker compose up` chạy được; `php artisan migrate:fresh` không lỗi; đăng ký/đăng nhập hoạt động; CI xanh.

### Phase 2: Module ôn tập (N5)
- [ ] Repository + Service (có Interface) cho Level/Book/Lesson.
- [ ] Trang `/levels` → `/books` → `/lessons`: hiển thị ngữ pháp + ví dụ, từ vựng, hán tự (On/Kun tách rõ, furigana bằng `<ruby>`).
- [ ] Toggle "Đã học" + % hoàn thành.
- [ ] Seeder dữ liệu mẫu N5 (vài bài, **ví dụ do Agent tự soạn**, mục 3).
- [ ] Test: toggle đã học, tính %, quyền truy cập.
- **Nghiệm thu**: Kim duyệt được một bài, đánh dấu đã học, % cập nhật đúng.

### Phase 3: Engine thi thử
- [ ] Seeder `exam_templates`/`template_score_groups`/`exam_sections`/`exam_parts` cho N5 từ `config/jlpt.php`.
- [ ] Một đề mẫu N5 (nhỏ), câu hỏi **tự soạn**.
- [ ] Luồng làm bài (mục 8.2), trang làm bài Alpine.js, **autosave AJAX**, `QuestionResource` ẩn `is_correct`.
- [ ] Đồng hồ đếm ngược + tự nộp khi về 0 (mục 8.3), kiểm tra phía server.
- [ ] `ScoreCalculator` + event `AttemptSubmitted` + listener `ScoreAttempt` (mục 8.4).
- [ ] Test: chấm điểm (nhiều tổ hợp), chặn nộp sau hết giờ, không lộ đáp án, listener chạy đúng một lần.
- **Nghiệm thu**: làm trọn một đề N5 mẫu, có điểm từng nhóm; hết giờ thì bị buộc nộp.

### Phase 4: Lịch sử & sửa câu sai
- [ ] `GET /attempts`, `GET /attempts/{attempt}`, `GET /attempts/{attempt}/review?filter=wrong`.
- [ ] Hiển thị đáp án đã chọn / đáp án đúng / giải thích; chỉ xem được sau khi nộp.
- [ ] Test: user không xem được attempt của người khác; review khóa khi đang làm.
- **Nghiệm thu**: Kim xem lại được các câu sai của một lần làm.

### Phase 5: Tự động đóng bài hết giờ
- [ ] Command `attempts:close-expired` + Scheduler mỗi phút + service `schedule:work` trong Docker.
- [ ] Idempotent, có lock, có log.
- [ ] Test: mô phỏng đóng trình duyệt, chạy command, kiểm tra attempt `auto_submitted` và điểm.
- **Nghiệm thu**: bỏ dở bài, đợi quá hạn, điểm được chấm tự động.

### Phase 6: Nhập liệu & mở rộng N4 → N1
- [ ] Kim chọn: Filament hay import CSV/JSON (mục 4).
- [ ] Công cụ nhập: lessons, grammar, vocab, kanji (On/Kun), câu hỏi + đáp án (validate đúng một đáp án đúng).
- [ ] Mở rộng template/seeder cho N4–N1 từ `config/jlpt.php`.
- **Nghiệm thu**: Kim nhập thêm một bài và một đề mà không cần sửa code.

### Phase 7: Phần nghe (tùy chọn)
- [ ] Upload/lưu file âm thanh vào `storage`, phát bằng `<audio>`.
- [ ] Section nghe có đồng hồ riêng; xử lý trường hợp không cho tua lại nếu muốn giống thi thật (hỏi Kim).
- **Nghiệm thu**: một đề có nghe chạy từ đầu đến cuối, `has_full_structure = true`.

### Phase 8: Hoàn thiện
- [ ] Rà soát bảo mật: phân quyền, validate, không lộ đáp án, rate limit cho autosave.
- [ ] Tối ưu truy vấn (N+1), index.
- [ ] CI/CD đầy đủ (cache, matrix test PHP), healthcheck, secrets, README hướng dẫn chạy.
- **Nghiệm thu**: CI xanh; README đủ để người mới chạy được dự án.

---

## 11. Chiến lược test

- **Unit**: `ScoreCalculator` (đúng hết, sai hết, thiếu nhóm, biên điểm liệt, biên điểm đỗ).
- **Feature**: toggle đã học; bắt đầu/nộp/chuyển section; chặn đáp án sau hết giờ; user chỉ thấy attempt của mình; review chỉ sau khi nộp; response làm bài **không chứa** `is_correct`.
- **Command**: `attempts:close-expired` idempotent.
- **Event**: `AttemptSubmitted` kích hoạt listener đúng **một lần**.
- Dùng `Carbon::setTestNow()` (hoặc `travelTo`) để test thời gian.

---

## 12. Dữ liệu mẫu

- Seeder tách riêng: `LevelSeeder`, `BookSeeder`, `SampleN5ContentSeeder`, `ExamTemplateSeeder`, `SampleN5ExamSeeder`.
- Dữ liệu mẫu **do Agent tự soạn**, ngắn gọn, đủ để chạy thử mọi chức năng. Không chép từ sách/đề thật.

---

## 13. Docker & CI

- Compose: `app` (php-fpm), `nginx`, `mysql` (có healthcheck), `phpmyadmin`, `scheduler` (`schedule:work`).
- Secrets: không commit `.env`; dùng Docker secrets / GitHub secrets như Kim đã làm; bật git-secrets nếu có.
- GitHub Actions: cache composer, matrix PHP (ví dụ 8.3 và phiên bản kế tiếp nếu Kim muốn), chạy Pint + test.

---

## 14. Việc Kim cần kiểm chứng / quyết định

1. Xác nhận bảng quyết định mục 2.
2. Kiểm chứng Phụ lục A (thời lượng, điểm đỗ, điểm liệt, cấu trúc mondai) với nguồn chính thức jlpt.jp.
3. Chọn Filament hay import CSV/JSON (Phase 6).
4. Phần nghe: có làm không, ai chuẩn bị âm thanh (Phase 7).
5. Nếu mở công khai: xem lại bản quyền (mục 3).

---

## Phụ lục A: Thông tin JLPT tham khảo (CHƯA KIỂM CHỨNG)

> Theo hiểu biết của Claude, không phải nguồn chính thức. **Phải kiểm chứng trên jlpt.jp** rồi mới đưa vào `config/jlpt.php`.
> Số câu mỗi mondai không được liệt kê ở đây; lấy từ trang cấu trúc đề chính thức, không tự suy đoán.

| Cấp | Tổng điểm | Điểm đỗ (tham khảo) | Điểm liệt từng nhóm (tham khảo) | Khối giờ (phút, tham khảo) |
|---|---|---|---|---|
| N1 | 180 | 100 | 19 / nhóm | Từ vựng+Ngữ pháp+Đọc: 110; Nghe: 60 |
| N2 | 180 | 90 | 19 / nhóm | Từ vựng+Ngữ pháp+Đọc: 105; Nghe: 50 |
| N3 | 180 | 95 | 19 / nhóm | Từ vựng: 30; Ngữ pháp+Đọc: 70; Nghe: 40 |
| N4 | 180 | 90 | 38 (Kiến thức ngôn ngữ + Đọc), 19 (Nghe) | Từ vựng: 25; Ngữ pháp+Đọc: 55; Nghe: 35 |
| N5 | 180 | 80 | 38 (Kiến thức ngôn ngữ + Đọc), 19 (Nghe) | Từ vựng: 20; Ngữ pháp+Đọc: 40; Nghe: 30 |

Gợi ý nhóm điểm: N1–N3 có ba nhóm (Kiến thức ngôn ngữ, Đọc hiểu, Nghe) mỗi nhóm tối đa 60; N4–N5 gộp Kiến thức ngôn ngữ + Đọc thành một nhóm tối đa 120 và Nghe tối đa 60. Cần kiểm chứng lại.

---

## Phụ lục B: Prompt khởi động cho Agent (Kim dán vào VS Code)

```
Hãy đọc toàn bộ file JLPT_PLAN.md ở thư mục gốc dự án.
Làm Phase 1 theo đúng mục 10, tuân thủ mục 0 (quy tắc làm việc).
Trước khi viết code, tóm tắt lại bằng tiếng Việt: bạn hiểu dự án thế nào,
bạn sẽ tạo những file nào trong Phase 1, và các điểm bạn còn băn khoăn.
Chờ tôi xác nhận rồi mới bắt đầu. Xong Phase 1 thì dừng và báo cáo.
```
