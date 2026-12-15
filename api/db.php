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

// Thông số thật đặt trong api/config.php (không đưa lên git, xem
// api/config.example.php). Thiếu file thì dùng mặc định XAMPP bên dưới.
if (is_file(__DIR__ . '/config.php')) {
    require __DIR__ . '/config.php';
}
defined('DB_HOST') || define('DB_HOST', '127.0.0.1');
defined('DB_PORT') || define('DB_PORT', 3306);
defined('DB_NAME') || define('DB_NAME', 'cokhivietduc');
defined('DB_USER') || define('DB_USER', 'root');
defined('DB_PASS') || define('DB_PASS', '');

/* Phiên bản cấu trúc DB. MỖI KHI sửa db_create_tables() (thêm bảng,
   thêm cột, migrate...) hãy tăng số này để lần request kế tiếp tự
   chạy lại phần tạo bảng/migrate. */
const DB_SCHEMA_VERSION = '2026-12-15.2';

/* Đọc một tham số GET/POST dạng chuỗi. Ai gửi mảng (vd ?cat[]=x) thì
   coi như không gửi, tránh cảnh báo "Array to string conversion". */
function tham_so(array $nguon, $khoa, $macDinh = '')
{
    $v = $nguon[$khoa] ?? null;
    return is_string($v) || is_int($v) ? (string)$v : (string)$macDinh;
}

function json_out($data, $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/* Trả JSON công khai (danh sách sản phẩm/bài viết/danh mục) có ETag:
   trình duyệt gửi lại If-None-Match, dữ liệu không đổi thì trả 304
   rỗng thay vì tải lại toàn bộ. */
function json_out_public($data)
{
    $json = json_encode($data, JSON_UNESCAPED_UNICODE);
    $etag = '"' . md5($json) . '"';
    header('Cache-Control: public, max-age=0, must-revalidate');
    header('ETag: ' . $etag);
    $ifNone = trim((string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
    if ($ifNone !== '' && $ifNone === $etag) {
        http_response_code(304);
        exit;
    }
    header('Content-Type: application/json; charset=utf-8');
    echo $json;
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
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') == 443);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
    kiem_tra_nguon_yeu_cau();
    bat_buoc_doi_mat_khau();
}

/* Còn dùng mật khẩu mặc định (admin123) thì chỉ được vào trang Cài đặt
   để đổi mật khẩu; mọi trang/API quản trị khác bị chặn cho tới khi đổi. */
function bat_buoc_doi_mat_khau()
{
    if (empty($_SESSION['admin_id']) || empty($_SESSION['phai_doi_mk'])) {
        return;
    }
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $choPhep = [
        '/api/change-password.php', '/api/logout.php', '/api/me.php',
        '/api/login.php', '/admin/settings/index.php',
    ];
    if (in_array($script, $choPhep, true)) {
        return;
    }
    if (strpos($script, '/api/') === 0) {
        json_out(['error' => 'Bạn cần đổi mật khẩu mặc định trước (mục Cài đặt).'], 403);
    }
    header('Location: /admin/settings/?doimk=1');
    exit;
}

/* Giới hạn số lần thao tác theo khoá (vd 'login:IP') trong một khoảng
   thời gian — dùng cho chống dò mật khẩu và chống spam form. */
function gioi_han_vuot(PDO $pdo, $khoa, $toiDa, $giay)
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM rate_limits WHERE khoa = ? AND at > (NOW() - INTERVAL ? SECOND)"
    );
    $stmt->execute([$khoa, (int)$giay]);
    return (int)$stmt->fetchColumn() >= $toiDa;
}

function gioi_han_ghi(PDO $pdo, $khoa)
{
    $pdo->prepare("INSERT INTO rate_limits (khoa) VALUES (?)")->execute([$khoa]);
    // Dọn bản ghi cũ hơn 1 ngày (thỉnh thoảng)
    if (random_int(1, 50) === 1) {
        $pdo->exec("DELETE FROM rate_limits WHERE at < (NOW() - INTERVAL 1 DAY)");
    }
}

function gioi_han_xoa(PDO $pdo, $khoa)
{
    $pdo->prepare("DELETE FROM rate_limits WHERE khoa = ?")->execute([$khoa]);
}

function ip_khach()
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

/* Lọc HTML nội dung (từ Quill) trước khi lưu: chỉ giữ thẻ/thuộc tính
   an toàn, bỏ script/iframe lạ/on*=, link javascript:... */
function loc_html($html)
{
    $html = (string)$html;
    if (trim($html) === '' || !preg_match('/<[a-z!\/]/i', $html)) {
        return $html; // văn bản thường: JS tự escape khi hiển thị
    }
    $theChoPhep = ['p','br','strong','b','em','i','u','s','strike','del','h1','h2','h3','h4','h5','h6',
        'ul','ol','li','a','img','blockquote','pre','code','span','sub','sup','table','thead','tbody',
        'tfoot','tr','td','th','caption','figure','figcaption','hr','div','iframe'];
    $theXoaHan = ['script','style','object','embed','form','input','button','textarea','select',
        'option','link','meta','base','svg','math','frame','frameset','applet','template','noscript'];
    $thuocTinh = ['href','src','alt','title','class','target','rel','width','height','colspan',
        'rowspan','style','allowfullscreen','frameborder','loading'];

    if (!class_exists('DOMDocument')) {
        return strip_tags($html, '<' . implode('><', array_diff($theChoPhep, ['iframe'])) . '>');
    }
    $doc = new DOMDocument();
    $cu = libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div>' . $html . '</div>',
        LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($cu);

    $goc = null;
    foreach ($doc->childNodes as $n) {
        if ($n instanceof DOMElement) { $goc = $n; break; }
    }
    if (!$goc) {
        return '';
    }

    $loc = function (DOMNode $node) use (&$loc, $theChoPhep, $theXoaHan, $thuocTinh) {
        foreach (iterator_to_array($node->childNodes) as $con) {
            if ($con instanceof DOMComment) { $node->removeChild($con); continue; }
            if (!($con instanceof DOMElement)) { continue; }
            $ten = strtolower($con->nodeName);
            if (in_array($ten, $theXoaHan, true)) { $node->removeChild($con); continue; }
            if ($ten === 'iframe') {
                $src = $con->getAttribute('src');
                if (!preg_match('#^https://(www\.)?(youtube\.com|youtube-nocookie\.com)/embed/#i', $src)) {
                    $node->removeChild($con); continue;
                }
            }
            $loc($con);
            if (!in_array($ten, $theChoPhep, true)) {
                // Thẻ lạ: bỏ thẻ, giữ nội dung bên trong
                while ($con->firstChild) { $node->insertBefore($con->firstChild, $con); }
                $node->removeChild($con);
                continue;
            }
            foreach (iterator_to_array($con->attributes) as $attr) {
                $an = strtolower($attr->nodeName);
                $giaTri = trim($attr->nodeValue);
                // Quill dùng <li data-list="..."> để phân biệt chấm đầu dòng,
                // đánh số và checklist: giữ lại đúng các giá trị này.
                if ($an === 'data-list' && $ten === 'li'
                    && in_array($giaTri, ['bullet', 'ordered', 'checked', 'unchecked'], true)) {
                    continue;
                }
                $bo = !in_array($an, $thuocTinh, true)
                    || (($an === 'href' || $an === 'src') && !url_an_toan($giaTri))
                    || ($an === 'style' && preg_match('/expression|javascript|url\s*\(|@import|behavior/i', $giaTri));
                if ($bo) { $con->removeAttribute($attr->nodeName); }
            }
            if ($ten === 'a' && strtolower($con->getAttribute('target')) === '_blank') {
                $con->setAttribute('rel', 'noopener noreferrer');
            }
        }
    };
    $loc($goc);

    $ra = '';
    foreach ($goc->childNodes as $con) {
        $ra .= $doc->saveHTML($con);
    }
    return $ra;
}

/* Chống CSRF: mọi yêu cầu ghi (POST/PUT/DELETE...) vào khu quản trị
   phải đến từ chính website này (so Origin, hoặc Referer nếu thiếu
   Origin, với Host hiện tại). Trang ngoài gửi form/fetch sẽ bị chặn. */
function kiem_tra_nguon_yeu_cau()
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
        return;
    }
    $nguon = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    $p = $nguon !== '' ? parse_url($nguon) : false;
    $hostNguon = ($p && !empty($p['host']))
        ? strtolower($p['host'] . (isset($p['port']) ? ':' . $p['port'] : ''))
        : '';
    if ($host === '' || $hostNguon !== $host) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Yêu cầu bị chặn: không đến từ website này.';
        exit;
    }
}

/* URL an toàn cho link/ảnh do admin nhập: chỉ nhận http(s)://,
   đường dẫn tuyệt đối (/...) hoặc tương đối không có scheme.
   Chặn javascript:, data:, vbscript:... kể cả khi chèn tab/xuống dòng. */
function url_an_toan($url)
{
    $url = (string)$url;
    if ($url === '') {
        return true;
    }
    if (strlen($url) > 500 || preg_match('/[\x00-\x1f\x7f]/', $url)) {
        return false;
    }
    if (preg_match('#^https?://#i', $url)) {
        return true;
    }
    $dau = substr($url, 0, strcspn($url, '/?#'));
    return strpos($dau, ':') === false;
}

function require_admin()
{
    admin_session();
    if (empty($_SESSION['admin_id'])) {
        json_out(['error' => 'Bạn chưa đăng nhập.'], 401);
    }
}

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
        $phienBan = $pdo->query("SELECT `v` FROM meta WHERE `k` = 'schema_version'")->fetchColumn();
    } catch (Throwable $e) {
        $phienBan = false; // chưa có bảng meta
    }
    if ((string)$phienBan !== DB_SCHEMA_VERSION) {
        db_create_tables($pdo);
        db_seed_if_needed($pdo);
        db_migrate_webp($pdo);
        $pdo->prepare(
            "INSERT INTO meta (`k`, `v`) VALUES ('schema_version', ?)
             ON DUPLICATE KEY UPDATE `v` = VALUES(`v`)"
        )->execute([DB_SCHEMA_VERSION]);
    }

    return $pdo;
}

/* Số khách hàng đang ở trạng thái "Mới" (chưa liên hệ) và vài
   thông tin mới nhất — dùng cho chuông thông báo trên header. */
function khachhang_thong_bao($limit = 5)
{
    $pdo = db_pdo();
    $soMoi = (int)$pdo->query(
        "SELECT COUNT(*) FROM khachHang WHERE trangThai = 'Mới'"
    )->fetchColumn();

    $limit = max(1, min(20, (int)$limit));
    $stmt = $pdo->query(
        "SELECT id, ten, sdt, noi_dung, created_at
         FROM khachHang
         WHERE trangThai = 'Mới'
         ORDER BY created_at DESC, id DESC
         LIMIT $limit"
    );

    return [
        'soMoi' => $soMoi,
        'items' => $stmt->fetchAll(),
    ];
}

/* Danh sách danh mục sản phẩm từ DB (đã sắp xếp theo sort_order).
   noi_bat = 1 nếu danh mục được chọn vào mục
   "Dòng sản phẩm nổi bật" ở trang chủ. */
function lay_danh_muc(PDO $pdo)
{
    return $pdo->query(
        "SELECT id, ten, anh, noi_bat, sort_order FROM product_categories ORDER BY sort_order ASC, id ASC"
    )->fetchAll();
}

/* Danh sách banner trang chủ từ DB (đã sắp xếp theo sort_order).
   $viTri = 'slider' | 'side' để lọc từng nhóm; rỗng = lấy tất cả. */
function lay_banners(PDO $pdo, $viTri = '')
{
    if ($viTri === 'slider' || $viTri === 'side') {
        $stmt = $pdo->prepare(
            "SELECT id, tieu_de, url, lien_ket, vi_tri, sort_order
             FROM site_banners WHERE vi_tri = ? ORDER BY sort_order ASC, id ASC"
        );
        $stmt->execute([$viTri]);
        return $stmt->fetchAll();
    }
    return $pdo->query(
        "SELECT id, tieu_de, url, lien_ket, vi_tri, sort_order FROM site_banners ORDER BY sort_order ASC, id ASC"
    )->fetchAll();
}

/* Tạo bản .webp cho ảnh PNG/JPG (nếu chưa có) bằng GD. Chỉ giữ bản webp
   khi nó nhẹ hơn rõ rệt; ảnh gốc luôn được giữ lại. Trả về true nếu có
   bản .webp dùng được. */
function db_tao_webp($duongDan)
{
    $webp = preg_replace('/\.(png|jpe?g)$/i', '.webp', $duongDan);
    if ($webp === $duongDan) {
        return false;
    }
    if (is_file($webp)) {
        return true;
    }
    if (!function_exists('imagewebp') || filesize($duongDan) < 20 * 1024) {
        return false; // ảnh nhỏ: đổi định dạng không đáng
    }
    $laPng = preg_match('/\.png$/i', $duongDan);
    if (!$laPng && function_exists('exif_read_data')
        && (int)((@exif_read_data($duongDan))['Orientation'] ?? 1) !== 1) {
        return false; // ảnh có cờ xoay EXIF: giữ JPG để trình duyệt tự xoay đúng
    }
    $anh = @($laPng ? imagecreatefrompng($duongDan) : imagecreatefromjpeg($duongDan));
    if (!$anh) {
        return false;
    }
    if ($laPng) {
        imagepalettetotruecolor($anh);
        imagealphablending($anh, true);
        imagesavealpha($anh, true);
    }
    // Ảnh quá lớn (ảnh chụp điện thoại) thu về tối đa 1600px như khi tải lên
    $w = imagesx($anh);
    $h = imagesy($anh);
    if (max($w, $h) > 1600) {
        $tile = 1600 / max($w, $h);
        $nho = imagescale($anh, (int)round($w * $tile), (int)round($h * $tile), IMG_BICUBIC);
        if ($nho) {
            $anh = $nho;
        }
    }
    $ok = @imagewebp($anh, $webp, 85);
    if (!$ok || !is_file($webp) || filesize($webp) > filesize($duongDan) * 0.8) {
        @unlink($webp);
        return false;
    }
    return true;
}

/* Ảnh PNG/JPG lớn trong assets/images và uploads: tạo bản .webp nhẹ hơn
   rồi đổi đường dẫn đã lưu trong DB sang .webp. Chạy một lần khi đổi
   DB_SCHEMA_VERSION; file gốc vẫn giữ lại. */
function db_migrate_webp(PDO $pdo)
{
    $goc = dirname(__DIR__);
    $doi = [];
    foreach (['assets/images', 'uploads'] as $thuMuc) {
        foreach (glob($goc . '/' . $thuMuc . '/*.{png,jpg,jpeg,PNG,JPG,JPEG}', GLOB_BRACE) ?: [] as $f) {
            if (db_tao_webp($f)) {
                $ten = basename($f);
                $doi[$thuMuc . '/' . $ten] = $thuMuc . '/' . preg_replace('/\.(png|jpe?g)$/i', '.webp', $ten);
            }
        }
    }
    if (!$doi) {
        return;
    }
    $cot = [
        'products' => ['anh', 'anh_phu', 'noi_dung'],
        'articles' => ['anh', 'noi_dung'],
        'product_categories' => ['anh'],
        'site_banners' => ['url'],
    ];
    foreach ($cot as $bang => $dsCot) {
        foreach ($dsCot as $c) {
            $stmt = $pdo->prepare("UPDATE `$bang` SET `$c` = REPLACE(`$c`, ?, ?) WHERE `$c` LIKE ?");
            foreach ($doi as $cu => $moi) {
                $stmt->execute([$cu, $moi, '%' . $cu . '%']);
            }
        }
    }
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
            noi_bat TINYINT(1) NOT NULL DEFAULT 0,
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
        "CREATE TABLE IF NOT EXISTS rate_limits (
            id INT AUTO_INCREMENT PRIMARY KEY,
            khoa VARCHAR(100) NOT NULL,
            at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_khoa_at (khoa, at)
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

    // Danh mục sản phẩm (quản lí ở trang /admin/categories/)
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS product_categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ten VARCHAR(100) NOT NULL UNIQUE,
            noi_bat TINYINT(1) NOT NULL DEFAULT 0,
            sort_order INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci"
    );
    // Bảng trống thì nạp các danh mục mặc định hiện tại
    $soDanhMuc = (int)$pdo->query("SELECT COUNT(*) FROM product_categories")->fetchColumn();
    if ($soDanhMuc === 0) {
        $macDinh = [
            'Cột cờ inox', 'Bể tách mỡ', 'Thùng rác inox', 'Bàn inox', 'Bồn rửa inox',
            'Kệ inox', 'Tủ inox', 'Xe đẩy inox', 'Hố ga inox', 'Nắp hố ga',
            'Phễu thu sàn', 'Chụp hút khói', 'Bếp công nghiệp',
            'Gia công theo yêu cầu', 'Phụ kiện inox', 'Sản phẩm khác',
        ];
        $stmtThem = $pdo->prepare(
            "INSERT INTO product_categories (ten, sort_order) VALUES (?, ?)"
        );
        foreach ($macDinh as $i => $tenMuc) {
            $stmtThem->execute([$tenMuc, ($i + 1) * 10]);
        }
    }
    // DB cũ chưa có cột anh: bổ sung ảnh đại diện danh mục
    $colsCat = $pdo->query("SHOW COLUMNS FROM product_categories LIKE 'anh'")->fetch();
    if (!$colsCat) {
        $pdo->exec("ALTER TABLE product_categories ADD COLUMN anh VARCHAR(500) NOT NULL DEFAULT '' AFTER ten");
    }
    // DB cũ chưa có cột noi_bat: bổ sung danh mục nổi bật (trang chủ)
    $colsCatNb = $pdo->query("SHOW COLUMNS FROM product_categories LIKE 'noi_bat'")->fetch();
    if (!$colsCatNb) {
        $pdo->exec("ALTER TABLE product_categories ADD COLUMN noi_bat TINYINT(1) NOT NULL DEFAULT 0 AFTER anh");
    }

    // DB cũ (tạo từ bản trước) chưa có cột gia_cu: bổ sung nếu thiếu
    $cols = $pdo->query("SHOW COLUMNS FROM products LIKE 'gia_cu'")->fetch();
    if (!$cols) {
        $pdo->exec("ALTER TABLE products ADD COLUMN gia_cu VARCHAR(100) NOT NULL DEFAULT '' AFTER gia");
    }

    // DB cũ chưa có cột noi_bat cho bài viết (nổi bật): bổ sung nếu thiếu
    $colsBv = $pdo->query("SHOW COLUMNS FROM articles LIKE 'noi_bat'")->fetch();
    if (!$colsBv) {
        $pdo->exec("ALTER TABLE articles ADD COLUMN noi_bat TINYINT(1) NOT NULL DEFAULT 0 AFTER mac_dinh");
    }

    // Banner trang chủ gồm 2 nhóm riêng, không dùng chung ảnh:
    // 'slider' = ảnh trong slider lớn, 'side' = 3 banner ở cột phải.
    // Quản lí ở /admin/banner/.
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS site_banners (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tieu_de VARCHAR(150) NOT NULL DEFAULT '',
            url VARCHAR(500) NOT NULL DEFAULT '',
            lien_ket VARCHAR(500) NOT NULL DEFAULT '',
            vi_tri VARCHAR(20) NOT NULL DEFAULT 'slider',
            sort_order INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci"
    );
    // DB cũ chưa có cột vi_tri: bổ sung, đồng thời tách các banner cũ
    // thành 2 nhóm — banner đầu vào slider, các banner còn lại vào
    // nhóm bên phải — để mỗi ảnh chỉ xuất hiện ở một vị trí.
    $colsBn = $pdo->query("SHOW COLUMNS FROM site_banners LIKE 'vi_tri'")->fetch();
    if (!$colsBn) {
        $pdo->exec("ALTER TABLE site_banners ADD COLUMN vi_tri VARCHAR(20) NOT NULL DEFAULT 'slider' AFTER lien_ket");
        $idsCu = $pdo->query(
            "SELECT id FROM site_banners ORDER BY sort_order ASC, id ASC"
        )->fetchAll(PDO::FETCH_COLUMN);
        $stmtPhanNhom = $pdo->prepare("UPDATE site_banners SET vi_tri = ? WHERE id = ?");
        foreach ($idsCu as $idxBn => $idBn) {
            $stmtPhanNhom->execute([$idxBn === 0 ? 'slider' : 'side', (int)$idBn]);
        }
    }
    $soBanner = (int)$pdo->query("SELECT COUNT(*) FROM site_banners")->fetchColumn();
    if ($soBanner === 0) {
        $stmtBanner = $pdo->prepare(
            "INSERT INTO site_banners (tieu_de, url, vi_tri, sort_order) VALUES (?, ?, ?, ?)"
        );
        $macDinhBanner = [
            ['Banner 1', '/assets/images/anh1.webp', 'slider', 10],
            ['Banner 2', '/assets/images/anh2.webp', 'side', 20],
            ['Banner 3', '/assets/images/anh3.webp', 'side', 30],
            ['Banner 4', '/assets/images/anh4.webp', 'side', 40],
        ];
        foreach ($macDinhBanner as $bnMacDinh) {
            $stmtBanner->execute($bnMacDinh);
        }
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
        'moTa' => loc_html(strval($data['moTa'] ?? '')),
        'thongSo' => array_map('strval', $ts),
        'noiDung' => loc_html(strval($data['noiDung'] ?? '')),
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
        'noiBat' => !empty($data['noiBat']),
        'noiDung' => loc_html(strval($data['noiDung'] ?? '')),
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
        'noiBat' => (bool)($row['noi_bat'] ?? 0),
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
            (slug, tieu_de, chuyen_muc, ngay, anh, tom_tat, tags, mac_dinh, noi_bat, noi_dung, sort_order)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        $slug, $bv['tieuDe'], $bv['chuyenMuc'],
        $bv['ngay'] !== '' ? $bv['ngay'] : null,
        $bv['anh'], $bv['tomTat'],
        json_encode($bv['tags'], JSON_UNESCAPED_UNICODE),
        $bv['macDinh'] ? 1 : 0,
        !empty($bv['noiBat']) ? 1 : 0,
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
