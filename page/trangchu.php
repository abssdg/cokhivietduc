<?php
$guiNhanLoi = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $dichVu = trim($_POST['dichVu'] ?? '');
    $message = trim($_POST['message'] ?? '');
    if ($name !== '' && $phone !== '') {
        require_once __DIR__ . '/../api/db.php';
        $pdo = db_pdo();
        $noi = trim(($dichVu !== '' ? $dichVu : '') . (($dichVu !== '' && $message !== '') ? ' — ' : '') . ($message !== '' ? $message : ''));
        $stmt = $pdo->prepare("INSERT INTO khachHang (ten, email, sdt, noi_dung) VALUES (?, '', ?, ?)");
        $stmt->execute([$name, $phone, $noi]);
        $guiNhanLoi = 'Đã gửi thông tin. Chúng tôi sẽ liên hệ lại với bạn sớm nhất.';
    } else {
        $guiNhanLoi = 'Vui lòng nhập họ và tên và số điện thoại.';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<title>Việt Đức – Giao diện trang chủ</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="../assets/css/colors.css">
<link rel="stylesheet" href="../assets/css/trangchu.css?v=15">
<link rel="stylesheet" href="../assets/css/menu.css?v=2">
<link rel="stylesheet" href="../assets/css/footer.css">
<link rel="stylesheet" href="../assets/css/about.css">
<link rel="stylesheet" href="../assets/css/animation.css">
<link rel="stylesheet" href="../assets/css/responsive.css?v=4"> 
<link rel="stylesheet" href="../assets/css/slider.css">
<script src="../assets/js/router.js?v=4" defer></script>
<script src="../assets/js/scroll-reveal.js" defer></script>
<script src="../assets/js/contact-float.js?v=4" defer></script>
<script src="../assets/js/back-to-top.js" defer></script>
<script src="../assets/js/category-menu.js?v=14" defer></script>
<script src="../assets/js/mobile-bar.js?v=8" defer></script>
<script src="../assets/js/active-menu.js" defer></script>
<script src="../assets/js/site-data.js?v=9" defer></script>
<script src="../assets/js/site-render.js?v=12" defer></script>
<script src="../assets/js/slider.js" defer></script>
</head>
<body>

<?php include __DIR__ . '/../includes/header.php'; ?>

<!-- 1. BANNER: 4 khung ảnh -->
<div class="container banner">
  <div class="anh lon" data-slider>
    <img src="../assets/images/anh1.png" alt="Banner 1">
    <img src="../assets/images/anh2.png" alt="Banner 2">
    <img src="../assets/images/anh3.png" alt="Banner 3">
  </div>
  <div class="side">
    <div class="anh nho"><img src="../assets/images/anh2.png" alt="Banner 2"></div>
    <div class="anh nho"><img src="../assets/images/anh3.png" alt="Banner 3"></div>
    <div class="anh nho"><img src="../assets/images/anh4.png" alt="Banner 4"></div>
  </div>
</div>

<!-- 2. DANH MỤC (icon) -->
<section>
  <div class="container">
    <div class="dm">
      <a href="sanpham.php?cat=C%E1%BB%99t%20c%E1%BB%9D%20inox"><div class="anh icon"><img loading="lazy" decoding="async" src="../assets/images/chup-hut-khoi.png" alt=""></div>Cột cờ inox</a>
      <a href="sanpham.php?cat=B%E1%BB%83%20t%C3%A1ch%20m%E1%BB%A1"><div class="anh icon"><img loading="lazy" decoding="async" src="../assets/images/be-tach-mo.png" alt=""></div>Bể tách mỡ</a>
      <a href="sanpham.php?cat=Th%C3%B9ng%20r%C3%A1c%20inox"><div class="anh icon"><img loading="lazy" decoding="async" src="../assets/images/chup-hut-khoi.png" alt=""></div>Thùng rác inox</a>
      <a href="sanpham.php?cat=B%C3%A0n%20inox"><div class="anh icon"><img loading="lazy" decoding="async" src="../assets/images/chup-hut-khoi.png" alt=""></div>Bàn inox</a>
      <a href="sanpham.php?cat=B%E1%BB%93n%20r%E1%BB%ADa%20inox"><div class="anh icon"><img loading="lazy" decoding="async" src="../assets/images/chup-hut-khoi.png" alt=""></div>Bồn rửa inox</a>
      <a href="sanpham.php?cat=K%E1%BB%87%20inox"><div class="anh icon"><img loading="lazy" decoding="async" src="../assets/images/chup-hut-khoi.png" alt=""></div>Kệ inox</a>
      <a href="sanpham.php?cat=T%E1%BB%A7%20inox"><div class="anh icon"><img loading="lazy" decoding="async" src="../assets/images/chup-hut-khoi.png" alt=""></div>Tủ inox</a>
      <a href="sanpham.php?cat=Xe%20%C4%91%E1%BA%A9y%20inox"><div class="anh icon"><img loading="lazy" decoding="async" src="../assets/images/chup-hut-khoi.png" alt=""></div>Xe đẩy inox</a>
      <a href="sanpham.php?cat=H%E1%BB%91%20ga%20inox"><div class="anh icon"><img loading="lazy" decoding="async" src="../assets/images/chup-hut-khoi.png" alt=""></div>Hố ga inox</a>
      <a href="sanpham.php?cat=N%E1%BA%AFp%20h%E1%BB%91%20ga"><div class="anh icon"><img loading="lazy" decoding="async" src="../assets/images/chup-hut-khoi.png" alt=""></div>Nắp hố ga</a>
      <a href="sanpham.php?cat=Ph%E1%BB%85u%20thu%20s%C3%A0n"><div class="anh icon"><img loading="lazy" decoding="async" src="../assets/images/chup-hut-khoi.png" alt=""></div>Phễu thu sàn</a>
      <a href="sanpham.php?cat=Ch%E1%BB%A5p%20h%C3%BAt%20kh%C3%B3i"><div class="anh icon"><img loading="lazy" decoding="async" src="../assets/images/chup-hut-khoi.png" alt=""></div>Chụp hút khói</a>
      <a href="sanpham.php?cat=B%E1%BA%BFp%20c%C3%B4ng%20nghi%E1%BB%87p"><div class="anh icon"><img loading="lazy" decoding="async" src="../assets/images/chup-hut-khoi.png" alt=""></div>Bếp công nghiệp</a>
      <a href="sanpham.php?cat=Gia%20c%C3%B4ng%20theo%20y%C3%AAu%20c%E1%BA%A7u"><div class="anh icon"><img loading="lazy" decoding="async" src="../assets/images/chup-hut-khoi.png" alt=""></div>Gia công theo yêu cầu</a>
      <a href="sanpham.php?cat=Ph%E1%BB%A5%20ki%E1%BB%87n%20inox"><div class="anh icon"><img loading="lazy" decoding="async" src="../assets/images/chup-hut-khoi.png" alt=""></div>Phụ kiện inox</a>
      <a href="sanpham.php?cat=S%E1%BA%A3n%20ph%E1%BA%A9m%20kh%C3%A1c"><div class="anh icon"><img loading="lazy" decoding="async" src="../assets/images/chup-hut-khoi.png" alt=""></div>Sản phẩm khác</a>
    </div>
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
          <div><div class="anh"><img src="../assets/icons/tieu-chuan-chat-luong.png" alt=""></div>Tiêu chuẩn chất lượng</div>
          <div><div class="anh"><img src="../assets/icons/giao-hang-mien-phi-2km.png" alt=""></div>Giao hàng miễn phí 2km</div>
          <div><div class="anh"><img src="../assets/icons/doi-tra-linh-hoat.png" alt=""></div>Đổi trả linh hoạt</div>
          <div><div class="anh"><img src="../assets/icons/gia-cong-theo-yeu-cau.png" alt=""></div>Gia công theo yêu cầu</div>
        </div>
      </div>
      <div class="anh cuon"><img src="../assets/images/cuon-thep.png" alt="Cuộn th"></div>
    </div>
  </div>
</section>

<!-- 5. DÒNG SẢN PHẨM SẢN PHẨM -->
<section id="dong-san-pham-noi-bat">
  <div class="container">
    <p class="tag">SERIES</p>
    <h2>Dòng sản phẩm nổi bật</h2>
    <div class="nb">
      <a class="a" href="chitietsp.php"><div class="anh"><img src="../assets/images/be-tach-mo1.png" alt=""></div><div class="chu"><h3>Cột cờ inox</h3><small>Bền bỉ, sang trọng, chống gỉ sét</small></div></a>
      <a class="b" href="chitietsp.php"><div class="anh"><img src="../assets/images/be-tach-mo1.png" alt=""></div><div class="chu"><h3>Inox nông nghiệp</h3><small>Thiết bị chuyên dụng</small></div></a>
      <a class="c" href="chitietsp.php"><div class="anh"><img src="../assets/images/be-tach-mo1.png" alt=""></div><div class="chu"><h3>Bể tách mỡ</h3></div></a>
      <a class="c" href="chitietsp.php"><div class="anh"><img src="../assets/images/be-tach-mo1.png" alt=""></div><div class="chu"><h3>Thiết bị inox</h3></div></a>
      <a class="c" href="chitietsp.php"><div class="anh"><img src="../assets/images/be-tach-mo1.png" alt=""></div><div class="chu"><h3>Inox dân dụng</h3></div></a>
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
                <img src="../assets/images/clients-and-partners.png" alt="Pulsar">
                <img src="../assets/images/clients-and-partners.png" alt="Wilmousse">
                <img src="../assets/images/clients-and-partners.png" alt="MelGeek">
                <img src="../assets/images/clients-and-partners.png" alt="Đối tác">
                <img src="../assets/images/clients-and-partners.png" alt="Đối tác">
                <img src="../assets/images/clients-and-partners.png" alt="Filco">
            </div>
        </div>
    </section>

<!-- 7. TIN TỨC & KIẾN THỨC -->
<section>
  <div class="container">
    <p class="tag">BLOG</p>
    <h2>Tin tức &  Kiến thức</h2>
    <!-- Bài viết mới nhất: tự điền từ dữ liệu bởi site-render.js -->
    <div class="tin" id="tinTrangChu"></div>
    <div class="giua">
      <a class="btn" href="tintuc.php">
        Xem tất cả bài viết
        <img class="arrow" src="../assets/icons/arrow-down-icon.png" alt="">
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
      <div class="sdt"><a href="tel:0938524622"> 0938 524 622</a><a href="tel:0376067091"> 0376 067 091</a></div>
    </div>
    <form class="form" action="" method="post">
      <label>Họ và tên<input type="text" name="name" placeholder="Nhập họ và tên*"></label>
      <label>Số điện thoại<input type="tel" name="phone" placeholder="Nhập số điện thoại*"></label>
      <label>Nhập dịch vụ hoặc sản phẩm cần báo giá<input type="text" name="dichVu" placeholder="Nhập dịch vụ hoặc sản phẩm cần báo giá"></label>
      <label>Mô tả<textarea rows="3" name="message" placeholder="Nhập mô tả"></textarea></label>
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