# JP

Ứng dụng ôn tập và thi thử JLPT. Xem [JLPT_PLAN.md](JLPT_PLAN.md) để biết phạm vi và thứ tự triển khai.

## Chạy ứng dụng

Cần Docker có Compose v2. Từ thư mục gốc, chạy:

```sh
cp .env.example .env
docker compose up -d --build
docker compose exec app php artisan migrate
docker compose exec app php artisan db:seed
```

Mở mục ôn tập tại <http://localhost:8080/levels>. Khách có thể đọc bài N5. Đăng nhập để đánh dấu đã học và lưu tiến độ. phpMyAdmin ở <http://localhost:8081>, dùng tài khoản MySQL trong `.env`. Thay `APP_PORT` hoặc `PHPMYADMIN_PORT` trong `.env` nếu cổng đã được dùng.

Ứng dụng sinh và lưu khóa Laravel trong volume khi khởi động lần đầu. Docker cũng lưu dữ liệu MySQL trong volume. Khi thay mã nguồn, chạy lại `docker compose up -d --build`.

Đề mẫu N5 nằm trong mục [Thi thử](http://localhost:8080/exams). Đăng nhập để bắt đầu, chọn đáp án và nộp từng phần. Đề có Từ vựng và Ngữ pháp–Đọc hiểu. Đồng hồ tự nộp phần đang làm khi hết giờ. Khi đóng trình duyệt, dịch vụ `scheduler` trong Docker kiểm tra mỗi phút và tự nộp cả bài sau khi quá thời gian ân hạn. Giữ Docker chạy để việc này tiếp tục hoạt động. Sau khi nộp, mở [lịch sử thi](http://localhost:8080/attempts) để xem điểm và đối chiếu câu sai hoặc bỏ trống.

## Nhập nội dung

Dùng `php artisan jlpt:import` để nhập bài học hoặc đề thi từ CSV/JSON. Xem [tệp mẫu và hướng dẫn nhập](examples/import/README.md).

## Kiểm thử

Với PHP 8.3, Composer, Node.js 22 và npm:

```sh
composer install
npm ci
npm run build
test -f .env || (cp .env.example .env && php artisan key:generate)
php artisan test
vendor/bin/pint --test
```

Pest dùng SQLite trong bộ nhớ theo mặc định. GitHub Actions dùng MySQL 8.4 và kiểm tra cả `migrate:fresh`, Pest và Pint. Chỉ chạy `migrate:fresh` trên cơ sở dữ liệu thử nghiệm có thể xóa toàn bộ bảng.

`config/jlpt.php` chứa số liệu tạm từ Phụ lục A và thời gian ân hạn 5 giây.
