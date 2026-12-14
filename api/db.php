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
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(191) NOT NULL DEFAULT '' UNIQUE,
            ten VARCHAR(255) NOT NULL,
            gia VARCHAR(100) NOT NULL DEFAULT '',
            gia_cu VARCHAR(100) NOT NULL DEFAULT '',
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
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(191) NOT NULL DEFAULT '' UNIQUE,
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
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS khachHang (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            ten VARCHAR(100) NOT NULL,
            email VARCHAR(150) NOT NULL,
            sdt VARCHAR(30) NOT NULL,
            noi_dung TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            trangThai VARCHAR(20) NOT NULL DEFAULT 'Mới'
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci"
    );
    // DB cũ (đã tạo trước) bổ sung cột trangThai nếu thiếu
    $cols = $pdo->query("SHOW COLUMNS FROM khachHang LIKE 'trangThai'")->fetch();
    if (!$cols) {
        $pdo->exec("ALTER TABLE khachHang ADD COLUMN trangThai VARCHAR(20) NOT NULL DEFAULT 'Mới' AFTER created_at");
    }

    // DB cũ (tạo từ bản trước) chưa có cột gia_cu: bổ sung nếu thiếu
    $cols = $pdo->query("SHOW COLUMNS FROM products LIKE 'gia_cu'")->fetch();
    if (!$cols) {
        $pdo->exec("ALTER TABLE products ADD COLUMN gia_cu VARCHAR(100) NOT NULL DEFAULT '' AFTER gia");
    }

    // DB cũ dùng slug làm khoá chính: chuyển sang id số tự tăng,
    // slug đưa xuống cột riêng (URL chi tiết giữ nguyên dạng cũ).
    db_migrate_khoa_so($pdo, 'products');
    db_migrate_khoa_so($pdo, 'articles');
}

/* Chuyển khoá chính của bảng sang INT AUTO_INCREMENT. Chạy lại
   nhiều lần vẫn an toàn: đã migrate rồi thì bỏ qua. Slug cũ được
   chép nguyên sang cột slug trước khi bỏ cột id cũ. */
function db_migrate_khoa_so(PDO $pdo, $table)
{
    $layCot = function () use ($pdo, $table) {
        $stmt = $pdo->prepare(
            "SELECT COLUMN_NAME, DATA_TYPE FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?"
        );
        $stmt->execute([DB_NAME, $table]);
        $cot = [];
        foreach ($stmt->fetchAll() as $r) {
            $cot[$r['COLUMN_NAME']] = strtolower($r['DATA_TYPE']);
        }
        return $cot;
    };

    $cot = $layCot();
    $kieuChuoi = ['varchar', 'char', 'text', 'tinytext', 'mediumtext', 'longtext'];
    if (isset($cot['id']) && in_array($cot['id'], $kieuChuoi, true)) {
        if (!isset($cot['slug'])) {
            $pdo->exec("ALTER TABLE `$table` ADD COLUMN slug VARCHAR(191) NOT NULL DEFAULT '' AFTER id");
        }
        $cot = $layCot();
        if (!isset($cot['id_auto'])) {
            $pdo->exec("ALTER TABLE `$table` ADD COLUMN id_auto INT NOT NULL AUTO_INCREMENT UNIQUE KEY AFTER id");
        }
        $pdo->exec("UPDATE `$table` SET slug = id WHERE slug = ''");
        $pdo->exec("ALTER TABLE `$table` DROP PRIMARY KEY, DROP COLUMN id");
        $cot = $layCot();
    }
    if (!isset($cot['id']) && isset($cot['id_auto'])) {
        $pdo->exec("ALTER TABLE `$table` CHANGE COLUMN id_auto id INT NOT NULL AUTO_INCREMENT PRIMARY KEY");
    }

    // Bỏ unique phụ id_auto trùng với khoá chính (còn sót sau migrate)
    $stmtIdx = $pdo->prepare(
        "SELECT 1 FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = 'id_auto' LIMIT 1"
    );
    $stmtIdx->execute([DB_NAME, $table]);
    if ($stmtIdx->fetch()) {
        $pdo->exec("ALTER TABLE `$table` DROP INDEX id_auto");
    }

    // Đảm bảo cột slug có unique (bảng mới tạo đã có sẵn)
    $stmt = $pdo->prepare(
        "SELECT 1 FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = 'slug' AND NON_UNIQUE = 0 LIMIT 1"
    );
    $stmt->execute([DB_NAME, $table]);
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE `$table` ADD UNIQUE KEY `uq_{$table}_slug` (slug)");
    }
}

/* Biến tên bất kỳ thành slug (bản PHP của slugify() phía JS) */
function db_slugify($text)
{
    $nhom = [
        'a' => 'àáảãạăắằẳẵặâấầẩẫậÀÁẢÃẠĂẮẰẲẴẶÂẤẦẨẪẬ',
        'e' => 'èéẻẽẹêếềểễệÈÉẺẼẸÊẾỀỂỄỆ',
        'i' => 'ìíỉĩịÌÍỈĨỊ',
        'o' => 'òóỏõọôốồổỗộơớờởỡợÒÓỎÕỌÔỐỒỔỖỘƠỚỜỞỠỢ',
        'u' => 'ùúủũụưứừửữựÙÚỦŨỤƯỨỪỬỮỰ',
        'y' => 'ỳýỷỹỵỲÝỶỸỴ',
        'd' => 'đĐ',
    ];
    $thay = [];
    foreach ($nhom as $base => $chars) {
        foreach (preg_split('//u', $chars, -1, PREG_SPLIT_NO_EMPTY) as $ch) {
            $thay[$ch] = $base;
        }
    }
    $t = strtolower(strtr((string)$text, $thay));
    $t = preg_replace('/[^a-z0-9]+/', '-', $t);
    $t = trim($t, '-');
    return $t !== '' ? $t : 'muc';
}

/* Tìm slug chưa bị dùng trong bảng (thêm đuôi -2, -3 khi trùng) */
function db_unique_slug(PDO $pdo, $table, $base)
{
    $goc = db_slugify($base);
    $slug = $goc;
    $i = 2;
    $stmt = $pdo->prepare("SELECT 1 FROM `$table` WHERE slug = ? LIMIT 1");
    while (true) {
        $stmt->execute([$slug]);
        if (!$stmt->fetch()) {
            return $slug;
        }
        $slug = $goc . '-' . ($i++);
    }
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
        'id' => (isset($data['id']) && is_numeric($data['id'])) ? (int)$data['id'] : 0,
        'slug' => strval($data['slug'] ?? (isset($data['id']) && !is_numeric($data['id']) ? $data['id'] : '')),
        'ten' => trim(strval($data['ten'] ?? '')),
        'gia' => strval($data['gia'] ?? ''),
        'giaCu' => strval($data['giaCu'] ?? ''),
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
        'id' => (isset($data['id']) && is_numeric($data['id'])) ? (int)$data['id'] : 0,
        'slug' => strval($data['slug'] ?? (isset($data['id']) && !is_numeric($data['id']) ? $data['id'] : '')),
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
        'id' => (int)$row['id'],
        'slug' => $row['slug'] ?? '',
        'ten' => $row['ten'],
        'gia' => $row['gia'],
        'giaCu' => $row['gia_cu'] ?? '',
        'anh' => $row['anh'],
        'anhPhu' => is_array($anhPhu) ? $anhPhu : [],
        'nhan' => $row['nhan'],
        'danhMuc' => $row['danh_muc'],
        'noiBat' => (bool)$row['noi_bat'],
        'macDinh' => (bool)$row['mac_dinh'],
        'createdAt' => $row['created_at'] ?? '',
        'updatedAt' => $row['updated_at'] ?? '',
        'moTa' => $row['mo_ta'] ?? '',
        'thongSo' => is_array($thongSo) ? $thongSo : [],
        'noiDung' => $row['noi_dung'] ?? '',
    ];
}

function article_to_array($row)
{
    $tags = json_decode($row['tags'] ?: '[]', true);
    return [
        'id' => (int)$row['id'],
        'slug' => $row['slug'] ?? '',
        'tieuDe' => $row['tieu_de'],
        'chuyenMuc' => $row['chuyen_muc'],
        'ngay' => $row['ngay'] ?? '',
        'anh' => $row['anh'],
        'tomTat' => $row['tom_tat'] ?? '',
        'tags' => is_array($tags) ? $tags : [],
        'macDinh' => (bool)$row['mac_dinh'],
        'createdAt' => $row['created_at'] ?? '',
        'updatedAt' => $row['updated_at'] ?? '',
        'noiDung' => $row['noi_dung'] ?? '',
    ];
}

function insert_product(PDO $pdo, $sp, $order)
{
    $slug = db_unique_slug($pdo, 'products', ($sp['slug'] ?? '') !== '' ? $sp['slug'] : $sp['ten']);
    $stmt = $pdo->prepare(
        "INSERT INTO products
            (slug, ten, gia, gia_cu, anh, anh_phu, nhan, danh_muc, noi_bat, mac_dinh, mo_ta, thong_so, noi_dung, sort_order)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        $slug, $sp['ten'], $sp['gia'], $sp['giaCu'] ?? '', $sp['anh'],
        json_encode($sp['anhPhu'], JSON_UNESCAPED_UNICODE),
        $sp['nhan'], $sp['danhMuc'],
        $sp['noiBat'] ? 1 : 0, $sp['macDinh'] ? 1 : 0,
        $sp['moTa'],
        json_encode($sp['thongSo'], JSON_UNESCAPED_UNICODE),
        $sp['noiDung'], $order,
    ]);
    return (int)$pdo->lastInsertId();
}

function insert_article(PDO $pdo, $bv, $order)
{
    $slug = db_unique_slug($pdo, 'articles', ($bv['slug'] ?? '') !== '' ? $bv['slug'] : $bv['tieuDe']);
    $stmt = $pdo->prepare(
        "INSERT INTO articles
            (slug, tieu_de, chuyen_muc, ngay, anh, tom_tat, tags, mac_dinh, noi_dung, sort_order)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        $slug, $bv['tieuDe'], $bv['chuyenMuc'],
        $bv['ngay'] !== '' ? $bv['ngay'] : null,
        $bv['anh'], $bv['tomTat'],
        json_encode($bv['tags'], JSON_UNESCAPED_UNICODE),
        $bv['macDinh'] ? 1 : 0,
        $bv['noiDung'], $order,
    ]);
    return (int)$pdo->lastInsertId();
}

/* Tìm theo khoá chính số (dùng cho thao tác ghi sau khi thêm/sửa).
   fetch_product/fetch_article bên dưới nhận cả id số lẫn slug
   (slug được ưu tiên để URL chi tiết cũ không bao giờ đổi nghĩa);
   $uuTienKhoaChinh=true thì số được hiểu là khoá chính trước. */
function fetch_product_pk(PDO $pdo, $id)
{
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([(int)$id]);
    $row = $stmt->fetch();
    return $row ? product_to_array($row) : null;
}

function fetch_product(PDO $pdo, $key, $uuTienKhoaChinh = false)
{
    $key = strval($key);
    if ($uuTienKhoaChinh && $key !== '' && ctype_digit($key)) {
        return fetch_product_pk($pdo, (int)$key);
    }
    $stmt = $pdo->prepare("SELECT * FROM products WHERE slug = ?");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    if ($row) {
        return product_to_array($row);
    }
    return ($key !== '' && ctype_digit($key)) ? fetch_product_pk($pdo, (int)$key) : null;
}

function fetch_article_pk(PDO $pdo, $id)
{
    $stmt = $pdo->prepare("SELECT * FROM articles WHERE id = ?");
    $stmt->execute([(int)$id]);
    $row = $stmt->fetch();
    return $row ? article_to_array($row) : null;
}

function fetch_article(PDO $pdo, $key, $uuTienKhoaChinh = false)
{
    $key = strval($key);
    if ($uuTienKhoaChinh && $key !== '' && ctype_digit($key)) {
        return fetch_article_pk($pdo, (int)$key);
    }
    $stmt = $pdo->prepare("SELECT * FROM articles WHERE slug = ?");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    if ($row) {
        return article_to_array($row);
    }
    return ($key !== '' && ctype_digit($key)) ? fetch_article_pk($pdo, (int)$key) : null;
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
