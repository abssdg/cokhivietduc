<?php
// Chỉ dùng để include: mở thẳng file này trên trình duyệt thì báo 404
if (realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) { http_response_code(404); exit; }
/* =========================================================
   ĐỊA CHỈ CHUẨN SEO — mọi nơi sinh link đều dùng file này
   (bản phía trình duyệt: assets/js/url.js). Bộ định tuyến nằm
   ở index.php.
     /                        Trang chủ
     /san-pham                Tất cả sản phẩm (?q= tìm kiếm)
     /san-pham-moi            Sản phẩm mới
     /san-pham/{slug}         Chi tiết sản phẩm
     /danh-muc/{slug}         Sản phẩm theo danh mục
     /tin-tuc, /tin-tuc/{slug}
     /gioi-thieu /dich-vu /lien-he /huong-dan /chinh-sach
   ========================================================= */

require_once __DIR__ . '/../lib/db.php';

/* Khoá trang (dùng trong địa chỉ cũ) -> tên file trong /page/ */
const TRANG_FILE = [
    'trangchu' => 'home',
    'sanpham' => 'products',
    'chitietsp' => 'product-detail',
    'tintuc' => 'news',
    'chitietbaiviet' => 'article-detail',
    'gioithieu' => 'about',
    'dichvu' => 'services',
    'lienhe' => 'contact',
    'huongdan' => 'guide',
    'chinhsach' => 'policy',
];

const URL_TRANG = [
    'trangchu' => '/',
    'index' => '/',
    'sanpham' => '/san-pham',
    'tintuc' => '/tin-tuc',
    'gioithieu' => '/gioi-thieu',
    'dichvu' => '/dich-vu',
    'lienhe' => '/lien-he',
    'huongdan' => '/huong-dan',
    'chinhsach' => '/chinh-sach',
];

function url_san_pham(array $sp)
{
    return '/san-pham/' . rawurlencode($sp['slug'] !== '' ? $sp['slug'] : (string)$sp['id']);
}

function url_bai_viet(array $bv)
{
    return '/tin-tuc/' . rawurlencode($bv['slug'] !== '' ? $bv['slug'] : (string)$bv['id']);
}

function url_danh_muc($ten)
{
    return '/danh-muc/' . db_slugify($ten);
}

/* Đường dẫn ảnh tương đối cũ (../assets/...) -> tuyệt đối */
function url_anh($duongDan)
{
    return preg_replace('#^(\.\./|\./)?assets/#', '/assets/', (string)$duongDan);
}

/* Địa chỉ kiểu cũ (tên trang + tham số) -> địa chỉ mới */
function url_tu_cu($trang, array $q = [], $neo = '')
{
    $chuoi = function ($k) use ($q) {
        return isset($q[$k]) && is_string($q[$k]) ? trim($q[$k]) : '';
    };
    if ($trang === 'chitietsp') {
        $duongDan = $chuoi('id') !== '' ? '/san-pham/' . rawurlencode($chuoi('id')) : '/san-pham';
        unset($q['id']);
    } elseif ($trang === 'chitietbaiviet') {
        $id = $chuoi('id') !== '' ? $chuoi('id') : $chuoi('bai');
        $duongDan = $id !== '' ? '/tin-tuc/' . rawurlencode($id) : '/tin-tuc';
        unset($q['id'], $q['bai']);
    } elseif ($trang === 'sanpham' && $chuoi('moi') !== '') {
        $duongDan = '/san-pham-moi';
        unset($q['moi']);
    } elseif ($trang === 'sanpham' && $chuoi('cat') !== '' && $chuoi('q') === ''
        && strpos($chuoi('cat'), ',') === false) {
        $duongDan = url_danh_muc($chuoi('cat'));
        unset($q['cat'], $q['ten']);
    } else {
        $duongDan = URL_TRANG[$trang] ?? '/';
    }
    $thamSo = http_build_query($q, '', '&', PHP_QUERY_RFC3986);
    return $duongDan . ($thamSo !== '' ? '?' . $thamSo : '') . $neo;
}

/* Link do admin nhập / nằm trong nội dung đã lưu (vd "sanpham.php?cat=…") */
function url_lien_ket($lienKet)
{
    $lienKet = (string)$lienKet;
    $mau = '#^(?:\.\./page/|/page/|page/|\./)?(' . implode('|', array_keys(URL_TRANG))
        . '|chitietsp|chitietbaiviet)\.(?:php|html)(?:\?([^\#]*))?(\#.*)?$#';
    if (preg_match($mau, $lienKet, $m)) {
        parse_str($m[2] ?? '', $q);
        return url_tu_cu($m[1], $q, $m[3] ?? '');
    }
    return url_anh($lienKet);
}

/* Sửa link/ảnh tương đối trong HTML nội dung bài viết, sản phẩm */
function url_noi_dung($html)
{
    return preg_replace_callback('#\b(href|src)="([^"]*)"#i', function ($m) {
        $goc = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
        $moi = url_lien_ket($goc);
        return $moi === $goc ? $m[0] : $m[1] . '="' . htmlspecialchars($moi, ENT_QUOTES, 'UTF-8') . '"';
    }, (string)$html);
}

function url_chuyen_301($dich)
{
    header('Location: ' . $dich, true, 301);
    exit;
}

/* Gọi đầu mỗi trang trong /page/: ai vào địa chỉ cũ /page/*.php thì
   chuyển hẳn (301) sang địa chỉ mới. */
function url_chuyen_huong_cu()
{
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
        return;
    }
    $duongDan = (string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if (preg_match('#^/page/([a-z-]+)\.php$#', $duongDan, $m)) {
        url_chuyen_301(url_tu_cu(array_search($m[1], TRANG_FILE, true) ?: $m[1], $_GET));
    }
}
