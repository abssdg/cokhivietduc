<?php require_once __DIR__ . '/../includes/url.php'; url_chuyen_huong_cu(); ?>
<?php require_once __DIR__ . '/../includes/seo.php'; ?>
<?php
require_once __DIR__ . '/../includes/form-lien-he.php';
$guiNhanLoi = lh_xu_ly('nhanh');
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <?php seo_head(['title' => 'Cơ Khí Inox Việt Đức – Sản xuất & gia công inox theo yêu cầu tại TP.HCM', 'description' => 'Xưởng Cơ Khí Inox Việt Đức sản xuất cột cờ inox, bể tách mỡ, bàn, tủ, kệ, thùng rác, hố ga inox và gia công inox theo yêu cầu tại TP.HCM. Giá tại xưởng, bảo hành dài hạn, giao hàng toàn quốc.', 'path' => '/', 'jsonld' => [seo_ld_doanh_nghiep(), ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => SEO_TEN_SITE, 'url' => seo_goc() . '/', 'potentialAction' => ['@type' => 'SearchAction', 'target' => seo_url('/san-pham') . '?q={search_term_string}', 'query-input' => 'required name=search_term_string']]]]); ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="/assets/css/colors.css">
    <link rel="stylesheet" href="/assets/css/trangchu.css?v=20">
    <link rel="stylesheet" href="/assets/css/menu.css?v=2">
    <link rel="stylesheet" href="/assets/css/footer.css">
    <link rel="stylesheet" href="/assets/css/about.css?v=2">
    <link rel="stylesheet" href="/assets/css/animation.css">
    <link rel="stylesheet" href="/assets/css/responsive.css?v=5">
    <link rel="stylesheet" href="/assets/css/slider.css">
    <script src="/assets/js/url.js?v=1" defer></script>
    <script src="/assets/js/router.js?v=5" defer></script>
    <script src="/assets/js/scroll-reveal.js" defer></script>
    <script src="/assets/js/contact-float.js?v=4" defer></script>
    <script src="/assets/js/back-to-top.js" defer></script>
    <script src="/assets/js/category-menu.js?v=27" defer></script>
    <script src="/assets/js/mobile-bar.js?v=10" defer></script>
    <script src="/assets/js/active-menu.js?v=2" defer></script>
    <script src="/assets/js/site-data.js?v=19" defer></script>
    <script src="/assets/js/site-render.js" defer></script>
    <script src="/assets/js/slider.js" defer></script>
</head>

<body>

    <?php include __DIR__ . '/../includes/header.php'; ?>
    <h1
        style="position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);border:0">
        Cơ Khí Inox Việt Đức – sản xuất và gia công inox theo yêu cầu</h1>

    <!-- 1. BANNER: lấy từ DB (quản lí ở /admin/banner/) -->
    <?php
require_once __DIR__ . '/../lib/db.php';
// Hai nhóm banner tách riêng trong DB, không dùng chung ảnh:
//  - $bannersSlider: ảnh trong slider lớn
//  - $bannersSide: 3 banner tiếp theo ở cột phải
$bannersSlider = [];
$bannersSide = [];
try {
    $pdoBanner = db_pdo(true); // dùng chung kết nối chuẩn: tự chạy migration nếu DB chưa nâng cấp
    $bannersSlider = lay_banners($pdoBanner, 'slider');
    $bannersSide = lay_banners($pdoBanner, 'side');
} catch (Throwable $e) {
    $bannersSlider = [];
    $bannersSide = [];
}
if (!$bannersSlider && !$bannersSide) {
    $bannersSlider = [
        ['title' => 'Banner 1', 'image_url' => '/assets/images/anh1.webp', 'link_url' => ''],
    ];
    $bannersSide = [
        ['title' => 'Banner 2', 'image_url' => '/assets/images/anh2.webp', 'link_url' => ''],
        ['title' => 'Banner 3', 'image_url' => '/assets/images/anh3.webp', 'link_url' => ''],
        ['title' => 'Banner 4', 'image_url' => '/assets/images/anh4.webp', 'link_url' => ''],
    ];
}
?>
    <div class="container banner">
        <div class="anh lon" data-slider>
            <?php foreach ($bannersSlider as $bn): ?>
            <?php if (!empty($bn['link_url'])): ?>
            <a href="<?= htmlspecialchars(url_lien_ket($bn['link_url'])) ?>"><img
                    src="<?= htmlspecialchars(db_url_anh($bn['image_url'])) ?>"
                    alt="<?= htmlspecialchars((string)$bn['title']) ?>"></a>
            <?php else: ?>
            <img src="<?= htmlspecialchars(db_url_anh($bn['image_url'])) ?>"
                alt="<?= htmlspecialchars((string)$bn['title']) ?>">
            <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php if ($bannersSide): ?>
        <div class="side">
            <?php foreach (array_slice($bannersSide, 0, 3) as $bn): ?>
            <div class="anh nho"><?php if (!empty($bn['link_url'])): ?><a
                    href="<?= htmlspecialchars(url_lien_ket($bn['link_url'])) ?>"><img
                        src="<?= htmlspecialchars(db_url_anh($bn['image_url'])) ?>"
                        alt="<?= htmlspecialchars((string)$bn['title']) ?>"></a><?php else: ?><img
                    src="<?= htmlspecialchars(db_url_anh($bn['image_url'])) ?>"
                    alt="<?= htmlspecialchars((string)$bn['title']) ?>"><?php endif; ?></div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- 2. DANH MỤC (icon) -->
    <section>
        <div class="container">
            <!-- Danh mục icon: tự điền từ DB bởi site-render.js -->
            <div class="dm"></div>
        </div>
    </section>

    <!-- 3. SẢN PHẨM BÁN CHẠY -->
    <section>
        <div class="container">
            <p class="tag">FEATURED PRODUCTS</p>
            <h2>Sản phẩm bán chạy</h2>
            <!-- Sản phẩm nổi bật: tự điền từ dữ liệu bởi site-render.js -->
            <div class="sp" id="spBanChay"></div>
    </section>

    <!-- 4. TIÊU CHUẨN DOANH NGHIỆP -->
    <section>
        <div class="container">
            <div class="tc">
                <div>
                    <p class="tag">OUR CRIRERIA</p>
                    <h2>Tiêu chuẩn doanh nghiệp</h2>
                    <p>Cơ Khí Việt Đức cam kết mang đến những giải pháp Inox
                        chất lượng cao đạt chuẩn 304/201 với quy trình gia công hiện đại.
                        Chúng tôi lấy độ bền bỉ của sản phẩm và sự hài lòng của khách hàng
                        làm thước đo giá trị cho từng công trình.</p>
                    <div class="ic">
                        <div>
                            <div class="anh"><img loading="lazy" decoding="async"
                                    src="/assets/icons/tieu-chuan-chat-luong.png" alt=""></div>Tiêu chuẩn chất lượng
                        </div>
                        <div>
                            <div class="anh"><img loading="lazy" decoding="async"
                                    src="/assets/icons/giao-hang-mien-phi-2km.png" alt=""></div>Giao hàng miễn phí 2km
                        </div>
                        <div>
                            <div class="anh"><img loading="lazy" decoding="async"
                                    src="/assets/icons/doi-tra-linh-hoat.png" alt=""></div>Đổi trả linh hoạt
                        </div>
                        <div>
                            <div class="anh"><img loading="lazy" decoding="async"
                                    src="/assets/icons/gia-cong-theo-yeu-cau.png" alt=""></div>Gia công theo yêu cầu
                        </div>
                    </div>
                </div>
                <div class="anh cuon"><img loading="lazy" decoding="async" src="/assets/images/cuon-thep.webp"
                        alt="Cuộn th"></div>
            </div>
        </div>
    </section>

    <!-- 5. DÒNG SẢN PHẨM NỔI BẬT: danh mục nổi bật từ DB
     (đánh dấu sao ở /admin/categories/; chưa chọn danh mục nào
      thì lấy 5 danh mục đầu tiên). Ảnh: ảnh đại diện danh mục,
      thiếu thì ảnh sản phẩm đầu tiên của danh mục. -->
    <?php
$danhMucNoiBat = [];
try {
    $pdoNb = db_pdo(true); // dùng chung kết nối chuẩn: tự chạy migration nếu DB chưa nâng cấp
    $danhMucNoiBat = $pdoNb->query(
        "SELECT id, name, thumbnail FROM Category
         WHERE is_featured = 1 ORDER BY sort_order ASC, id ASC LIMIT 5"
    )->fetchAll();
    if (!$danhMucNoiBat) {
        $danhMucNoiBat = $pdoNb->query(
            "SELECT id, name, thumbnail FROM Category
             ORDER BY sort_order ASC, id ASC LIMIT 5"
        )->fetchAll();
    }
    // Danh mục chưa có ảnh đại diện: lấy ảnh sản phẩm đầu tiên của danh mục
    $stmtAnhSP = $pdoNb->prepare(
        "SELECT thumbnail FROM Product
         WHERE category_id = ? AND thumbnail <> ''
         ORDER BY id DESC LIMIT 1"
    );
    foreach ($danhMucNoiBat as &$catNb) {
        $anhNb = trim((string)$catNb['thumbnail']);
        if ($anhNb === '') {
            $stmtAnhSP->execute([$catNb['id']]);
            $anhNb = trim((string)($stmtAnhSP->fetchColumn() ?: ''));
        }
        $catNb['anh_hien_thi'] = $anhNb !== '' ? db_url_anh($anhNb) : '/assets/images/chup-hut-khoi.png';
    }
    unset($catNb);
} catch (Throwable $e) {
    error_log('Danh mục nổi bật: ' . $e->getMessage());
    $danhMucNoiBat = [];
}
if (!$danhMucNoiBat) {
    $danhMucNoiBat = [
        ['name' => 'Cột cờ inox', 'anh_hien_thi' => '/assets/images/be-tach-mo1.webp'],
        ['name' => 'Bể tách mỡ', 'anh_hien_thi' => '/assets/images/be-tach-mo1.webp'],
        ['name' => 'Thùng rác inox', 'anh_hien_thi' => '/assets/images/be-tach-mo1.webp'],
        ['name' => 'Bàn inox', 'anh_hien_thi' => '/assets/images/be-tach-mo1.webp'],
        ['name' => 'Bồn rửa inox', 'anh_hien_thi' => '/assets/images/be-tach-mo1.webp'],
    ];
}
?>
    <section id="dong-san-pham-noi-bat">
        <div class="container">
            <p class="tag">SERIES</p>
            <h2>Dòng sản phẩm nổi bật</h2>
            <div class="nb">
                <?php foreach ($danhMucNoiBat as $iNb => $catNb): ?>
                <?php
        $clsNb = $iNb === 0 ? 'a' : ($iNb === 1 ? 'b' : 'c');
        $soNb = count($danhMucNoiBat);
        if (($soNb === 1 && $iNb === 0) || ($soNb === 3 && $iNb === 2)) {
            $clsNb .= ' nb-day-du';
        }
        if ($soNb === 4 && $iNb === 3) {
            $clsNb .= ' nb-rong-4';
        }
        ?>
                <a class="<?= $clsNb ?>" href="<?= url_danh_muc((string)$catNb['name']) ?>">
                    <div class="anh"><img loading="lazy" decoding="async"
                            src="<?= htmlspecialchars((string)($catNb['anh_hien_thi'] ?? '')) ?>"
                            alt="<?= htmlspecialchars((string)$catNb['name']) ?>"></div>
                    <div class="chu">
                        <h3><?= htmlspecialchars((string)$catNb['name']) ?></h3>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- 6. ĐỐI TÁC & KHÁCH HÀNG -->
    <section class="partners-section section-white">
        <div class="container">

            <div class="section-heading">
                <span class="section-label">
                    CLIENTS AND PARTNERS
                </span>

                <h2>Đối tác & Khách hàng</h2>
            </div>

            <div class="partners-list">
                <img loading="lazy" decoding="async" src="/assets/images/clients-and-partners.png" alt="Pulsar">
                <img loading="lazy" decoding="async" src="/assets/images/clients-and-partners.png" alt="Wilmousse">
                <img loading="lazy" decoding="async" src="/assets/images/clients-and-partners.png" alt="MelGeek">
                <img loading="lazy" decoding="async" src="/assets/images/clients-and-partners.png" alt="Đối tác">
                <img loading="lazy" decoding="async" src="/assets/images/clients-and-partners.png" alt="Đối tác">
                <img loading="lazy" decoding="async" src="/assets/images/clients-and-partners.png" alt="Filco">
            </div>
        </div>
    </section>

    <!-- 7. TIN TỨC & KIẾN THỨC -->
    <section>
        <div class="container">
            <p class="tag">BLOG</p>
            <h2>Tin tức & Kiến thức</h2>
            <!-- Bài viết mới nhất: tự điền từ dữ liệu bởi site-render.js -->
            <div class="tin" id="tinTrangChu"></div>
            <div class="giua">
                <a class="btn" href="/tin-tuc">
                    Xem tất cả bài viết
                    <img loading="lazy" decoding="async" class="arrow" src="/assets/icons/arrow-down-icon.png" alt="">
                </a>
            </div>
        </div>
    </section>

    <!-- 8. LIÊN HỆ -->
    <div class="lh" id="lienhe">
        <div class="container luoi">
            <div>
                <h2>Để lại thông tin chúng tôi sẽ liên hệ lại với bạn sớm nhất</h2>
                <p>Quý khách có nhu cầu tư vấn thiết kế, báo giá gia công cột cờ inox,
                    bể tách mỡ, thoát sàn hay các thiết bị inox công nghiệp theo yêu cầu,
                    vui lòng gửi thông tin hoặc gọi trực tiếp qua hotline bên dưới
                    để nhận ưu đãi tốt nhất từ xưởng sản xuất.</p>
                <div class="sdt"><a href="tel:0938524622"> 0938 524 622</a><a href="tel:0376067091"> 0376 067 091</a>
                </div>
            </div>
            <form class="form" action="" method="post">
                <label>Họ và tên<input type="text" name="name" placeholder="Nhập họ và tên*"></label>
                <label>Số điện thoại<input type="tel" name="phone" placeholder="Nhập số điện thoại*"></label>
                <label>Nhập dịch vụ hoặc sản phẩm cần báo giá<input type="text" name="dichVu"
                        placeholder="Nhập dịch vụ hoặc sản phẩm cần báo giá"></label>
                <label>Mô tả<textarea rows="3" name="message" placeholder="Nhập mô tả"></textarea></label>
                <?php lh_truong_an(); ?>
                <button type="submit">Đăng ký nhận thông tin tư vấn</button>
            </form>
            <?php if ($guiNhanLoi !== ''): ?>
            <p class="form-thanh-bao"><?= htmlspecialchars($guiNhanLoi) ?></p>
            <?php endif; ?>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

</body>

</html>