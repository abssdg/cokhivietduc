<?php
require_once __DIR__ . '/../includes/seo.php';
require_once __DIR__ . '/../includes/url.php';
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php seo_head(['title' => 'Không tìm thấy trang', 'noindex' => true]); ?>
    <link rel="stylesheet" href="/assets/css/colors.css">
    <link rel="stylesheet" href="/assets/css/trangchu.css?v=20">
    <link rel="stylesheet" href="/assets/css/menu.css?v=2">
    <link rel="stylesheet" href="/assets/css/footer.css">
    <link rel="stylesheet" href="/assets/css/responsive.css?v=5">
    <script src="/assets/js/url.js?v=1" defer></script>
    <script src="/assets/js/router.js?v=5" defer></script>
    <script src="/assets/js/category-menu.js?v=27" defer></script>
    <script src="/assets/js/mobile-bar.js?v=10" defer></script>
    <script src="/assets/js/active-menu.js?v=2" defer></script>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    <section>
        <div class="container">
            <h1>Không tìm thấy trang</h1>
            <p>Trang này không còn hoặc đường dẫn không đúng.</p>
            <p><a href="/">Về trang chủ</a> · <a href="/san-pham">Xem sản phẩm</a></p>
        </div>
    </section>
    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
