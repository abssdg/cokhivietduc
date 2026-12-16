<?php
// Chỉ dùng để include: mở thẳng file này trên trình duyệt thì báo 404
if (realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) { http_response_code(404); exit; }

/* =========================================================
   KẾT NỐI MYSQL (XAMPP) — sửa thông số tại đây nếu đổi máy
   ---------------------------------------------------------
   - Mặc định XAMPP: 127.0.0.1:3306, user "root", không mật khẩu.
   - Database "cokhivietduc" và các bảng được tự tạo khi chạy
     lần đầu; dữ liệu mẫu lấy từ database/seed.php.
   - Tài khoản admin mặc định: admin / admin123 (đổi trong trang
     quản trị, mục Cài đặt).
   ========================================================= */

// Thông số thật đặt trong api/config.php (không đưa lên git, xem
// api/config.example.php). Thiếu file thì dùng mặc định XAMPP bên dưới.
if (is_file(__DIR__ . '/../api/config.php')) {
    require __DIR__ . '/../api/config.php';
}
defined('DB_HOST') || define('DB_HOST', '127.0.0.1');
defined('DB_PORT') || define('DB_PORT', 3306);
defined('DB_NAME') || define('DB_NAME', 'cokhivietduc');
defined('DB_USER') || define('DB_USER', 'root');
defined('DB_PASS') || define('DB_PASS', '');

/* Phiên bản cấu trúc DB. MỖI KHI thêm bước migration (database/migrations.php)
   hãy tăng số này để lần request kế tiếp tự chạy. */
const DB_SCHEMA_VERSION = '2026-12-16.1';

require_once __DIR__ . '/../database/migrations.php';
require_once __DIR__ . '/http.php';
require_once __DIR__ . '/baomat.php';
require_once __DIR__ . '/slug.php';
require_once __DIR__ . '/anh.php';
require_once __DIR__ . '/gia.php';
require_once __DIR__ . '/sanpham.php';
require_once __DIR__ . '/baiviet.php';
require_once __DIR__ . '/lienhe.php';
require_once __DIR__ . '/banner.php';

/* Mất kết nối: mặc định trả JSON lỗi và dừng (cho API/admin). Trang
   công khai gọi db_pdo(true) để nhận ngoại lệ và tự xử lý, không đưa
   JSON thô ra cho khách. */
function db_pdo($nemLoi = false)
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    $dsnGoc = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT;
    try {
        try {
            $pdo = new PDO($dsnGoc . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // 1049 = database chưa tồn tại: tạo mới (chỉ xảy ra lần đầu)
            if ((int)($e->errorInfo[1] ?? 0) !== 1049) {
                throw $e;
            }
            $base = new PDO($dsnGoc, DB_USER, DB_PASS, $options);
            $base->exec(
                "CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "`" .
                " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
            );
            $base = null;
            $pdo = new PDO($dsnGoc . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, $options);
        }
    } catch (Throwable $e) {
        error_log('Kết nối MySQL lỗi: ' . $e->getMessage());
        if ($nemLoi) {
            throw new RuntimeException('Không kết nối được cơ sở dữ liệu.');
        }
        json_out(['error' => 'Không kết nối được cơ sở dữ liệu. Vui lòng thử lại sau.'], 500);
    }

    // Tạo bảng / migrate / nạp dữ liệu mẫu CHỈ khi phiên bản schema
    // trong DB khác DB_SCHEMA_VERSION — không chạy lại mỗi request.
    $phienBan = false;
    try {
        $phienBan = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'schema_version'")->fetchColumn();
    } catch (Throwable $e) {
        $phienBan = false; // chưa có bảng settings (DB mới hoặc cấu trúc cũ)
    }
    if ((string)$phienBan !== DB_SCHEMA_VERSION) {
        try {
            db_chay_migration($pdo);
        } catch (Throwable $e) {
            error_log('Migration DB lỗi: ' . $e->getMessage());
            if ($nemLoi) {
                throw new RuntimeException('Nâng cấp cơ sở dữ liệu thất bại.');
            }
            json_out(['error' => 'Nâng cấp cơ sở dữ liệu thất bại. Hãy xem log máy chủ.'], 500);
        }
        db_seed_if_needed($pdo);
        $pdo->prepare(
            "INSERT INTO settings (setting_key, setting_value) VALUES ('schema_version', ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
        )->execute([DB_SCHEMA_VERSION]);
    }

    return $pdo;
}

function db_seed_if_needed(PDO $pdo)
{
    $found = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'seeded'")->fetch();
    if ($found) {
        return;
    }

    $seed = require __DIR__ . '/../database/seed.php';

    $pdo->beginTransaction();
    try {
        $order = 0;
        foreach ($seed['products'] as $spRaw) {
            $sp = normalize_product($spRaw);
            if ($sp['ten'] !== '') {
                insert_product($pdo, $sp, $order);
            }
            $order++;
        }
        $order = 0;
        foreach ($seed['articles'] as $bvRaw) {
            $bv = normalize_article($bvRaw);
            if ($bv['tieuDe'] !== '') {
                insert_article($pdo, $bv, $order);
            }
            $order++;
        }

        $check = $pdo->prepare("SELECT id FROM User WHERE username = 'admin'");
        $check->execute();
        if (!$check->fetch()) {
            $ins = $pdo->prepare(
                "INSERT INTO User (role, username, password) VALUES (?, 'admin', ?)"
            );
            $ins->execute([USER_ROLE_ADMIN, password_hash('admin123', PASSWORD_DEFAULT)]);
        }

        $insMeta = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('seeded', '1')");
        $insMeta->execute();

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log('Seed dữ liệu lỗi: ' . $e->getMessage());
        json_out(['error' => 'Khởi tạo dữ liệu mẫu thất bại. Hãy xem log máy chủ.'], 500);
    }
}
