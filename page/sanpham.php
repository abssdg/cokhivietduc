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
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sản phẩm</title>
    <link rel="stylesheet" href="../assets/css/colors.css">
    <link rel="stylesheet" href="../assets/css/menu.css?v=2">
    <link rel="stylesheet" href="../assets/css/trangchu.css?v=15">
    <link rel="stylesheet" href="../assets/css/footer.css">
    <link rel="stylesheet" href="../assets/css/animation.css">
    <link rel="stylesheet" href="../assets/css/responsive.css?v=4">
  
<script src="../assets/js/router.js?v=4" defer></script>
<script src="../assets/js/scroll-reveal.js" defer></script>
<script src="../assets/js/back-to-top.js" defer></script>
<script src="../assets/js/contact-float.js?v=4" defer></script> 
<script src="../assets/js/category-menu.js?v=14" defer></script>
<script src="../assets/js/mobile-bar.js?v=8" defer></script>
<script src="../assets/js/site-data.js?v=9" defer></script>
<script src="../assets/js/site-render.js?v=12" defer></script>
<script src="../assets/js/active-menu.js" defer></script>
</head>

<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <!-- DANH MỤC (icon) -->
<section>
  <div class="container">
    <div class="dm">
      <a href="sanpham.php?cat=C%E1%BB%99t%20c%E1%BB%9D%20inox"><div class="anh icon"><img loading="lazy" decoding="async" src="../assets/images/chup-hut-khoi.png" alt=""></div>Cột cờ inox</a>
      <a href="sanpham.php?cat=B%E1%BB%83%20t%C3%A1ch%20m%E1%BB%A1"><div class="anh icon"><img loading="lazy" decoding="async" src="../assets/images/chup-hut-khoi.png" alt=""></div>Bể tách mỡ</a>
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

<!-- SẢN PHẨM BÁN CHẠY -->
<section>
  <div class="container">
    <h1 class="page-title">Tất cả sản phẩm</h1>
    <!-- Danh sách sản phẩm: tự điền từ dữ liệu bởi site-render.js -->
    <div class="sp" id="spList"></div>
  </div>
  <div class="giua">
    <a class="btn" href="#" id="btnXemThem">
      Xem thêm 30 sản phẩm
      <img class="arrow" src="../assets/icons/arrow-down-icon.png" alt="">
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