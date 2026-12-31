# Dealer Voting

Ứng dụng biểu quyết nội bộ cho Dealers. Dự án dùng PHP 8.2, MariaDB/MySQL qua PDO, Bootstrap 5 và JavaScript thuần. Không yêu cầu Node.js, SMTP hoặc email verification.

## Trạng thái chức năng

Các màn hình và luồng đã được triển khai trong source gồm: đăng ký Member chờ duyệt, đăng nhập bằng email/username, đăng xuất, Owner bootstrap qua CLI, quản lý tài khoản/role, quản lý poll, bỏ phiếu đơn lựa chọn, thay đổi phiếu trước khi đóng, kết quả và lịch sử. Mức kiểm chứng thực tế được ghi tại [docs/IMPLEMENTATION_STATUS.md](docs/IMPLEMENTATION_STATUS.md). Do môi trường đóng gói không có driver `pdo_mysql`/MariaDB, các thao tác DB cần được kiểm thử lại trên XAMPP của bạn trước khi dùng dữ liệu thật.

## Yêu cầu

- PHP 8.2 trở lên với `pdo_mysql`, `openssl`, `fileinfo` và `mbstring` nếu có.
- MariaDB 10.4.32 hoặc MySQL/MariaDB tương thích.
- Apache hoặc PHP Development Server.
- Database `dealer_voting`, charset/collation `utf8mb4` / `utf8mb4_unicode_ci`.

## Cài đặt local trong thư mục hiện tại

1. Khởi động MySQL/MariaDB trong XAMPP.
2. Sao chép `.env.example` thành `.env`:

   ```powershell
   cd D:\Python\DealerVoting
   Copy-Item .env.example .env
   ```

3. Mở `.env` và cập nhật cấu hình local. Ví dụ XAMPP mặc định:

   ```dotenv
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://127.0.0.1:8000
   APP_TIMEZONE=Asia/Ho_Chi_Minh
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=dealer_voting
   DB_USER=root
   DB_PASSWORD=
   DB_CHARSET=utf8mb4
   ```

   Điền mật khẩu DB thực tế của máy bạn nếu `root` có mật khẩu. Không gửi `.env` lên GitHub và không đưa `.env` vào source bàn giao.

4. Nếu đây là database hiện có của bạn, **không import lại các migration cũ**. Kiểm tra trước:

   ```sql
   SHOW TABLES;
   SHOW COLUMNS FROM users LIKE 'username';
   SHOW INDEX FROM users WHERE Key_name = 'uq_users_username';
   ```

   Migration 004 đã được xác nhận có trên database local của bạn. Không chạy lại `004_add_username_to_users.sql`. Với database mới, xem `docs/database-schema.md` và chỉ áp dụng migration còn thiếu theo thứ tự.

5. Chạy PHP Development Server:

   ```powershell
   D:\xampp\php\php.exe -S 127.0.0.1:8000 -t D:\Python\DealerVoting
   ```

6. Mở [http://127.0.0.1:8000/](http://127.0.0.1:8000/). Health check local: [http://127.0.0.1:8000/?route=%2Fhealth%2Fdb](http://127.0.0.1:8000/?route=%2Fhealth%2Fdb).

PHP Development Server không đọc `.htaccess`; hãy kiểm tra các quy tắc bảo vệ bằng Apache trước khi triển khai.

## Tạo Owner đầu tiên

Chỉ thực hiện sau khi `.env` trỏ đúng database và seed `OWNER` đã tồn tại. Chạy PowerShell trong thư mục project:

```powershell
D:\xampp\php\php.exe scripts/bootstrap-owner.php
```

Script chỉ chạy trên CLI, hỏi họ tên/email và yêu cầu nhập mật khẩu mới kín qua PowerShell. Username cố định là `dealeradmin`. Không có mật khẩu mặc định; không dùng lại mật khẩu từng gửi trong chat. Script từ chối nếu Owner đã tồn tại hoặc username/email trùng. Không truy cập file bootstrap bằng trình duyệt.

## Các route chính

- `/` — Dashboard tổng quan.
- `/register` — Đăng ký MEMBER, trạng thái `PENDING_APPROVAL`.
- `/login` — Đăng nhập bằng username hoặc email.
- `/logout` — Đăng xuất qua POST + CSRF.
- `/polls` — Danh sách biểu quyết.
- `/polls/create` — Tạo bản nháp (OWNER/MANAGER).
- `/admin/users` — Duyệt và quản lý tài khoản (OWNER).
- `/admin/audit` — Nhật ký hệ thống (OWNER).
- `/history` — Lịch sử của thành viên hoặc lịch sử quản trị theo role.

## Quy tắc nghiệp vụ quan trọng

- Không có SMTP, email verification hoặc OTP. Email chỉ là định danh đăng nhập.
- Đăng ký tạo role `MEMBER`, status `PENDING_APPROVAL`; chỉ OWNER mới duyệt.
- Chỉ tài khoản `ACTIVE` đăng nhập được.
- Chỉ MEMBER được bỏ phiếu. Mỗi MEMBER có một lựa chọn hiện tại trên mỗi poll và được đổi trước khi poll đóng/hết hạn.
- OWNER/MANAGER quản lý poll và xem kết quả/người tham gia; MEMBER chỉ xem lịch sử của chính mình.
- Kết quả tính từ `votes`, không cộng `vote_change_logs`.
- Thay đổi phiếu và ghi lịch sử là một transaction.

## Kiểm thử

```powershell
D:\xampp\php\php.exe -l index.php
D:\xampp\php\php.exe tests/Unit/CoreFoundationTest.php
D:\xampp\php\php.exe tests/Unit/RateLimiterTest.php
```

Các bài kiểm thử tích hợp DB cần chạy trong môi trường PHP có `pdo_mysql` và MariaDB. Xem [docs/IMPLEMENTATION_STATUS.md](docs/IMPLEMENTATION_STATUS.md).

## Deployment

Xem [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md). Workflow GitHub Actions chỉ chạy thủ công; lần chạy đầu để `dry_run=true`. Không deploy production trước khi xác nhận FTP server directory, backup và cấu hình database thật. Không commit `.env`, credentials hoặc runtime files.


### Chính sách mật khẩu

Mật khẩu không yêu cầu tối thiểu 12 ký tự hoặc bắt buộc chữ hoa/chữ thường/số. Chỉ cần không để trống; giới hạn tối đa 72 byte để tương thích với bcrypt trong `PASSWORD_DEFAULT`.
