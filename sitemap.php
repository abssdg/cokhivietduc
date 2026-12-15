<?php
/* Sitemap XML tự sinh từ DB: các trang tĩnh + mọi sản phẩm, bài viết,
   danh mục. Khai báo URL này trong Google Search Console. */
require_once __DIR__ . '/includes/url.php';
require_once __DIR__ . '/includes/seo.php';

if (parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) === '/sitemap.php') {
    url_chuyen_301('/sitemap.xml');
}

try {
    $pdo = db_pdo(true);
} catch (Throwable $e) {
    // 503 để công cụ tìm kiếm thử lại sau, giữ sitemap đã đọc lần trước
    http_response_code(503);
    header('Retry-After: 600');
    header('Content-Type: text/plain; charset=utf-8');
    exit('Sitemap tạm thời không khả dụng.');
}
$urls = [];
$them = function ($duongDan, $lastmod = null, $priority = '0.5') use (&$urls) {
    $urls[] = ['loc' => seo_url($duongDan), 'lastmod' => $lastmod, 'priority' => $priority];
};

$them('/', null, '1.0');
foreach (['/san-pham' => '0.9', '/san-pham-moi' => '0.7', '/tin-tuc' => '0.8', '/gioi-thieu' => '0.6',
          '/dich-vu' => '0.7', '/lien-he' => '0.6', '/huong-dan' => '0.4', '/chinh-sach' => '0.4'] as $trang => $p) {
    $them($trang, null, $p);
}
foreach (lay_danh_muc($pdo) as $dm) {
    $them(url_danh_muc($dm['name']), null, '0.7');
}
foreach (all_products($pdo, true) as $sp) {
    $them(url_san_pham($sp), $sp['updatedAt'] ? date('Y-m-d', strtotime($sp['updatedAt'])) : null, '0.8');
}
foreach (all_articles($pdo, true) as $bv) {
    $them(url_bai_viet($bv), $bv['updatedAt'] ? date('Y-m-d', strtotime($bv['updatedAt'])) : null, '0.6');
}

header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) {
    echo "  <url><loc>" . htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8') . "</loc>"
        . ($u['lastmod'] ? "<lastmod>{$u['lastmod']}</lastmod>" : '')
        . "<priority>{$u['priority']}</priority></url>\n";
}
echo "</urlset>\n";
