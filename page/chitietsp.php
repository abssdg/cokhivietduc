<?php require_once __DIR__ . '/../includes/url.php'; url_chuyen_huong_cu(); ?>
<?php
require_once __DIR__ . '/../includes/form-lien-he.php';
require_once __DIR__ . '/../includes/seo.php';
$guiNhanLoi = lh_xu_ly('nhanh');

/* Lấy sản phẩm phía server để Google đọc được nội dung thật
   (JS site-render.js vẫn điền lại như cũ khi trang chạy). */
$sp = null;
$dsBV = [];
$khongThay = false;
try {
    require_once __DIR__ . '/../lib/db.php';
    $pdoTrang = db_pdo(true);
    $idSP = trim(tham_so($_GET, 'id'));
    if ($idSP !== '') {
        $sp = fetch_product($pdoTrang, $idSP);
        $khongThay = $sp === null;
    } else {
        $ds = all_products($pdoTrang, true);
        foreach ($ds as $x) {
            if (!empty($x['macDinh'])) { $sp = $x; break; }
        }
        if (!$sp && $ds) { $sp = fetch_product_pk($pdoTrang, $ds[0]['id']); }
        elseif ($sp) { $sp = fetch_product_pk($pdoTrang, $sp['id']); }
    }
    $dsBV = array_slice(all_articles($pdoTrang, true), 0, 2);
} catch (Throwable $e) {
    error_log('chitietsp: ' . $e->getMessage());
    http_response_code(503);
}
// Mỗi sản phẩm chỉ có một địa chỉ: vào bằng id số thì chuyển sang slug
if ($sp && $sp['slug'] !== '' && ($_GET['id'] ?? $sp['slug']) !== $sp['slug']
    && $_SERVER['REQUEST_METHOD'] === 'GET') {
    url_chuyen_301(url_san_pham($sp));
}
if ($khongThay) {
    http_response_code(404);
}

$tenSP = $sp ? $sp['ten'] : ($khongThay ? 'Không tìm thấy sản phẩm' : 'Chi tiết sản phẩm');
$moTaSP = $sp ? ($sp['moTa'] !== '' ? $sp['moTa'] : ($sp['noiDung'] !== '' ? $sp['noiDung'] : $sp['ten'])) : '';
// Cột ảnh nhỏ: ảnh chính đứng đầu, rồi tới ảnh phụ
$anhPhuSP = $sp ? array_values(array_unique(array_merge([$sp['anh']], $sp['anhPhu']))) : [];
$thongSoSP = $sp && $sp['thongSo'] ? $sp['thongSo'] : ['Liên hệ để biết thông số chi tiết của sản phẩm này.'];
$duongDanSP = $sp ? url_san_pham($sp) : '/san-pham';

$ldSP = [];
if ($sp) {
    $ldSP[] = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $sp['ten'],
        'image' => array_values(array_map('seo_url', array_unique(array_merge([$sp['anh']], $sp['anhPhu'])))),
        'description' => seo_mo_ta($moTaSP, 300),
        'category' => $sp['danhMuc'],
        'brand' => ['@type' => 'Brand', 'name' => SEO_TEN_SITE],
        'offers' => seo_gia_so($sp['gia']) ? [
            '@type' => 'Offer',
            'price' => seo_gia_so($sp['gia']),
            'priceCurrency' => 'VND',
            'availability' => 'https://schema.org/InStock',
            'url' => seo_url($duongDanSP),
        ] : null,
    ]);
    $ldSP[] = seo_ld_breadcrumb([
        'Trang chủ' => '/',
        'Sản phẩm' => '/san-pham',
        $sp['danhMuc'] => url_danh_muc($sp['danhMuc']),
        $sp['ten'] => $duongDanSP,
    ]);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php seo_head([
        'title' => $tenSP,
        'description' => $moTaSP,
        'path' => $duongDanSP,
        'image' => $sp ? $sp['anh'] : null,
        'type' => 'product',
        'noindex' => !$sp,
        'jsonld' => $ldSP,
    ]); ?>
    <link rel="stylesheet" href="/assets/css/colors.css">
    <link rel="stylesheet" href="/assets/css/menu.css?v=2">
    <link rel="stylesheet" href="/assets/css/footer.css">
    <link rel="stylesheet" href="/assets/css/product-detail.css?v=4">
    <link rel="stylesheet" href="/assets/css/animation.css">

    <script src="/assets/js/url.js?v=1" defer></script>
<script src="/assets/js/router.js?v=5" defer></script>
    <script src="/assets/js/scroll-reveal.js" defer></script>
    <script src="/assets/js/back-to-top.js" defer></script>
    <script src="/assets/js/contact-float.js?v=4" defer></script> 
    <script src="/assets/js/category-menu.js?v=27" defer></script>
    <script src="/assets/js/active-menu.js?v=2" defer></script>
        <script src="/assets/js/site-data.js?v=16" defer></script>
    <script src="/assets/js/site-render.js?v=22" defer></script>
    <script src="/assets/js/product-detail.js" defer></script>
    <script src="/assets/js/mobile-bar.js?v=10" defer></script>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container">

    <!-- PRODUCT TOP (render từ server; JS điền lại khi chạy) -->
    <section class="product-top">

        <div class="product-gallery">
            <div class="thumbnail-list">
                <?php foreach ($anhPhuSP as $i => $anh): ?>
                <img<?= $i === 0 ? ' class="active"' : '' ?> src="<?= seo_e(url_anh($anh)) ?>" alt="<?= seo_e($tenSP) ?>" loading="lazy" decoding="async">
                <?php endforeach; ?>
            </div>
            <div class="main-image">
                <?php if ($sp): ?>
                <img src="<?= seo_e(url_anh($sp['anh'])) ?>" alt="<?= seo_e($tenSP) ?>">
                <?php endif; ?>
            </div>
        </div>

        <div class="product-info">
            <h1><?= seo_e($tenSP) ?></h1>

            <p class="product-description"><?= seo_e($sp ? seo_mo_ta($moTaSP, 300) : ($khongThay ? 'Sản phẩm này không còn hoặc đường dẫn không đúng.' : '')) ?></p>

            <div class="product-price">
                <?= seo_e($sp ? ($sp['gia'] !== '' ? $sp['gia'] : 'Liên hệ đặt hàng') : '') ?>
                <?php if ($sp && $sp['giaCu'] !== ''): ?> <span class="gia-cu"><?= seo_e($sp['giaCu']) ?></span><?php endif; ?>
            </div>

            <div class="consultation">
                <h3>Đăng ký nhận thông tin tư vấn</h3>
                <form method="post" action="">
                    <div class="form-row">
                        <input type="text" name="name" placeholder="Họ và tên*" aria-label="Họ và tên" required>
                        <input type="tel" name="phone" placeholder="Số điện thoại*" aria-label="Số điện thoại" pattern="[0-9 +.\-]{9,15}" required>
                    </div>
                    <input type="hidden" name="dichVu" value="<?= seo_e($sp ? 'Tư vấn: ' . $sp['ten'] : '') ?>">
                    <textarea name="message" placeholder="Nội dung" aria-label="Nội dung"></textarea>
                    <?php lh_truong_an(); ?>
                    <button type="submit">Gửi thông tin nhận tư vấn</button>
                </form>
                <?php if ($guiNhanLoi !== ''): ?>
                <p class="form-thanh-bao"><?= seo_e($guiNhanLoi) ?></p>
                <?php endif; ?>
            </div>
        </div>

    </section>

    <section class="product-bottom">

        <div class="product-details">

            <p class="intro-text"><?= seo_e($sp ? seo_mo_ta($moTaSP, 400) : '') ?></p>

            <div class="detail-heading" id="detailToggle" role="button" tabindex="0"
                aria-expanded="true" aria-controls="detailBody">
                <span>Nội dung chính</span>
                <img src="/assets/icons/arrow-up-icon.png" alt="">
            </div>
        <div class="detail-collapse" id="detailBody">
          <div class="detail-collapse__inner">
            <div class="detail-content">
                <h3>Thông số</h3>
                <ul>
                    <?php foreach ($thongSoSP as $dong): ?>
                    <li><?= seo_e($dong) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="product-extra-image">
                <img src="<?= seo_e($sp ? url_anh($sp['anhPhu'][1] ?? $sp['anh']) : '/assets/images/anh3.webp') ?>" alt="<?= seo_e($tenSP) ?>" loading="lazy" decoding="async">
                <div class="product-more">
                    <?= $sp ? url_noi_dung(van_ban_sang_html($sp['noiDung'] !== '' ? $sp['noiDung'] : $sp['moTa'])) : '' ?>
                </div>

                <a href="#" class="more-toggle" aria-expanded="false">
                    <span class="more-text">Xem thêm bài viết</span>
                    <span class="more-icon"></span>
                </a>
            </div>
              </div>
            </div>
        </div>

        <aside class="related-news">
            <h2>Tin tức nổi bật</h2>
            <?php foreach ($dsBV as $b): ?>
            <article class="news-card"><a href="<?= url_bai_viet($b) ?>">
                <img src="<?= seo_e(url_anh($b['anh'])) ?>" alt="<?= seo_e($b['tieuDe']) ?>" loading="lazy" decoding="async">
                <span class="news-date"><?= seo_e(seo_ngay($b['ngay'])) ?></span>
                <h3><?= seo_e($b['tieuDe']) ?></h3>
            </a></article>
            <?php endforeach; ?>
        </aside>

    </section>

</div>

    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>