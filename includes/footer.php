<?php
// Chỉ dùng để include: mở thẳng file này trên trình duyệt thì báo 404
if (realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) { http_response_code(404); exit; }
/* Footer dung chung - cot San pham lay tu DB (bang product_categories) */
require_once __DIR__ . '/url.php';
$footerCats = [];
try {
    $pdoFooter = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    $footerCats = lay_danh_muc($pdoFooter);
} catch (Throwable $e) {
    $footerCats = [];
}
?>
<footer class="footer">
  <div class="footer__inner">
    <div class="footer__main">

      <!-- Thương hiệu -->
      <div class="brand">
        <a class="brand__logo" href="/" aria-label="Inox Việt Đức - Trang chủ">
          <img loading="lazy" decoding="async" src="/assets/images/logo.png" alt="Inox Việt Đức - Bền bỉ theo thời gian">
        </a>

        <div class="brand__info">
          <p>Email: <strong><a href="mailto:hoangphuc666666@gmail.com">hoangphuc666666@gmail.com</a></strong></p>
          <p>Địa chỉ: <strong>51/5 đường Phạm Văn Sáng, Tổ 12, Ấp 2,<br>X Bà Điểm, TP HCM</strong></p>
          <p>Điện thoại: <strong><a href="tel:0938524622">0938 524 622</a> – <a href="tel:0376067091">0376 067 091</a></strong></p>
        </div>

        <a class="brand__map" href="https://maps.google.com/?q=51/5+Phạm+Văn+Sáng+Bà+Điểm" target="_blank" rel="noopener">
          <span class="brand__map-icon">
            <img loading="lazy" decoding="async" src="/assets/icons/location.png" alt="">
          </span>
          Vị trí cửa hàng
        </a>
      </div>

      <!-- Sản phẩm -->
      <nav class="col" aria-label="Sản phẩm">
        <h3 class="col__title">Sản phẩm</h3>
        <ul class="col__list" id="footerDanhMuc">
        <?php if ($footerCats): ?>
          <?php foreach ($footerCats as $mucFooter): ?>
          <li><a href="<?= url_danh_muc((string)$mucFooter['ten']) ?>"><?= htmlspecialchars((string)$mucFooter['ten']) ?></a></li>
          <?php endforeach; ?>
        <?php else: ?>
          <li><a href="/san-pham">Cột cờ inox</a></li>
          <li><a href="/san-pham">Bể tách mỡ</a></li>
          <li><a href="/san-pham">Thoát sàn inox</a></li>
          <li><a href="/san-pham">Inox dân dụng</a></li>
          <li><a href="/san-pham">Inox công nghiệp</a></li>
        <?php endif; ?>
        </ul>
      </nav>

      <!-- Dịch vụ -->
      <nav class="col" aria-label="Dịch vụ">
        <h3 class="col__title">Dịch vụ</h3>
        <ul class="col__list">
          <li><a href="#">Thiết kế sản phẩm inox</a></li>
          <li><a href="#">Gia công sản phẩm inox</a></li>
          <li><a href="#">Sản xuất sản phẩm inox</a></li>
        </ul>
      </nav>

      <!-- Về Inox Việt Đức -->
      <nav class="col" aria-label="Về Inox Việt Đức">
        <h3 class="col__title">Về Inox Việt Đức</h3>
        <ul class="col__list">
          <li><a href="/gioi-thieu">Giới thiệu</a></li>
          <li><a href="/tin-tuc">Tin tức</a></li>
          <li><a href="/lien-he">Liên hệ</a></li>
          <li><a href="/chinh-sach">Chính sách</a></li>
          <li><a href="/huong-dan">Hướng dẫn</a></li>
        </ul>
      </nav>

    </div>
  </div>

  <hr>

  <div class="footer__bottom">
    <div class="footer__bottom-inner">
      <p class="copyright">
        ©2026 <b>Inox Việt Đức</b>. All Right Reserved. Thiết kế web <b>MIMA</b> · <a href="/admin/">Quản trị</a>
      </p>
      <div class="social">
        <a href="#" aria-label="Facebook"><img loading="lazy" decoding="async" src="/assets/icons/facebook.png" alt=""></a>
        <a href="#" aria-label="Messenger"><img loading="lazy" decoding="async" src="/assets/icons/messenger.png" alt=""></a>
        <a href="#" aria-label="TikTok"><img loading="lazy" decoding="async" src="/assets/icons/tiktok.png" alt=""></a>
        <a href="#" aria-label="YouTube"><img loading="lazy" decoding="async" src="/assets/icons/youtube.png" alt=""></a>
        <a href="#" aria-label="Zalo"><img loading="lazy" decoding="async" src="/assets/icons/zalo.png" alt=""></a>
        <a href="#" aria-label="Instagram"><img loading="lazy" decoding="async" src="/assets/icons/instagram.png" alt=""></a>
      </div>
    </div>
  </div>
    </footer>
