<?php
/* =========================================================
   BỘ ĐỊNH TUYẾN: nhận địa chỉ chuẩn SEO và nạp trang trong /page/
   (danh sách địa chỉ: includes/url.php).
   - Herd/Valet: tự đưa mọi địa chỉ không phải file thật về đây.
   - Apache: nhờ luật rewrite trong .htaccess.
   - PHP server thử nghiệm: php -S 127.0.0.1:8000 index.php
   ========================================================= */

$duongDan = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

// Với "php -S ... index.php": để máy chủ tự phục vụ file có thật
if (PHP_SAPI === 'cli-server' && $duongDan !== '/' && $duongDan !== '/index.php') {
    $that = __DIR__ . rawurldecode($duongDan);
    if (is_file($that) || is_file(rtrim($that, '/') . '/index.php')) {
        return false;
    }
}

require_once __DIR__ . '/includes/url.php';

$chuoiTruyVan = (string)($_SERVER['QUERY_STRING'] ?? '');
$duoi = $chuoiTruyVan !== '' ? '?' . $chuoiTruyVan : '';

// Thư mục /page/ cũ (trước có page/index.html): về trang chủ
if ($duongDan === '/page' || $duongDan === '/page/') {
    url_chuyen_301('/');
}

// Địa chỉ .html rất cũ (/page/sanpham.html...): chuyển 301 thẳng tới địa chỉ mới
if (preg_match('#^/page/([a-z]+)\.(?:html|php)$#', $duongDan, $m)
    && ($m[1] === 'admin' || $m[1] === 'index' || isset(TRANG_FILE[$m[1]]))) {
    if ($m[1] === 'admin') {
        url_chuyen_301('/admin/' . $duoi);
    }
    $q = [];
    parse_str($chuoiTruyVan, $q);
    url_chuyen_301($m[1] === 'index' ? '/' : url_tu_cu($m[1], $q));
}

if ($duongDan === '/index.php') {
    url_chuyen_301('/' . $duoi);
}
// Bỏ dấu / thừa ở cuối để mỗi trang chỉ có một địa chỉ
if ($duongDan !== '/' && substr($duongDan, -1) === '/') {
    url_chuyen_301('/' . trim($duongDan, '/') . $duoi);
}

$trang = array_search($duongDan, URL_TRANG, true);
if ($duongDan === '/') {
    $trang = 'trangchu';
}

if ($trang !== false) {
    require __DIR__ . '/page/' . TRANG_FILE[$trang] . '.php';
} elseif ($duongDan === '/san-pham-moi') {
    $_GET['moi'] = '1';
    require __DIR__ . '/page/products.php';
} elseif (preg_match('#^/san-pham/([A-Za-z0-9_-]+)$#', $duongDan, $m)) {
    $_GET['id'] = $m[1];
    require __DIR__ . '/page/product-detail.php';
} elseif (preg_match('#^/tin-tuc/([A-Za-z0-9_-]+)$#', $duongDan, $m)) {
    $_GET['id'] = $m[1];
    require __DIR__ . '/page/article-detail.php';
} elseif (preg_match('#^/danh-muc/([a-z0-9-]+)$#', $duongDan, $m)) {
    $tenDanhMuc = null;
    try {
        foreach (lay_danh_muc(db_pdo(true)) as $dm) {
            if ($dm['slug'] === $m[1] || db_slugify($dm['name']) === $m[1]) {
                $tenDanhMuc = (string)$dm['name'];
                break;
            }
        }
    } catch (Throwable $e) {
        error_log('danh-muc: ' . $e->getMessage());
        http_response_code(503);
        $tenDanhMuc = str_replace('-', ' ', $m[1]);
    }
    if ($tenDanhMuc === null) {
        require __DIR__ . '/page/404.php';
    } else {
        $_GET['cat'] = $tenDanhMuc;
        require __DIR__ . '/page/products.php';
    }
} elseif ($duongDan === '/sitemap.xml') {
    require __DIR__ . '/sitemap.php';
} else {
    require __DIR__ . '/page/404.php';
}
