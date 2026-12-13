# Inox Việt Đức — Laravel

Trang web tĩnh trước đây (HTML/PHP thuần trong `page/`, API tự viết trong `api/`)
đã được chuyển sang **Laravel** trên nhánh này. Nhánh `main` vẫn là bản PHP
thường để quay lại bất cứ lúc nào.

## Chạy thử

Yêu cầu: PHP 8.2+, Composer, MySQL/MariaDB (mặc định XAMPP ở `127.0.0.1:3306`).

```bash
cp .env.example .env   # sửa DB_* cho đúng máy (mặc định đã là XAMPP: root, mật khẩu trống, DB cokhivietduc)
php artisan key:generate
php artisan migrate    # tạo bảng còn thiếu; database cũ cokhivietduc được giữ nguyên dữ liệu
php artisan db:seed    # chỉ nạp dữ liệu mẫu + tài khoản admin khi bảng còn trống
php artisan serve
```

Với Herd: park/liên kết thư mục gốc project này, mở `http://cokhivietduc.test`
(Herd tự dùng thư mục `public/` của Laravel). Với XAMPP: trỏ vhost Apache về
thư mục `public/` và bật `mod_rewrite`.

- Tài khoản quản trị mặc định: `admin` / `admin123` (đổi trong trang quản trị,
  mục Cài đặt). Trang quản trị ở `/admin`.
- Các trang công khai dùng route không đuôi: `/trangchu`, `/sanpham`,
  `/sanpham?moi=1` (12 sản phẩm mới nhất), `/chitietsp?id=...`,
  `/chitietbaiviet?id=...`, `/tintuc`, `/dichvu`, `/gioithieu`, `/lienhe`,
  `/huongdan`, `/chinhsach`. URL cũ dạng `/page/trangchu.html` tự chuyển hướng sang.
- API JSON giữ nguyên định dạng của bản PHP cũ tại `/api/products`,
  `/api/articles`, `/api/login`, `/api/me`, `/api/logout`,
  `/api/change-password`, `/api/import`, `/api/reset`
  (các thao tác ghi cần đăng nhập admin và header `X-CSRF-TOKEN`).

Thông số kết nối nằm trong `.env` (mẫu ở `.env.example`): database mặc định là
`cokhivietduc` trên MySQL XAMPP — đang dùng chung dữ liệu với nhánh `main`,
không cần nhập lại dữ liệu.
