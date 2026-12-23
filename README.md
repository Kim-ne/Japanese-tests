# JP

Web ôn tập và thi thử JLPT từ N5 đến N1 chạy trên Laravel và MySQL. Khu ôn tập dùng React, Inertia và shadcn/ui. Các màn hình thi thử và tài khoản dùng Blade, Bootstrap và Alpine.js. [Kế hoạch dự án](JLPT_PLAN.md).

## Chạy lần đầu bằng Docker

Cần Docker Desktop hoặc Docker Engine có Compose v2. Mở terminal tại thư mục dự án.

```sh
test -f .env || cp .env.example .env
docker compose up -d --build --wait
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force
docker compose exec app php artisan db:seed --class=StudyCurriculumSeeder --force
docker compose exec app php artisan db:seed --class=SampleN5ListeningExamSeeder --force
docker compose exec app php artisan db:seed --class=SampleN4ExamSeeder --force
docker compose exec app php artisan db:seed --class=SampleN5MinnaExamSeeder --force
docker compose exec app php artisan db:seed --class=SampleN3ExamSeeder --force
docker compose exec app php artisan db:seed --class=SampleN2ExamSeeder --force
docker compose exec app php artisan db:seed --class=SampleN1ExamSeeder --force
```

- [Ôn tập](http://localhost:8080/levels) có bài theo từng cấp. Khách có thể đọc bài. Đăng nhập để đánh dấu đã học và lưu tiến độ.
- [Thi thử](http://localhost:8080/exams) có đề N5 thường và đề N5 có nghe. Đáp án tự lưu khi chọn. Mỗi phần có đồng hồ riêng. Scheduler tự nộp khi bài quá hạn kể cả khi tab đã đóng, miễn là Docker vẫn chạy.
- [Lịch sử thi](http://localhost:8080/attempts) hiển thị kết quả và câu sai của tài khoản đang đăng nhập.
- [phpMyAdmin](http://localhost:8081) dùng thông tin MySQL trong `.env` hoặc tệp secret đã chọn. Có thể đổi `APP_PORT` và `PHPMYADMIN_PORT` nếu trùng cổng.

Khóa Laravel, dữ liệu MySQL và audio lưu trong các volume `app-state`, `mysql-data` và `exam-audio`. Dừng bằng `docker compose down` để giữ dữ liệu. Chạy `docker compose up -d --build --wait` rồi `docker compose exec app php artisan migrate --force` khi cập nhật mã nguồn. Có thể chạy lại các seeder trên để bổ sung dữ liệu mẫu.

[Khu ôn N2](http://localhost:8080/study/n2) gồm 8 bài với ba tab Ngữ pháp, Từ vựng và Kanji. Đề **Thi thử N2 · Ôn tập 8 chủ đề** có 24 câu, gồm phần Kiến thức ngôn ngữ và Đọc hiểu 105 phút, phần Nghe hiểu 50 phút theo [hướng dẫn JLPT](https://www.jlpt.jp/reference/pdf/guide_2026.pdf#page=2). Sáu đoạn nghe dùng giọng tổng hợp tiếng Nhật.

[Khu ôn N1](http://localhost:8080/study/n1) có 8 bài theo chủ đề, mỗi bài có luyện Ngữ pháp, Từ vựng và Kanji. Đề **Thi thử N1 · Ôn tập 8 chủ đề** có 30 câu tự soạn, gồm 14 câu Kiến thức ngôn ngữ, 9 câu Đọc hiểu và 7 câu Nghe hiểu dùng giọng tổng hợp tiếng Nhật. Đề rút gọn giữ thời lượng 110 và 55 phút theo [hướng dẫn của JEES](https://info.jees-jlpt.jp/info/2026-2jisshiannnai.html).

## Nhập nội dung

Lệnh `jlpt:import` nhận bài học và đề thi từ CSV/JSON. Lệnh `jlpt:audio` lưu MP3, M4A hoặc WAV để dùng trong phần nghe. [Hướng dẫn và tệp nhập mẫu](examples/import/README.md).

Ở trang [Thi thử JLPT](http://localhost:8080/exams), đề **Thi thử N4 · Ôn tập Minna II** nằm trong nhóm N4. Đề gồm 34 câu tự soạn, chia ba phần **Chữ–Từ vựng**, **Ngữ pháp–Đọc hiểu** và **Nghe hiểu**, lần lượt 25, 55 và 35 phút. Cấu trúc tham khảo mục lục phần N4 của *Gokaku Dekiru N4/N5*, thời lượng theo [JLPT](https://www.jlpt.jp/e/topics/202009091599642827.html). Đề **Thi thử N5 · Ôn tập Minna I** có 30 câu tự soạn theo cấu trúc phần N5 trong cùng sách và ba phần 20, 40, 30 phút. Mỗi đề có tám đoạn nghe do JP soạn và dùng giọng tổng hợp tiếng Nhật. Điểm quy đổi của ứng dụng dùng để tham khảo khi ôn tập.

Đề **Thi thử N3 · Ôn tập 12 chủ đề** có 38 câu tự soạn theo 12 bài N3 trên JP, gồm 12 câu chữ và từ vựng, 16 câu ngữ pháp và đọc hiểu, 10 câu nghe. Ba phần lần lượt có 30, 70 và 40 phút. Đề tham khảo dạng câu trong [thư mục Drive N3](https://drive.google.com/drive/folders/1lwUZCcGfAl2HwhrQVz-R4s-dXMEKpuZD) và [cấu trúc JLPT](https://www.jlpt.jp/e/guideline/pdf/n3_e.pdf). Mười đoạn nghe dùng giọng tổng hợp tiếng Nhật.



Bộ ôn N5 theo chủ đề có 15 bài. Mục Từ vựng N5 có thêm 1.021 mục chia thành 25 bài theo bố cục Minna no Nihongo I. [Minna II N4](http://localhost:8080/minna/n4) gồm bài 26–50 với ba tab ngữ pháp, từ vựng và Kanji. [Khu ôn N3](http://localhost:8080/study/n3) có 12 bài kết hợp ngữ pháp, từ vựng và Kanji, mỗi phần có bài luyện. Mỗi cấp từ N4 đến N1 còn có ba bài ôn tổng hợp. Xem tài liệu tham khảo trong [bảng nguồn](database/data/study/SOURCES.md). Thông số thời lượng và ngưỡng điểm nằm trong `config/jlpt.php`. Hai đoạn nghe mẫu tự soạn được thu bằng giọng Kyoko của macOS.

## Kiểm tra dịch vụ và bảo mật

```sh
curl -f http://localhost:8080/up
docker compose ps
docker compose logs scheduler
```

`/up` kiểm tra Laravel và MySQL. Docker bind cổng web và phpMyAdmin vào localhost. Autosave mặc định giới hạn 120 yêu cầu/phút mỗi người dùng, có thể đổi bằng `JLPT_AUTOSAVE_PER_MINUTE`. Giữ `APP_DEBUG=false` khi người khác có thể truy cập ứng dụng.

Để dùng Docker secret cho MySQL ngay lúc tạo volume mới, lưu mật khẩu riêng vào `secrets/mysql-password`, đặt quyền `chmod 600 secrets/mysql-password` rồi chạy với tệp cấu hình bổ sung:

```sh
export JP_DB_PASSWORD_FILE="$PWD/secrets/mysql-password"
docker compose -f docker-compose.yml -f compose.secrets.yml up -d --build --wait
docker compose -f docker-compose.yml -f compose.secrets.yml exec app php artisan migrate --force
```

Nếu áp dụng cho volume đã có, tệp secret cần chứa mật khẩu MySQL hiện tại. MySQL đọc cấu hình khởi tạo khi tạo volume lần đầu. Lưu `.env` và mật khẩu ngoài Git. Khi triển khai qua HTTPS, đặt `APP_URL` thành URL HTTPS, bật `SESSION_SECURE_COOKIE=true` và cấu hình proxy TLS trước khi mở truy cập.

## Kiểm thử

Cần PHP 8.3 hoặc 8.4, Composer, Node.js 22 và npm.

```sh
composer install
npm ci
npm run build
test -f .env || (cp .env.example .env && php artisan key:generate)
php artisan test --fail-on-warning
vendor/bin/pint --test
```

Pest mặc định dùng SQLite trong bộ nhớ. GitHub Actions chạy trên MySQL 8.4 với PHP 8.3 và 8.4, cache Composer/npm, chạy migration, Pest và Pint. `migrate:fresh` chỉ dùng trên cơ sở dữ liệu kiểm thử có thể xóa.

## Gói triển khai từ GitHub Actions

Workflow **CI and Docker delivery** chạy kiểm thử khi push hoặc mở pull request. Khi chạy workflow thủ công, job Docker sẽ kiểm tra Compose, migration, seed và Scheduler, rồi tạo artifact cho Linux amd64 và arm64.

Tải artifact phù hợp, giải nén và chạy trong thư mục vừa giải nén:

```sh
docker image load -i jp-images.tar.gz
test -f .env || cp .env.example .env
docker compose -p jp-release up -d --no-build --wait
docker compose -p jp-release exec app php artisan migrate --force
docker compose -p jp-release exec app php artisan db:seed --force
docker compose -p jp-release exec app php artisan db:seed --class=StudyCurriculumSeeder --force
docker compose -p jp-release exec app php artisan db:seed --class=SampleN5ListeningExamSeeder --force
```

Dùng cùng tên project `jp-release` cho các bản cập nhật để tái sử dụng volume. Với secret, thêm `-f docker-compose.yml -f compose.secrets.yml` vào các lệnh Compose theo hướng dẫn ở trên.
