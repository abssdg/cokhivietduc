<?php require_once __DIR__ . '/../includes/url.php'; url_chuyen_huong_cu(); ?>
<?php
require_once __DIR__ . '/../includes/seo.php';

/* Lấy bài viết phía server để Google đọc được nội dung thật
   (JS site-render.js vẫn điền lại như cũ khi trang chạy). */
$bv = null;
$dsBV = [];
$khongThay = false;
try {
    require_once __DIR__ . '/../lib/db.php';
    $pdoTrang = db_pdo(true);
    $dsBV = all_articles($pdoTrang, true);
    $idBV = trim(tham_so($_GET, 'id', tham_so($_GET, 'bai')));
    if ($idBV !== '') {
        $bv = fetch_article($pdoTrang, $idBV);
        $khongThay = $bv === null;
    } else {
        $chon = null;
        foreach ($dsBV as $x) {
            if (!empty($x['macDinh'])) { $chon = $x; break; }
        }
        $chon = $chon ?: ($dsBV[0] ?? null);
        $bv = $chon ? fetch_article_pk($pdoTrang, $chon['id']) : null;
    }
} catch (Throwable $e) {
    error_log('chitietbaiviet: ' . $e->getMessage());
    http_response_code(503);
}
// Mỗi bài chỉ có một địa chỉ: vào bằng id số thì chuyển sang slug
if ($bv && $bv['slug'] !== '' && ($_GET['id'] ?? $bv['slug']) !== $bv['slug']
    && $_SERVER['REQUEST_METHOD'] === 'GET') {
    url_chuyen_301(url_bai_viet($bv));
}
if ($khongThay) {
    http_response_code(404);
}

$tieuDeBV = $bv ? $bv['tieuDe'] : ($khongThay ? 'Không tìm thấy bài viết' : 'Tin tức');
$moTaBV = $bv ? ($bv['tomTat'] !== '' ? $bv['tomTat'] : $bv['noiDung']) : '';
$duongDanBV = $bv ? url_bai_viet($bv) : '/tin-tuc';
$noiDungBV = $bv ? url_noi_dung(van_ban_sang_html($bv['noiDung'])) : '';
if ($bv && $noiDungBV === '') {
    $noiDungBV = '<p>' . seo_e($bv['tomTat']) . '</p>';
}
$soPhutDoc = $bv ? max(1, (int)round(count(preg_split('/\s+/u', trim(strip_tags($bv['noiDung'])), -1, PREG_SPLIT_NO_EMPTY)) / 200)) : 1;

// Bài trước (cũ hơn) / bài sau (mới hơn) theo thứ tự danh sách, giống JS
$viTriBV = -1;
foreach ($dsBV as $i => $x) {
    if ($bv && (int)$x['id'] === (int)$bv['id']) { $viTriBV = $i; break; }
}
$baiCuHon = $viTriBV >= 0 ? ($dsBV[$viTriBV + 1] ?? null) : null;
$baiMoiHon = $viTriBV > 0 ? ($dsBV[$viTriBV - 1] ?? null) : null;
$baiKhac = array_values(array_filter($dsBV, function ($x) use ($bv) { return !$bv || (int)$x['id'] !== (int)$bv['id']; }));
usort($baiKhac, function ($a, $b) { return (int)!empty($b['noiBat']) - (int)!empty($a['noiBat']); });
$baiKhac = array_slice($baiKhac, 0, 2);

$ldBV = [];
if ($bv) {
    $ldBV[] = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'BlogPosting',
        'headline' => mb_substr($bv['tieuDe'], 0, 110),
        'description' => seo_mo_ta($moTaBV),
        'image' => $bv['anh'] ? [seo_url($bv['anh'])] : null,
        'datePublished' => $bv['ngay'] ?: null,
        'dateModified' => $bv['updatedAt'] ? date('c', strtotime($bv['updatedAt'])) : null,
        'mainEntityOfPage' => seo_url($duongDanBV),
        'author' => ['@type' => 'Organization', 'name' => 'Cơ Khí Việt Đức'],
        'publisher' => [
            '@type' => 'Organization',
            'name' => SEO_TEN_SITE,
            'logo' => ['@type' => 'ImageObject', 'url' => seo_url('/assets/images/logo.png')],
        ],
        'keywords' => $bv['tags'] ? implode(', ', $bv['tags']) : null,
    ]);
    $ldBV[] = seo_ld_breadcrumb([
        'Trang chủ' => '/',
        'Tin tức' => '/tin-tuc',
        $bv['tieuDe'] => $duongDanBV,
    ]);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php seo_head([
        'title' => $tieuDeBV,
        'description' => $moTaBV,
        'path' => $duongDanBV,
        'image' => $bv ? $bv['anh'] : null,
        'type' => 'article',
        'noindex' => !$bv,
        'jsonld' => $ldBV,
    ]); ?>
    <link rel="stylesheet" href="/assets/css/colors.css">
    <link rel="stylesheet" href="/assets/css/trangchu.css?v=19">
    <link rel="stylesheet" href="/assets/css/menu.css?v=2">
    <link rel="stylesheet" href="/assets/css/footer.css">
    <link rel="stylesheet" href="/assets/css/article-page.css?v=7">
    <link rel="stylesheet" href="/assets/css/responsive.css?v=4">   <!-- luôn để cuối cùng -->

    <script src="/assets/js/url.js?v=1" defer></script>
<script src="/assets/js/router.js?v=5" defer></script>
    <script src="/assets/js/category-menu.js?v=27" defer></script>
    <script src="/assets/js/mobile-bar.js?v=10" defer></script>
    <script src="/assets/js/back-to-top.js" defer></script>
    <script src="/assets/js/contact-float.js?v=4" defer></script>
        <script src="/assets/js/site-data.js?v=16" defer></script>
    <script src="/assets/js/site-render.js?v=21" defer></script>
    <script src="/assets/js/article-page.js" defer></script>
    <script src="/assets/js/active-menu.js?v=2" defer></script>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <main class="ar">
        <div class="container">
            <nav class="ar-breadcrumb" aria-label="Breadcrumb">
                <a href="/">Trang chủ</a>
                <span>/</span>
                <a href="/tin-tuc">Tin tức</a>
                <span>/</span>
                <span><?= seo_e($tieuDeBV) ?></span>
            </nav>

            <div class="ar-layout">

                <!-- ================= BÀI VIẾT (render từ server) ================= -->
                <article class="ar-main">
                    <header class="ar-head">
                        <a href="/tin-tuc" class="ar-cat"><?= seo_e($bv ? $bv['chuyenMuc'] : 'Tin tức') ?></a>
                        <h1><?= seo_e($tieuDeBV) ?></h1>
                        <p class="ar-meta">
                            <time<?= $bv && $bv['ngay'] ? ' datetime="' . seo_e($bv['ngay']) . '"' : '' ?>><?= seo_e($bv ? seo_ngay($bv['ngay']) : '') ?></time>
                            <span>Cơ Khí Việt Đức</span>
                            <span><?= $soPhutDoc ?> phút đọc</span>
                        </p>
                    </header>

                    <?php if ($bv && $bv['anh']): ?>
                    <figure class="ar-hero">
                        <img src="<?= seo_e(url_anh($bv['anh'])) ?>" alt="<?= seo_e($tieuDeBV) ?>">
                    </figure>
                    <?php endif; ?>

                    <div class="ar-body">
                        <?= $bv ? $noiDungBV : '<p>' . ($khongThay ? 'Bài viết này không còn hoặc đường dẫn không đúng. <a href="/tin-tuc">Xem các bài viết khác</a>.' : '') . '</p>' ?>
                    </div>

                    <footer class="ar-foot">
                        <div class="ar-tags">
                            <?php foreach (($bv['tags'] ?? []) as $t): ?>
                            <a href="/tin-tuc"><?= seo_e($t) ?></a>
                            <?php endforeach; ?>
                        </div>
                        <div class="ar-share">
                            <span>Chia sẻ</span>
                            <a href="#" target="_blank" rel="noopener" data-share-fb>Facebook</a>
                            <button type="button" data-copy-link>Sao chép liên kết</button>
                        </div>
                    </footer>

                    <nav class="ar-pn" aria-label="Bài viết khác">
                        <a href="<?= $baiCuHon ? url_bai_viet($baiCuHon) : '#' ?>" class="ar-prev"<?= $baiCuHon ? '' : ' style="display:none"' ?>>
                            <small>Bài trước</small>
                            <strong><?= seo_e($baiCuHon['tieuDe'] ?? '') ?></strong>
                        </a>
                        <a href="<?= $baiMoiHon ? url_bai_viet($baiMoiHon) : '#' ?>" class="ar-next"<?= $baiMoiHon ? '' : ' style="display:none"' ?>>
                            <small>Bài sau</small>
                            <strong><?= seo_e($baiMoiHon['tieuDe'] ?? '') ?></strong>
                        </a>
                    </nav>
                </article>

                <!-- ================= SIDEBAR ================= -->
                <aside class="ar-side">

                    <section class="ar-box">
                        <h2>Tin tức nổi bật</h2>
                        <?php foreach ($baiKhac as $b): ?>
                        <a href="<?= url_bai_viet($b) ?>" class="ar-related">
                            <img src="<?= seo_e(url_anh($b['anh'])) ?>" alt="" loading="lazy" decoding="async">
                            <div>
                                <time<?= $b['ngay'] ? ' datetime="' . seo_e($b['ngay']) . '"' : '' ?>><?= seo_e(seo_ngay($b['ngay'])) ?></time>
                                <h3><?= seo_e($b['tieuDe']) ?></h3>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </section>

                    <section class="ar-cta">
                        <strong>Cần tư vấn cột cờ inox?</strong>
                        <p>Gọi ngay hoặc để lại thông tin, chúng tôi báo giá miễn phí.</p>
                        <a href="tel:0938524622" class="ar-cta-call">0938 524 622</a>
                        <a href="/lien-he" class="ar-cta-form">Để lại thông tin</a>
                    </section>

                </aside>

            </div>
        </div>
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>