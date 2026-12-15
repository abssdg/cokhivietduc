<?php require_once __DIR__ . '/../includes/url.php'; url_chuyen_huong_cu(); ?>
<?php require_once __DIR__ . '/../includes/seo.php'; ?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php seo_head(['title' => 'Tin tức & kiến thức inox', 'description' => 'Tin tức, kinh nghiệm chọn mua và hướng dẫn thi công cột cờ inox, bể tách mỡ, thiết bị inox công nghiệp từ xưởng Cơ Khí Inox Việt Đức.', 'path' => '/tin-tuc']); ?>
    <link rel="stylesheet" href="/assets/css/colors.css">
    <link rel="stylesheet" href="/assets/css/trangchu.css?v=19">
    <link rel="stylesheet" href="/assets/css/menu.css?v=2">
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
    <h1 style="position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);border:0">Tin tức & kiến thức inox</h1>

    <!-- TIN TỨC & KIẾN THỨC -->
        <section>
        <div class="container">
            <h2>Tin tức &amp; Kiến thức</h2>
            <div class="tin" id="tinList">
            </div>
        </div>
        </section>

    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>