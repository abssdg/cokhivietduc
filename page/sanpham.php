<?php require_once __DIR__ . '/../includes/url.php'; url_chuyen_huong_cu(); ?>
<?php
require_once __DIR__ . '/../includes/seo.php';
$seoCat = trim(tham_so($_GET, 'cat'));
$seoQ = trim(tham_so($_GET, 'q'));
$seoSP = $seoCat !== ''
    ? ['title' => $seoCat . ' giá xưởng', 'description' => $seoCat . ' chất lượng cao, sản xuất trực tiếp tại xưởng Cơ Khí Inox Việt Đức. Nhận gia công theo kích thước yêu cầu, báo giá nhanh, giao hàng toàn quốc.', 'path' => strpos($seoCat, ',') === false ? url_danh_muc($seoCat) : '/san-pham']
    : ['title' => 'Sản phẩm inox', 'description' => 'Danh sách sản phẩm inox: cột cờ, bể tách mỡ, bàn, tủ, kệ, xe đẩy, hố ga, phễu thu sàn, chụp hút khói, bếp công nghiệp và phụ kiện inox giá tại xưởng.', 'path' => isset($_GET['moi']) ? '/san-pham-moi' : '/san-pham'];
if ($seoQ !== '') {
    $seoSP['title'] = 'Tìm kiếm: ' . $seoQ;
    $seoSP['noindex'] = true; // trang kết quả tìm kiếm không cần index
}
?>
<?php
require_once __DIR__ . '/../includes/form-lien-he.php';
$guiNhanLoi = lh_xu_ly('nhanh');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php seo_head($seoSP); ?>
    <link rel="stylesheet" href="/assets/css/colors.css">
    <link rel="stylesheet" href="/assets/css/menu.css?v=2">
    <link rel="stylesheet" href="/assets/css/trangchu.css?v=19">
    <link rel="stylesheet" href="/assets/css/footer.css">
    <link rel="stylesheet" href="/assets/css/animation.css">
    <link rel="stylesheet" href="/assets/css/responsive.css?v=4">
  
<script src="/assets/js/url.js?v=1" defer></script>
<script src="/assets/js/router.js?v=5" defer></script>
<script src="/assets/js/scroll-reveal.js" defer></script>
<script src="/assets/js/back-to-top.js" defer></script>
<script src="/assets/js/contact-float.js?v=4" defer></script> 
<script src="/assets/js/category-menu.js?v=27" defer></script>
<script src="/assets/js/mobile-bar.js?v=10" defer></script>
<script src="/assets/js/site-data.js?v=15" defer></script>
<script src="/assets/js/site-render.js?v=21" defer></script>
<script src="/assets/js/active-menu.js?v=2" defer></script>
</head>

<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <!-- DANH MỤC (icon) -->
<section>
  <div class="container">
    <!-- Danh mục icon: tự điền từ DB bởi site-render.js -->
    <div class="dm"></div>
  </div>
</section>

<!-- SẢN PHẨM BÁN CHẠY -->
<section>
  <div class="container">
    <h1 class="page-title"><?= $seoCat !== "" ? seo_e($seoCat) : ($seoQ !== "" ? "Kết quả tìm kiếm: " . seo_e($seoQ) : "Tất cả sản phẩm") ?></h1>
    <!-- Danh sách sản phẩm: tự điền từ dữ liệu bởi site-render.js -->
    <div class="sp" id="spList" data-cat="<?= seo_e($seoCat) ?>"></div>
  </div>
  <div class="giua">
    <a class="btn" href="#" id="btnXemThem">
      Xem thêm 30 sản phẩm
      <img class="arrow" src="/assets/icons/arrow-down-icon.png" alt="">
    </a>
  </div>
</section>


<!-- 8. LIÊN HỆ -->
<div class="lh">
  <div class="container luoi">
    <div>
      <h2>Để lại thông tin chúng tôi sẽ liên hệ lại với bạn sớm nhất</h2>
      <p>Quý khách có nhu cầu tư vấn thiết kế, báo giá gia công cột cờ inox, 
        bể tách mỡ, thoát sàn hay các thiết bị inox công nghiệp theo yêu cầu, 
        vui lòng gửi thông tin hoặc gọi trực tiếp qua hotline bên dưới 
        để nhận ưu đãi tốt nhất từ xưởng sản xuất.</p>
      <div class="sdt"><a href="tel:0938524622"> 0938 524 622</a><a href="tel:0376067091"> 0376 067 091</a></div>
    </div>
    <form class="form" action="" method="post">
      <label>Họ và tên<input type="text" name="name" placeholder="Nhập họ và tên*"></label>
      <label>Số điện thoại<input type="tel" name="phone" placeholder="Nhập số điện thoại*"></label>
      <label>Nhập dịch vụ hoặc sản phẩm cần báo giá<input type="text" name="dichVu" placeholder="Nhập dịch vụ hoặc sản phẩm cần báo giá"></label>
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