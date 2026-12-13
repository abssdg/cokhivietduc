<?php
/* =========================================================
   KẾT NỐI MYSQL (XAMPP) — sửa thông số tại đây nếu đổi máy
   ---------------------------------------------------------
   - Mặc định XAMPP: 127.0.0.1:3306, user "root", không mật khẩu.
   - Database "cokhivietduc" và các bảng được tự tạo khi chạy
     lần đầu; dữ liệu mẫu lấy từ api/seed.php.
   - Tài khoản admin mặc định: admin / admin123 (đổi trong trang
     quản trị, mục Cài đặt).
   ========================================================= */

const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'cokhivietduc';
const DB_USER = 'root';
const DB_PASS = '';

function json_out($data, $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function body_json()
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);
    return is_array($data) ? $data : [];
}

function admin_session()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function require_admin()
{
    admin_session();
    if (empty($_SESSION['admin_id'])) {
        json_out(['error' => 'Bạn chưa đăng nhập.'], 401);
    }
}

function db_pdo()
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

    try {
        $base = new PDO(
            'mysql:host=' . DB_HOST . ';port=' . DB_PORT,
            DB_USER,
            DB_PASS,
            $options
        );
        $base->exec(
            "CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "`" .
            " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );

        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';port=' . DB_PORT .
            ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            $options
        );
    } catch (Throwable $e) {
        error_log('Kết nối MySQL lỗi: ' . $e->getMessage());
        json_out([
            'error' => 'Không kết nối được MySQL. Hãy kiểm tra XAMPP đã bật MySQL chưa ' .
                       '(127.0.0.1:' . DB_PORT . ', user ' . DB_USER . ').',
        ], 500);
    }

    db_create_tables($pdo);
    db_seed_if_needed($pdo);

    return $pdo;
}

function db_create_tables(PDO $pdo)
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS meta (
            `k` VARCHAR(50) NOT NULL PRIMARY KEY,
            `v` VARCHAR(255) NOT NULL DEFAULT ''
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS products (
            id VARCHAR(191) NOT NULL PRIMARY KEY,
            ten VARCHAR(255) NOT NULL,
            gia VARCHAR(100) NOT NULL DEFAULT '',
            anh LONGTEXT,
            anh_phu JSON,
            nhan VARCHAR(50) NOT NULL DEFAULT '',
            danh_muc VARCHAR(191) NOT NULL DEFAULT 'Sản phẩm khác',
            noi_bat TINYINT(1) NOT NULL DEFAULT 0,
            mac_dinh TINYINT(1) NOT NULL DEFAULT 0,
            mo_ta TEXT,
            thong_so JSON,
            noi_dung LONGTEXT,
            sort_order INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS articles (
            id VARCHAR(191) NOT NULL PRIMARY KEY,
            tieu_de VARCHAR(255) NOT NULL,
            chuyen_muc VARCHAR(191) NOT NULL DEFAULT 'Tin tức',
            ngay DATE NULL,
            anh LONGTEXT,
            tom_tat TEXT,
            tags JSON,
            mac_dinh TINYINT(1) NOT NULL DEFAULT 0,
            noi_dung LONGTEXT,
            sort_order INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS admin_users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci"
    );
}

/* Chuẩn hoá dữ liệu đầu vào giống chuanHoaSP/chuanHoaBV phía JS */
function normalize_product($data)
{
    $ts = $data['thongSo'] ?? [];
    if (is_string($ts)) {
        $ts = array_values(array_filter(array_map('trim', explode("\n", $ts)), function ($x) {
            return $x !== '';
        }));
    }
    if (!is_array($ts)) {
        $ts = [];
    }
    $anhPhu = (isset($data['anhPhu']) && is_array($data['anhPhu']))
        ? array_map('strval', $data['anhPhu']) : [];

    return [
        'id' => strval($data['id'] ?? ''),
        'ten' => trim(strval($data['ten'] ?? '')),
        'gia' => strval($data['gia'] ?? ''),
        'anh' => strval($data['anh'] ?? '../assets/images/chup-hut-khoi.png'),
        'anhPhu' => $anhPhu,
        'nhan' => strval($data['nhan'] ?? ''),
        'danhMuc' => strval($data['danhMuc'] ?? 'Sản phẩm khác'),
        'noiBat' => !empty($data['noiBat']),
        'macDinh' => !empty($data['macDinh']),
        'moTa' => strval($data['moTa'] ?? ''),
        'thongSo' => array_map('strval', $ts),
        'noiDung' => strval($data['noiDung'] ?? ''),
    ];
}

function normalize_article($data)
{
    return [
        'id' => strval($data['id'] ?? ''),
        'tieuDe' => trim(strval($data['tieuDe'] ?? '')),
        'chuyenMuc' => strval($data['chuyenMuc'] ?? 'Tin tức'),
        'ngay' => strval($data['ngay'] ?? ''),
        'anh' => strval($data['anh'] ?? '../assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc-chitiet.png'),
        'tomTat' => strval($data['tomTat'] ?? ''),
        'tags' => (isset($data['tags']) && is_array($data['tags']))
            ? array_map('strval', $data['tags']) : [],
        'macDinh' => !empty($data['macDinh']),
        'noiDung' => strval($data['noiDung'] ?? ''),
    ];
}

function product_to_array($row)
{
    $anhPhu = json_decode($row['anh_phu'] ?: '[]', true);
    $thongSo = json_decode($row['thong_so'] ?: '[]', true);
    return [
        'id' => $row['id'],
        'ten' => $row['ten'],
        'gia' => $row['gia'],
        'anh' => $row['anh'],
        'anhPhu' => is_array($anhPhu) ? $anhPhu : [],
        'nhan' => $row['nhan'],
        'danhMuc' => $row['danh_muc'],
        'noiBat' => (bool)$row['noi_bat'],
        'macDinh' => (bool)$row['mac_dinh'],
        'createdAt' => $row['created_at'] ?? '',
        'moTa' => $row['mo_ta'] ?? '',
        'thongSo' => is_array($thongSo) ? $thongSo : [],
        'noiDung' => $row['noi_dung'] ?? '',
    ];
}

function article_to_array($row)
{
    $tags = json_decode($row['tags'] ?: '[]', true);
    return [
        'id' => $row['id'],
        'tieuDe' => $row['tieu_de'],
        'chuyenMuc' => $row['chuyen_muc'],
        'ngay' => $row['ngay'] ?? '',
        'anh' => $row['anh'],
        'tomTat' => $row['tom_tat'] ?? '',
        'tags' => is_array($tags) ? $tags : [],
        'macDinh' => (bool)$row['mac_dinh'],
        'noiDung' => $row['noi_dung'] ?? '',
    ];
}

function insert_product(PDO $pdo, $sp, $order)
{
    $stmt = $pdo->prepare(
        "INSERT INTO products
            (id, ten, gia, anh, anh_phu, nhan, danh_muc, noi_bat, mac_dinh, mo_ta, thong_so, noi_dung, sort_order)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        $sp['id'], $sp['ten'], $sp['gia'], $sp['anh'],
        json_encode($sp['anhPhu'], JSON_UNESCAPED_UNICODE),
        $sp['nhan'], $sp['danhMuc'],
        $sp['noiBat'] ? 1 : 0, $sp['macDinh'] ? 1 : 0,
        $sp['moTa'],
        json_encode($sp['thongSo'], JSON_UNESCAPED_UNICODE),
        $sp['noiDung'], $order,
    ]);
}

function insert_article(PDO $pdo, $bv, $order)
{
    $stmt = $pdo->prepare(
        "INSERT INTO articles
            (id, tieu_de, chuyen_muc, ngay, anh, tom_tat, tags, mac_dinh, noi_dung, sort_order)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        $bv['id'], $bv['tieuDe'], $bv['chuyenMuc'],
        $bv['ngay'] !== '' ? $bv['ngay'] : null,
        $bv['anh'], $bv['tomTat'],
        json_encode($bv['tags'], JSON_UNESCAPED_UNICODE),
        $bv['macDinh'] ? 1 : 0,
        $bv['noiDung'], $order,
    ]);
}

function fetch_product(PDO $pdo, $id)
{
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ? product_to_array($row) : null;
}

function fetch_article(PDO $pdo, $id)
{
    $stmt = $pdo->prepare("SELECT * FROM articles WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ? article_to_array($row) : null;
}

function all_products(PDO $pdo, $lite = false)
{
    $rows = $pdo->query("SELECT * FROM products ORDER BY sort_order ASC, created_at ASC")
        ->fetchAll();
    $list = array_map('product_to_array', $rows);
    if ($lite) {
        // Danh sách rút gọn cho trang tổng hợp: bỏ nội dung dài,
        // trang chi tiết sẽ tải từng sản phẩm đầy đủ theo id.
        foreach ($list as &$x) {
            $x['noiDung'] = '';
        }
        unset($x);
    }
    return $list;
}

function all_articles(PDO $pdo, $lite = false)
{
    $rows = $pdo->query("SELECT * FROM articles ORDER BY sort_order ASC, created_at ASC")
        ->fetchAll();
    $list = array_map('article_to_array', $rows);
    if ($lite) {
        foreach ($list as &$x) {
            $x['noiDung'] = '';
        }
        unset($x);
    }
    return $list;
}

function db_seed_if_needed(PDO $pdo)
{
    $found = $pdo->query("SELECT `v` FROM meta WHERE `k` = 'seeded'")->fetch();
    if ($found) {
        return;
    }

    $seed = require __DIR__ . '/seed.php';

    $pdo->beginTransaction();
    try {
        $order = 0;
        foreach ($seed['products'] as $spRaw) {
            $sp = normalize_product($spRaw);
            if ($sp['id'] !== '' && $sp['ten'] !== '') {
                insert_product($pdo, $sp, $order);
            }
            $order++;
        }
        $order = 0;
        foreach ($seed['articles'] as $bvRaw) {
            $bv = normalize_article($bvRaw);
            if ($bv['id'] !== '' && $bv['tieuDe'] !== '') {
                insert_article($pdo, $bv, $order);
            }
            $order++;
        }

        $check = $pdo->prepare("SELECT id FROM admin_users WHERE username = 'admin'");
        $check->execute();
        if (!$check->fetch()) {
            $ins = $pdo->prepare(
                "INSERT INTO admin_users (username, password_hash) VALUES ('admin', ?)"
            );
            $ins->execute([password_hash('admin123', PASSWORD_DEFAULT)]);
        }

        $insMeta = $pdo->prepare("INSERT INTO meta (`k`, `v`) VALUES ('seeded', '1')");
        $insMeta->execute();

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log('Seed dữ liệu lỗi: ' . $e->getMessage());
        json_out(['error' => 'Khởi tạo dữ liệu mẫu thất bại. Hãy xem log máy chủ.'], 500);
    }
}
