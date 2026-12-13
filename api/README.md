# Kết nối MySQL (XAMPP)

## Thông số kết nối

Sửa trực tiếp trong `api/db.php` nếu đổi máy:

| Thông số | Giá trị hiện tại |
|---|---|
| Host | `127.0.0.1` |
| Port | `3306` |
| Database | `cokhivietduc` (tự tạo khi chạy lần đầu) |
| User | `root` |
| Password | *(trống — đúng mặc định XAMPP)* |

## Vận hành

1. Bật **MySQL** trong XAMPP Control Panel trước khi mở trang web
   (trang vẫn hiện dữ liệu mẫu dự phòng nếu MySQL tắt, nhưng admin sẽ
   không lưu được).
2. Nếu Herd cũng đang chạy dịch vụ MySQL chiếm cổng 3306, hãy tắt một
   trong hai — cổng 3306 chỉ dùng được cho một tiến trình.
3. Mở trang web qua địa chỉ Herd hiện tại (`cokhivietduc.test`).
   Lần đầu gọi API, hệ thống tự tạo database, các bảng
   `products`, `articles`, `admin_users`, `meta` và nạp dữ liệu mẫu
   từ `api/seed.php`.

## Tài khoản quản trị

- Mặc định: `admin` / `admin123` — đổi trong trang quản trị,
  mục **Cài đặt & dữ liệu → Đổi mật khẩu** (mật khẩu lưu dạng băm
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
