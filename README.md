# Dealer Voting

Nền tảng PHP 8.2+, MariaDB/MySQL qua PDO, Apache/XAMPP và InfinityFree. Giao diện dùng HTML, CSS, vanilla JavaScript và Bootstrap 5. Không cần Node.js, Composer hay framework.

## Cấu trúc chính

- `app/Core/`: database, HTTP, router, view, lỗi và logging.
- `app/Controllers/`, `Models/`, `Services/`, `Middleware/`: khu vực mở rộng MVC.
- `app/Views/`: landing page và health check.
- `config/`: cấu hình ứng dụng.
- `routes/`: route hiện tại.
- `database/migrations/`, `database/seeds/`: schema và ba role cố định.
- `assets/`: CSS, JavaScript, hình và font.
- `storage/logs/`: log ngoài truy cập HTTP.
- `tests/`: unit, integration và security tests.
- `docs/database-schema.md`: database schema và quy trình import.

## XAMPP local

1. Đặt project tại `C:\xampp\htdocs\dealervoting`.
2. Khởi động Apache và MariaDB trong XAMPP.
3. Tạo database `dealer_voting` với collation `utf8mb4_unicode_ci`; import migration `001`, `002`, `003` theo thứ tự. Import seed roles sau migration `001`.
4. Sao chép `.env.example` thành `.env`. Dùng cấu hình local:

   ```dotenv
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://localhost/dealervoting
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=dealer_voting
   DB_USER=root
   DB_PASSWORD=
   DB_CHARSET=utf8mb4
   ```

5. Mở `http://localhost/dealervoting/`.
6. Chạy health check tại `http://localhost/dealervoting/index.php?route=/health/db`. Health check chỉ hoạt động khi `APP_ENV=local`.

`.env` nằm trong `.gitignore`. Không dùng thông tin trên cho production. InfinityFree có thể không hỗ trợ environment variables; cấu hình hosting cần xác minh riêng và không được commit.

## HTTP và bảo mật

Router hỗ trợ GET/POST, route parameters, 404 và 405. Không cần URL rewrite: dùng `index.php?route=/path`; route `/` dùng URL project bình thường. `app/Core/Controller` cung cấp CSRF token và method guard cho controller tương lai. Chưa có authentication, phân quyền, đăng ký hoặc voting.

PDO dùng exception mode, native prepared statements, `utf8mb4` và UTC session timezone. Lỗi chi tiết ghi vào `storage/logs/app.log`; người dùng chỉ nhận lỗi chung khi production.
