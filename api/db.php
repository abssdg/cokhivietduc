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

/* Phiên bản cấu trúc DB. MỖI KHI thêm bước migration (api/migrations.php)
   hãy tăng số này để lần request kế tiếp tự chạy. */
   const DB_SCHEMA_VERSION = '2026-12-16.1';

require_once __DIR__ . '/migrations.php';

/* Câu SELECT sản phẩm / bài viết kèm tên danh mục */
const SQL_SAN_PHAM = "SELECT p.*, c.name AS category_name
FROM Product p
JOIN Category c ON c.id = p.category_id";
const SQL_BAI_VIET = "SELECT a.*, c.name AS category_name
    FROM articles a
    JOIN article_categories c ON c.article_category_id = a.article_category_id";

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
        "SELECT COUNT(*) FROM rate_limits WHERE rate_key = ? AND created_at > (NOW() - INTERVAL ? SECOND)"
    );
    $stmt->execute([$khoa, (int)$giay]);
    return (int)$stmt->fetchColumn() >= $toiDa;
}

function gioi_han_ghi(PDO $pdo, $khoa)
{
    $pdo->prepare("INSERT INTO rate_limits (rate_key) VALUES (?)")->execute([$khoa]);
    // Dọn bản ghi cũ hơn 1 ngày (thỉnh thoảng)
    if (random_int(1, 50) === 1) {
        $pdo->exec("DELETE FROM rate_limits WHERE created_at < (NOW() - INTERVAL 1 DAY)");
    }
}

function gioi_han_xoa(PDO $pdo, $khoa)
{
    $pdo->prepare("DELETE FROM rate_limits WHERE rate_key = ?")->execute([$khoa]);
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

/* Số khách hàng đang ở trạng thái "Mới" (chưa liên hệ) và vài
   thông tin mới nhất — dùng cho chuông thông báo trên header. */
function khachhang_thong_bao($limit = 5)
{
    $pdo = db_pdo();
    $soMoi = (int)$pdo->query(
        "SELECT COUNT(*) FROM FeedBack WHERE status = 'new'"
    )->fetchColumn();

    $limit = max(1, min(20, (int)$limit));
    $stmt = $pdo->query(
        "SELECT id, code, fullname, phone_number, subject_name, note, created_at
        FROM FeedBack
         WHERE status = 'new'
         ORDER BY created_at DESC, id DESC
         LIMIT $limit"
    );

    return [
        'soMoi' => $soMoi,
        'items' => $stmt->fetchAll(),
    ];
}

/* Nội dung một liên hệ để hiển thị: "Dịch vụ — lời nhắn" */
function feedback_noi_dung(array $r)
{
    $chuDe = trim((string)($r['subject_name'] ?? ''));
    $ghiChu = trim((string)($r['note'] ?? ''));
    return trim($chuDe . (($chuDe !== '' && $ghiChu !== '') ? ' — ' : '') . $ghiChu);
}

/* Danh sách danh mục sản phẩm từ DB (đã sắp xếp theo sort_order).
   is_featured = 1 nếu danh mục được chọn vào mục
   "Dòng sản phẩm nổi bật" ở trang chủ. */
function lay_danh_muc(PDO $pdo)
{
    return $pdo->query(
        "SELECT id, name, slug, thumbnail, is_featured, sort_order
        FROM Category ORDER BY sort_order ASC, id ASC"
    )->fetchAll();
}

/* Danh sách banner trang chủ từ DB (đã sắp xếp theo sort_order).
   $viTri = 'slider' | 'side' để lọc từng nhóm; rỗng = lấy tất cả. */
function lay_banners(PDO $pdo, $viTri = '')
{
    $cot = "SELECT banner_id, title, image_url, link_url, position, sort_order FROM banners";
    if (in_array($viTri, BANNER_POSITIONS, true)) {
        $stmt = $pdo->prepare("$cot WHERE position = ? ORDER BY sort_order ASC, banner_id ASC");
        $stmt->execute([$viTri]);
        return $stmt->fetchAll();
    }
    return $pdo->query("$cot ORDER BY sort_order ASC, banner_id ASC")->fetchAll();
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

/* id danh mục sản phẩm theo tên; chưa có thì tạo (vd khi nhập dữ liệu
   từ file JSON có danh mục mới). Tên rỗng -> "Sản phẩm khác". */
function db_id_danh_muc_sp(PDO $pdo, $ten)
{
    $ten = trim((string)$ten);
    if ($ten === '') {
        $ten = 'Sản phẩm khác';
    }
    $stmt = $pdo->prepare("SELECT id FROM Category WHERE name = ?");
    $stmt->execute([$ten]);
    $id = $stmt->fetchColumn();
    if ($id) {
        return (int)$id;
    }
    $max = (int)$pdo->query("SELECT COALESCE(MAX(sort_order), 0) FROM Category")->fetchColumn();
    $pdo->prepare("INSERT INTO Category (name, slug, sort_order) VALUES (?, ?, ?)")
    ->execute([$ten, db_slug_rieng($pdo, 'Category', 'id', $ten), $max + 10]);
    return (int)$pdo->lastInsertId();
}

/* id chuyên mục bài viết theo tên; chưa có thì tạo. Rỗng -> "Tin tức". */
function db_id_chuyen_muc(PDO $pdo, $ten)
{
    $ten = trim((string)$ten);
    if ($ten === '') {
        $ten = 'Tin tức';
    }
    $stmt = $pdo->prepare("SELECT article_category_id FROM article_categories WHERE name = ?");
    $stmt->execute([$ten]);
    $id = $stmt->fetchColumn();
    if ($id) {
        return (int)$id;
    }
    $max = (int)$pdo->query("SELECT COALESCE(MAX(sort_order), 0) FROM article_categories")->fetchColumn();
    $pdo->prepare("INSERT INTO article_categories (name, slug, sort_order) VALUES (?, ?, ?)")
        ->execute([$ten, db_slug_rieng($pdo, 'article_categories', 'article_category_id', $ten), $max + 10]);
    return (int)$pdo->lastInsertId();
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
        // Ảnh dán dạng base64 được lưu thành file, DB chỉ giữ đường dẫn
        // DB chỉ lưu tên file ảnh (ảnh nằm trong uploads/)
        'anh' => db_ten_anh(strval($data['anh'] ?? '../assets/images/chup-hut-khoi.png'), strval($data['ten'] ??
        'san-pham')),
        'anhPhu' => array_values(array_filter(array_map(function ($a) use ($data) {
            return db_ten_anh($a, strval($data['ten'] ?? 'san-pham'));
        }, $anhPhu), 'strlen')),
        // Nhãn lưu dạng mã của cột SET: best_seller, new
        'nhan' => db_chuan_hoa_nhan($data['nhan'] ?? ''),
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
        'anh' => db_ten_anh(strval($data['anh'] ??
        '../assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc-chitiet.png'), strval($data['tieuDe'] ??
        'bai-viet')),
        'tomTat' => strval($data['tomTat'] ?? ''),
        'tags' => (isset($data['tags']) && is_array($data['tags']))
            ? array_map('strval', $data['tags']) : [],
        'macDinh' => !empty($data['macDinh']),
        'noiBat' => !empty($data['noiBat']),
        'noiDung' => loc_html(strval($data['noiDung'] ?? '')),
    ];
}

/* Ảnh phụ (bảng Galery) của nhiều sản phẩm: [product_id => [tên file...]] */
function db_anh_phu(PDO $pdo, ?array $ids = null)
{
    $sql = "SELECT product_id, thumbnail FROM Galery";
    if ($ids !== null) {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) {
            return [];
        }
        $sql .= " WHERE product_id IN (" . implode(',', array_fill(0, count($ids), '?')) . ")";
    }
    $stmt = $pdo->prepare($sql . " ORDER BY product_id, sort_order, id");
    $stmt->execute($ids ?? []);
    $ra = [];
    foreach ($stmt->fetchAll() as $r) {
        $ra[(int)$r['product_id']][] = $r['thumbnail'];
    }
    return $ra;
}

/* Ghi lại toàn bộ ảnh phụ của một sản phẩm theo đúng thứ tự */
function db_luu_anh_phu(PDO $pdo, $productId, array $dsAnh)
{
    $pdo->prepare("DELETE FROM Galery WHERE product_id = ?")->execute([(int)$productId]);
    $them = $pdo->prepare("INSERT INTO Galery (product_id, thumbnail, sort_order) VALUES (?, ?, ?)");
    foreach (array_values($dsAnh) as $i => $anh) {
        $them->execute([(int)$productId, (string)$anh, $i]);
    }
}

function product_to_array($row, array $anhPhu = [])
{
    $thongSo = json_decode($row['specifications'] ?: '[]', true);
    [$giaBan, $giaCu] = db_gia_hien_thi($row['price'], $row['discount']);
    return [
        'id' => (int)$row['id'],
        'ma' => (string)$row['code'],
        'slug' => $row['slug'],
        'ten' => $row['name'],
        // Giá lưu số đồng; hiển thị "10.000 đ", NULL = "Liên hệ"
        'gia' => $giaBan === null ? 'Liên hệ' : db_dinh_dang_gia($giaBan),
        'giaSo' => $giaBan,
        'giaCu' => $giaCu === null ? '' : db_dinh_dang_gia($giaCu),
        'anh' => db_url_anh($row['thumbnail']),
        'anhPhu' => array_map('db_url_anh', $anhPhu),
        'nhan' => db_nhan_hien_thi($row['labels']),
        'danhMuc' => $row['category_name'],
        'noiBat' => (bool)$row['is_featured'],
        'macDinh' => (bool)$row['is_default'],
        'createdAt' => $row['created_at'],
        'updatedAt' => $row['updated_at'],
        'moTa' => $row['short_description'],
        'thongSo' => is_array($thongSo) ? $thongSo : [],
        'noiDung' => $row['description'],
    ];
}

function article_to_array($row)
{
    $tags = json_decode($row['tags'] ?: '[]', true);
    return [
        'id' => (int)$row['article_id'],
        'ma' => (string)$row['article_code'],
        'slug' => $row['slug'],
        'tieuDe' => $row['title'],
        'chuyenMuc' => $row['category_name'],
        'ngay' => $row['published_date'] ?? substr((string)$row['updated_at'], 0, 10),
        'anh' => db_url_anh($row['image_url']),
        'tomTat' => $row['summary'],
        'tags' => is_array($tags) ? $tags : [],
        'macDinh' => (bool)$row['is_default'],
        'noiBat' => (bool)$row['is_featured'],
        'createdAt' => $row['created_at'],
        'updatedAt' => $row['updated_at'],
        'noiDung' => $row['content'],
    ];
}

function insert_product(PDO $pdo, $sp, $order)
{
    $slug = db_unique_slug($pdo, 'Product', ($sp['slug'] ?? '') !== '' ? $sp['slug'] : $sp['ten']);
    [$gia, $giam] = db_gia_luu(db_gia_so($sp['gia']), db_gia_so($sp['giaCu'] ?? ''));
    $stmt = $pdo->prepare(
        "INSERT INTO Product
        (category_id, slug, name, price, discount, thumbnail, labels,
             is_featured, is_default, short_description, specifications, description, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        db_id_danh_muc_sp($pdo, $sp['danhMuc']), $slug, $sp['ten'],
        $gia, $giam, $sp['anh'],
        $sp['nhan'],
        $sp['noiBat'] ? 1 : 0, $sp['macDinh'] ? 1 : 0,
        $sp['moTa'],
        json_encode($sp['thongSo'], JSON_UNESCAPED_UNICODE),
        $sp['noiDung'], $order,
    ]);
    $id = (int)$pdo->lastInsertId();
    db_gan_ma($pdo, 'Product', 'code', 'id', 'P', $id);
    db_luu_anh_phu($pdo, $id, $sp['anhPhu']);
    return $id;
}

function insert_article(PDO $pdo, $bv, $order)
{
    $slug = db_unique_slug($pdo, 'articles', ($bv['slug'] ?? '') !== '' ? $bv['slug'] : $bv['tieuDe']);
    $stmt = $pdo->prepare(
        "INSERT INTO articles
            (article_category_id, slug, title, published_date, image_url, summary, tags,
             is_default, is_featured, content, sort_order)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        db_id_chuyen_muc($pdo, $bv['chuyenMuc']), $slug, $bv['tieuDe'],
        $bv['ngay'] !== '' ? $bv['ngay'] : null,
        $bv['anh'], $bv['tomTat'],
        json_encode($bv['tags'], JSON_UNESCAPED_UNICODE),
        $bv['macDinh'] ? 1 : 0,
        !empty($bv['noiBat']) ? 1 : 0,
        $bv['noiDung'], $order,
    ]);
    $id = (int)$pdo->lastInsertId();
    db_gan_ma($pdo, 'articles', 'article_code', 'article_id', 'A', $id);
    return $id;
}

/* Tìm theo khoá chính số (dùng cho thao tác ghi sau khi thêm/sửa).
   fetch_product/fetch_article bên dưới nhận cả id số lẫn slug
   (slug được ưu tiên để URL chi tiết cũ không bao giờ đổi nghĩa);
   $uuTienKhoaChinh=true thì số được hiểu là khoá chính trước. */
function fetch_product_pk(PDO $pdo, $id)
{
    $stmt = $pdo->prepare(SQL_SAN_PHAM . " WHERE p.id = ?");
    $stmt->execute([(int)$id]);
    $row = $stmt->fetch();
    return $row ? product_to_array($row, db_anh_phu($pdo, [(int)$id])[(int)$id] ?? []) : null;
}

function fetch_product(PDO $pdo, $key, $uuTienKhoaChinh = false)
{
    $key = strval($key);
    if ($uuTienKhoaChinh && $key !== '' && ctype_digit($key)) {
        return fetch_product_pk($pdo, (int)$key);
    }
    $stmt = $pdo->prepare(SQL_SAN_PHAM . " WHERE p.slug = ? OR p.code = ?");
    $stmt->execute([$key, strtoupper($key)]);
    $row = $stmt->fetch();
    if ($row) {
        return product_to_array($row, db_anh_phu($pdo, [(int)$row['id']])[(int)$row['id']] ?? []);
    }
    return ($key !== '' && ctype_digit($key)) ? fetch_product_pk($pdo, (int)$key) : null;
}

function fetch_article_pk(PDO $pdo, $id)
{
    $stmt = $pdo->prepare(SQL_BAI_VIET . " WHERE a.article_id = ?");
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
    $stmt = $pdo->prepare(SQL_BAI_VIET . " WHERE a.slug = ? OR a.article_code = ?");
    $stmt->execute([$key, strtoupper($key)]);
    $row = $stmt->fetch();
    if ($row) {
        return article_to_array($row);
    }
    return ($key !== '' && ctype_digit($key)) ? fetch_article_pk($pdo, (int)$key) : null;
}

function all_products(PDO $pdo, $lite = false)
{
    $rows = $pdo->query(SQL_SAN_PHAM . " ORDER BY p.sort_order ASC, p.created_at ASC, p.id ASC")
        ->fetchAll();
        $anhPhu = db_anh_phu($pdo);
        $list = array_map(function ($row) use ($anhPhu) {
            return product_to_array($row, $anhPhu[(int)$row['id']] ?? []);
        }, $rows);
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
    $rows = $pdo->query(SQL_BAI_VIET . " ORDER BY a.sort_order ASC, a.created_at ASC, a.article_id ASC")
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
    $found = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'seeded'")->fetch();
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