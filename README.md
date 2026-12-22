# JP

Web ôn tập và thi thử JLPT từ N5 đến N1. Dự án dùng Laravel, Blade, Bootstrap, Alpine.js và MySQL. [Kế hoạch dự án](JLPT_PLAN.md).

## Chạy lần đầu bằng Docker

Cần Docker Desktop hoặc Docker Engine có Compose v2. Mở terminal tại thư mục dự án.

```sh
test -f .env || cp .env.example .env
docker compose up -d --build --wait
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force
docker compose exec app php artisan db:seed --class=StudyCurriculumSeeder --force
docker compose exec app php artisan db:seed --class=SampleN5ListeningExamSeeder --force
```

- [Ôn tập](http://localhost:8080/levels) có bài theo từng cấp. Khách có thể đọc bài. Đăng nhập để đánh dấu đã học và lưu tiến độ.
- [Thi thử](http://localhost:8080/exams) có đề N5 thường và đề N5 có nghe. Đáp án tự lưu khi chọn. Mỗi phần có đồng hồ riêng. Scheduler tự nộp khi bài quá hạn kể cả khi tab đã đóng, miễn là Docker vẫn chạy.
- [Lịch sử thi](http://localhost:8080/attempts) hiển thị kết quả và câu sai của tài khoản đang đăng nhập.
- [phpMyAdmin](http://localhost:8081) dùng thông tin MySQL trong `.env` hoặc tệp secret đã chọn. Có thể đổi `APP_PORT` và `PHPMYADMIN_PORT` nếu trùng cổng.

Khóa Laravel, dữ liệu MySQL và audio lưu trong các volume `app-state`, `mysql-data` và `exam-audio`. Dừng bằng `docker compose down` để giữ dữ liệu. Chạy `docker compose up -d --build --wait` rồi `docker compose exec app php artisan migrate --force` khi cập nhật mã nguồn. Có thể chạy lại các seeder trên để bổ sung dữ liệu mẫu.

## Nhập nội dung

Lệnh `jlpt:import` nhận bài học và đề thi từ CSV/JSON. Lệnh `jlpt:audio` lưu MP3, M4A hoặc WAV để dùng trong phần nghe. [Hướng dẫn và tệp nhập mẫu](examples/import/README.md).

Bộ ôn N5 theo chủ đề có 15 bài. Mục Từ vựng N5 có thêm 1.021 mục chia thành 25 bài theo bố cục Minna no Nihongo I. Các cấp N4–N1 có ba bài mỗi cấp. Xem tài liệu đã đối chiếu và nguồn thay thế của N4 trong [bảng nguồn](database/data/study/SOURCES.md). Thời lượng và điểm thi trong `config/jlpt.php` vẫn dùng số liệu tạm theo Phụ lục A. Hai đoạn nghe mẫu tự soạn được thu bằng giọng Kyoko của macOS.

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
