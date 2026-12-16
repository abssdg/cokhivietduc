# Kết nối MySQL (XAMPP)

## Thông số kết nối

Sao chép `api/config.example.php` thành `api/config.php` rồi điền thông số (file này không đưa lên git). Thiếu `config.php` thì dùng mặc định XAMPP:

| Thông số | Giá trị hiện tại |
|---|---|
| Host | `127.0.0.1` |
| Port | `3306` |
| Database | `cokhivietduc` (tự tạo khi chạy lần đầu) |
| User | `root` |
| Password | *(trống — đúng mặc định XAMPP)* |

## Vận hành

1. Bật **MySQL** trong XAMPP Control Panel trước khi mở trang web
   (nếu MySQL tắt, trang công khai vẫn mở được nhưng thiếu dữ liệu
   sản phẩm/bài viết, form liên hệ và trang quản trị không lưu được).
2. Nếu Herd cũng đang chạy dịch vụ MySQL chiếm cổng 3306, hãy tắt một
   trong hai — cổng 3306 chỉ dùng được cho một tiến trình.
3. Mở trang web qua địa chỉ Herd hiện tại (`cokhivietduc.test`).
   Lần đầu gọi API, hệ thống tự tạo database, các bảng
   (`products`, `product_categories`, `articles`, `article_categories`,
   `contacts`, `banners`, `admin_users`, `settings`...) và nạp dữ liệu mẫu
   từ `database/seed.php`. Cấu trúc bảng nằm ở `database/migrations.php`.
4. Ảnh: cột ảnh trong DB chỉ lưu **tên file** (vd `cot-co.webp`),
   file nằm trong thư mục `uploads/`.

## Tài khoản quản trị

- Lần đầu đăng nhập bằng mật khẩu mặc định, hệ thống bắt buộc đổi mật khẩu
  (tối thiểu 8 ký tự) ở mục **Cài đặt** trước khi dùng các chức năng khác (mật khẩu lưu dạng băm
  `password_hash()` trong bảng `admin_users`).

## API

| Endpoint | Mô tả |
|---|---|
| `GET /api/products.php` | Danh sách sản phẩm (công khai) |
| `GET /api/articles.php` | Danh sách bài viết (công khai) |
| `POST/PUT/DELETE /api/products.php` | Thêm/sửa/xoá sản phẩm (cần đăng nhập) |
| `POST/PUT/DELETE /api/articles.php` | Thêm/sửa/xoá bài viết (cần đăng nhập) |
| `POST /api/login.php` | Đăng nhập, body JSON `{username, password}` |
| `GET /api/me.php` | Kiểm tra phiên đăng nhập |
| `POST /api/logout.php` | Đăng xuất |
| `POST /api/change-password.php` | Đổi mật khẩu (cần đăng nhập) |
| `POST /api/import.php` | Nhập dữ liệu JSON thay thế toàn bộ (cần đăng nhập) |
| `POST /api/reset.php` | Khôi phục dữ liệu mẫu (cần đăng nhập) |

## Bảo mật

- Yêu cầu ghi vào khu quản trị phải đến từ chính website (kiểm tra Origin/Referer).
- Đăng nhập sai quá 5 lần / 15 phút / IP sẽ bị khoá tạm.
- Form liên hệ: honeypot, tối thiểu 3 giây, tối đa 5 lần / 10 phút / IP.
- Nội dung HTML (Quill) được lọc phía server trước khi lưu (`loc_html()`).
