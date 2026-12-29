# Dealer Voting

Boilerplate structure cho project Dealer Voting, định hướng PHP 8.4, MySQL qua PDO, Apache/XAMPP và shared hosting InfinityFree. Chưa có business logic hoặc schema database.

## Thư mục

- `.github/workflows/`: workflow GitHub Actions; `deploy.yml` để cấu hình sau, chưa có thông tin FTP.
- `app/Core/`: thành phần nền tảng dùng chung.
- `app/Controllers/`: tiếp nhận request và điều phối.
- `app/Middleware/`: xử lý request trước/sau controller.
- `app/Models/`: mô hình dữ liệu.
- `app/Repositories/`: truy cập dữ liệu qua PDO.
- `app/Services/`: nghiệp vụ dùng chung.
- `app/Validators/`: kiểm tra dữ liệu đầu vào.
- `app/Views/`: giao diện; gồm `layouts/`, `auth/`, `dashboard/`, `polls/`, `admin/`, `errors/`.
- `config/`: cấu hình riêng; không lưu secrets trong Git.
- `database/migrations/`, `database/seeds/`: migration và dữ liệu khởi tạo khi được triển khai.
- `routes/`: khai báo route.
- `assets/css/`, `assets/js/`, `assets/images/`, `assets/fonts/`: tài nguyên tĩnh.
- `storage/logs/`, `storage/cache/`, `storage/uploads/`: dữ liệu runtime; bị chặn truy cập HTTP.
- `tests/Unit/`, `tests/Integration/`, `tests/Security/`: kiểm thử theo phạm vi.
- `docs/`: tài liệu kỹ thuật.
- `scripts/`: script hỗ trợ phát triển và vận hành.

## Local development

Dùng PHP 8.4 và MySQL/PDO trên XAMPP. HTML, CSS, vanilla JavaScript và Bootstrap 5; không yêu cầu Node.js, Laravel hoặc Composer dependency.

Chưa tạo schema, seed, authentication hay chức năng voting. Chưa cấu hình FTP deployment. Khi clone source hiện có, giữ cấu hình này và rà soát các file trùng trước khi tích hợp.
