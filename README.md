# Sân Cầu Lông Minh Thu

Website đặt sân cầu lông và quản lý dịch vụ, lịch đặt, thanh toán và nội dung trang công khai.

## Công nghệ

- PHP 8.2+ và CodeIgniter 4
- MySQL/MariaDB
- Apache; giao diện Bootstrap, HTML, CSS và JavaScript

## Yêu cầu

- XAMPP với Apache, MySQL/MariaDB và PHP 8.2 trở lên
- Composer
- Các extension PHP: `mysqli`, `mbstring`, `intl`, `zip`, `openssl`, `fileinfo`
- `mod_rewrite` được bật trong Apache

## Cấu trúc dự án

```text
scr/
├─ app/          Controllers, Models, Services, Views, Config, Migrations
├─ public/       Web root, CSS, JavaScript, hình ảnh và uploads
├─ vendor/       Thư viện Composer
├─ writable/     Cache, logs và session
├─ .env          Cấu hình riêng cho môi trường (không đưa lên Git)
└─ composer.json
setup/           SQL schema, dữ liệu mẫu và các file hỗ trợ database
```

## Chạy trên XAMPP

1. Cài thư viện:

   ```powershell
   cd scr
   composer install --no-dev --prefer-dist
   ```

2. Cấu hình `scr/.env` cho máy local. Mẫu thường dùng:

   ```ini
   CI_ENVIRONMENT = development
   app.baseURL = "http://localhost/sancaulong/"
   database.default.hostname = localhost
   database.default.database = sancaulong
   database.default.username = root
   database.default.password =
   ```

   Khi ghi giá trị có khoảng trắng hoặc ký tự đặc biệt vào `.env`, đặt toàn bộ giá trị trong dấu nháy kép, ví dụ `email.fromName = "Sân Cầu Lông Minh Thu"`; mật khẩu SMTP có khoảng trắng cũng cần dấu nháy kép. Điều chỉnh thông tin database theo cấu hình XAMPP của bạn. Không tải `.env` local lên hosting.

   Nhân viên và quản trị viên có thể đặt email nhận thông báo riêng trong hồ sơ; để trống thì dùng email đăng nhập. Tài khoản cần bật nhận thông báo và đang hoạt động. Địa chỉ sai hoặc thuộc miền dành riêng như `.test`, `.local`, `.invalid`, `.example`, `localhost` và `example.com/.org/.net` sẽ bị bỏ qua. Nút gửi thư thử bị giới hạn một lần mỗi phút cho từng tài khoản.

3. Nếu cần tạo database local mới, sao lưu trước. File cũ `setup/schema.sql` có thể xóa/tạo lại database `sancaulong`; chỉ chạy với database thử nghiệm không chứa dữ liệu cần giữ. Dữ liệu mẫu (nếu cần) nằm trong `setup/seed.sql`.

4. Khởi động Apache và MySQL trong XAMPP. Cấu hình Apache alias `/sancaulong` trỏ tới `scr/public`, hoặc dùng web root phù hợp với cấu hình `app.baseURL`.

5. Truy cập <http://localhost/sancaulong/>.

## Chức năng chính

- Đặt sân, xem lịch trống và lịch sử đặt
- Quản lý sân, khung giờ, giá, dịch vụ và đơn đặt
- Quản lý thanh toán, thông báo, chat và báo cáo
- Quản trị nội dung trang Giới thiệu và Chính sách
- CSRF protection, kiểm tra quyền theo vai trò và mật khẩu được băm

## Deploy InfinityFree

- Gói deploy đầy đủ: `sancaulong-infinityfree-deploy-full.zip`. Gói có mã nguồn, uploads và `database.sql` chứa schema cùng dữ liệu local tại thời điểm đóng gói.
- Trước khi cập nhật, sao lưu mã nguồn hosting và export database bằng phpMyAdmin. Tải các file ứng dụng vào `htdocs`; không xóa database, `uploads` hay `writable`.
- Database hosting trước đây đã được đối chiếu với XAMPP. Khi chỉ cập nhật mã nguồn, **không import lại `database.sql`**. Chỉ nhập file này vào một database mới, rỗng để khôi phục.
- Trước khi chạy website, sửa `.env` trên hosting với thông tin database do InfinityFree cung cấp và URL HTTPS thật. Không dùng `.env` local.
- Tạo khóa mã hóa riêng cho hosting bằng PHP CLI:

   ```powershell
   php -r "echo 'hex2bin:' . bin2hex(random_bytes(32)), PHP_EOL;"
   ```

   Đặt kết quả trong dấu nháy kép vào `encryption.key` trong `.env`. Khóa này cần cho luồng cấp mã quên mật khẩu; không đăng công khai hoặc dùng chung trên môi trường khác.
- Luồng quên mật khẩu gửi yêu cầu mã xác minh cho nhân viên qua thông báo trong hệ thống; hiện không gửi OTP tự động qua email.
- `database.sql` chứa dữ liệu tài khoản/nghiệp vụ; giữ ZIP riêng tư và xóa SQL khỏi hosting sau khi import vào database mới.
- Không import `setup/schema.sql` lên database production vì file cũ có lệnh xóa database.

## Bảo mật

- Không đưa `.env`, mật khẩu database, khóa mã hóa hoặc dữ liệu cá nhân lên Git.
- Sao lưu database trước khi chạy schema, import dữ liệu hoặc cập nhật hosting.
- Chỉ cấp quyền quản trị cho tài khoản đáng tin cậy.
