<?php
// Chỉ dùng để include: mở thẳng file này trên trình duyệt thì báo 404
if (realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) { http_response_code(404); exit; }
/* =========================================================
   SEO DÙNG CHUNG: <title>, meta description, canonical,
   Open Graph (Facebook/Zalo), Twitter card, JSON-LD.
   Gọi seo_head([...]) trong <head> của mỗi trang.
   ========================================================= */

const SEO_TEN_SITE = 'Inox Việt Đức';
const SEO_ANH_MAC_DINH = '/assets/images/anh1.webp';

function seo_e($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/* Gốc website, vd https://cokhivietduc.vn */
function seo_goc()
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host = preg_replace('/[^a-zA-Z0-9.\-:]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
    return ($https ? 'https' : 'http') . '://' . $host;
}

/* Đổi đường dẫn tương đối ('../assets/x', '/x', 'x.php') thành URL tuyệt đối */
function seo_url($duongDan)
{
    $d = trim((string)$duongDan);
    if ($d === '' || preg_match('#^https?://#i', $d)) {
        return $d;
    }
    if (strpos($d, '../') === 0) {
        return seo_goc() . '/' . substr($d, 3);
    }
    if ($d[0] === '/') {
        return seo_goc() . $d;
    }
    return seo_goc() . '/' . $d;
}

/* Cắt văn bản (bỏ thẻ HTML) làm meta description ~160 ký tự */
function seo_mo_ta($text, $toiDa = 160)
{
    $t = html_entity_decode(strip_tags(str_replace(['<br>', '</p>', '</li>', '</h2>', '</h3>'], ' ', (string)$text)), ENT_QUOTES, 'UTF-8');
    $t = trim(preg_replace('/\s+/u', ' ', preg_replace('/^##\s*/m', '', $t)));
    if (mb_strlen($t) <= $toiDa) {
        return $t;
    }
    $cat = mb_substr($t, 0, $toiDa - 1);
    $viTri = mb_strrpos($cat, ' ');
    return rtrim($viTri > $toiDa * 0.6 ? mb_substr($cat, 0, $viTri) : $cat, " ,.;:-") . '…';
}

/* In các thẻ SEO trong <head>.
   $o: title, description, path (đường dẫn canonical, vd 'sanpham.php'),
       image, type ('website'|'article'|'product'), noindex (bool), jsonld (mảng) */
function seo_head(array $o)
{
    $tieuDe = trim((string)($o['title'] ?? ''));
    $tieuDeDayDu = $tieuDe === '' ? SEO_TEN_SITE
        : (mb_stripos($tieuDe, SEO_TEN_SITE) === false ? $tieuDe . ' - ' . SEO_TEN_SITE : $tieuDe);
    $moTa = seo_mo_ta($o['description'] ?? '');
    $canonical = isset($o['path']) ? seo_url($o['path']) : '';
    $anh = seo_url($o['image'] ?? SEO_ANH_MAC_DINH);
    $loai = $o['type'] ?? 'website';

    echo '<title>' . seo_e($tieuDeDayDu) . "</title>\n";
    if ($moTa !== '') {
        echo '<meta name="description" content="' . seo_e($moTa) . "\">\n";
    }
    echo '<meta name="robots" content="' . (!empty($o['noindex']) ? 'noindex, follow' : 'index, follow, max-image-preview:large') . "\">\n";
    if ($canonical !== '' && empty($o['noindex'])) {
        echo '<link rel="canonical" href="' . seo_e($canonical) . "\">\n";
    }
    echo '<meta property="og:site_name" content="' . seo_e(SEO_TEN_SITE) . "\">\n";
    echo '<meta property="og:locale" content="vi_VN">' . "\n";
    echo '<meta property="og:type" content="' . seo_e($loai === 'article' ? 'article' : 'website') . "\">\n";
    echo '<meta property="og:title" content="' . seo_e($tieuDe !== '' ? $tieuDe : SEO_TEN_SITE) . "\">\n";
    if ($moTa !== '') {
        echo '<meta property="og:description" content="' . seo_e($moTa) . "\">\n";
    }
    if ($canonical !== '') {
        echo '<meta property="og:url" content="' . seo_e($canonical) . "\">\n";
    }
    if ($anh !== '') {
        echo '<meta property="og:image" content="' . seo_e($anh) . "\">\n";
        echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
    }
    // Biểu tượng trên thanh tab: tạm để trống (chưa có icon mới).
    // Khi có icon, đặt file vào assets/images/ rồi thay "data:," bằng đường dẫn file, vd /assets/images/favicon.png
    echo '<link rel="icon" href="data:,">' . "\n";
    foreach ((array)($o['jsonld'] ?? []) as $ld) {
        echo '<script type="application/ld+json">'
            . json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP)
            . "</script>\n";
    }
}

/* Thông tin doanh nghiệp (LocalBusiness) — hiển thị trên Google */
function seo_ld_doanh_nghiep()
{
    return [
        '@context' => 'https://schema.org',
        '@type' => 'LocalBusiness',
        'name' => 'Cơ Khí Inox Việt Đức',
        'url' => seo_goc() . '/',
        'logo' => seo_url('/assets/images/logo.png'),
        'image' => seo_url(SEO_ANH_MAC_DINH),
        'telephone' => '+84938524622',
        'email' => 'hoangphuc666666@gmail.com',
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => '51/5 đường Phạm Văn Sáng, Tổ 12, Ấp 2, Xã Bà Điểm',
            'addressLocality' => 'TP Hồ Chí Minh',
            'addressCountry' => 'VN',
        ],
    ];
}

function seo_ld_breadcrumb(array $muc)
{
    $ds = [];
    $i = 1;
    foreach ($muc as $ten => $duongDan) {
        $ds[] = ['@type' => 'ListItem', 'position' => $i++, 'name' => $ten, 'item' => seo_url($duongDan)];
    }
    return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $ds];
}

/* Bản PHP của D.textSangHTML (site-data.js): văn bản thường -> <p>/<h2>,
   nội dung HTML (Quill) thì lọc an toàn rồi giữ nguyên. */
function van_ban_sang_html($text)
{
    $raw = trim((string)$text);
    if ($raw === '') {
        return '';
    }
    if (preg_match('/<\/?[a-z][\s\S]*>/i', $raw)) {
        return function_exists('loc_html') ? loc_html($raw) : strip_tags($raw, '<p><br><b><strong><i><em><u><h2><h3><ul><ol><li><a><img>');
    }
    $ra = [];
    foreach (preg_split('/\n\s*\n/', $raw) as $khoi) {
        $khoi = trim($khoi);
        if ($khoi === '') {
            continue;
        }
        if (strpos($khoi, '## ') === 0) {
            $dong = explode("\n", substr($khoi, 3));
            $tieuDe = trim(array_shift($dong));
            $conLai = trim(implode("\n", $dong));
            $ra[] = '<h2>' . seo_e($tieuDe) . '</h2>' . ($conLai !== '' ? '<p>' . nl2br(seo_e($conLai), false) . '</p>' : '');
        } else {
            $ra[] = '<p>' . nl2br(seo_e($khoi), false) . '</p>';
        }
    }
    return implode("\n", $ra);
}

function seo_ngay($iso)
{
    return preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string)$iso, $m) ? $m[3] . '/' . $m[2] . '/' . $m[1] : (string)$iso;
}

/* Giá dạng "300.000 đ" -> 300000 (cho JSON-LD); không có số thì null */
function seo_gia_so($gia)
{
    $so = preg_replace('/\D/', '', (string)$gia);
    return $so !== '' && (int)$so > 0 ? (int)$so : null;
}
