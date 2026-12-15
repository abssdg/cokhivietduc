<?php
$guiNhanLoi = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $message = trim($_POST['message'] ?? '');
    if ($name !== '' && $email !== '' && $phone !== '' && $message !== '') {
        require_once __DIR__ . '/../api/db.php';
        $pdo = db_pdo();
        $stmt = $pdo->prepare(
            "INSERT INTO khachHang (ten, email, sdt, noi_dung) VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$name, $email, $phone, $message]);
        $guiNhanLoi = 'Đã gửi thông tin. Chúng tôi sẽ phản hồi trong thời gian sớm nhất.';
    } else {
        $guiNhanLoi = 'Vui lòng điền đầy đủ các trường bắt buộc.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liên hệ</title>
    <link rel="stylesheet" href="../assets/css/colors.css">
    <link rel="stylesheet" href="../assets/css/trangchu.css?v=14">
    <link rel="stylesheet" href="../assets/css/menu.css?v=2">
    <link rel="stylesheet" href="../assets/css/footer.css">
    <link rel="stylesheet" href="../assets/css/lienhe.css?v=2">
    <link rel="stylesheet" href="../assets/css/responsive.css?v=4">
<script src="../assets/js/router.js?v=4" defer></script>
<script src="../assets/js/scroll-reveal.js" defer></script>
<script src="../assets/js/back-to-top.js" defer></script>
<script src="../assets/js/contact-float.js?v=4" defer></script>
<script src="../assets/js/category-menu.js?v=18" defer></script>
<script src="../assets/js/mobile-bar.js?v=8" defer></script>
<script src="../assets/js/active-menu.js" defer></script>
</head>

<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <main class="contact-page">
        <div class="container">

            <p class="tag">CONTACT</p>
            <h1 class="cp-title">Liên hệ với chúng tôi</h1>
            <p class="cp-sub">
                Quý khách cần tư vấn, báo giá hoặc đặt gia công theo yêu cầu,
                vui lòng liên hệ trực tiếp hoặc để lại thông tin, chúng tôi sẽ phản hồi sớm nhất.
            </p>
            <?php if ($guiNhanLoi !== ''): ?>
            <p class="cp-result"><?= htmlspecialchars($guiNhanLoi) ?></p>
            <?php endif; ?>

            <div class="cp-grid">

                <!-- TRÁI: THÔNG TIN + BẢN ĐỒ -->
                <div class="cp-left">

                    <ul class="cp-info">
                        <li>
                            <span class="cp-icon">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                            </span>
                            <div>
                                <small>Địa chỉ</small>
                                <strong>51/5 đường Phạm Văn Sáng, Tổ 12, Ấp 2, Xã Bà Điểm, TP Hồ Chí Minh</strong>
                            </div>
                        </li>

                        <li>
                            <span class="cp-icon">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                            </span>
                            <div>
                                <small>Hotline</small>
                                <strong>
                                    <a href="tel:0938524622">0938 524 622</a> –
                                    <a href="tel:0376067091">0376 067 091</a>
                                </strong>
                            </div>
                        </li>

                        <li>
                            <span class="cp-icon">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/><path d="m22 6-10 7L2 6"/></svg>
                            </span>
                            <div>
                                <small>Email</small>
                                <strong><a href="mailto:hoangphuc666666@gmail.com">hoangphuc666666@gmail.com</a></strong>
                            </div>
                        </li>

                        <li>
                            <span class="cp-icon">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/></svg>
                            </span>
                            <div>
                                <small>Mã số thuế</small>
                                <strong>0317790533</strong>
                            </div>
                        </li>
                    </ul>

                    <div class="cp-map">
                        <iframe
                            title="Bản đồ Cơ Khí Việt Đức"
                            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3545.9059133442906!2d106.5626791!3d10.860688399999999!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x31752b0025159abb%3A0x73b47a9242e93476!2zSW5veCBWaeG7h3QgxJDhu6lj!5e1!3m2!1svi!2s!4v1796971809336!5m2!1svi!2s"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            allowfullscreen></iframe>
                    </div>
                </div>

                <!-- PHẢI: PHIẾU NHẬP THÔNG TIN -->
                <form class="cp-form" action="" method="post">
                    <label for="cpName">Họ và tên
                        <input type="text" id="cpName" name="name" placeholder="Nhập họ và tên*" required>
                    </label>

                    <label for="cpEmail">Email
                        <input type="email" id="cpEmail" name="email" placeholder="Nhập email*" required>
                    </label>

                    <label for="cpPhone">Số điện thoại
                        <input type="tel" id="cpPhone" name="phone" placeholder="Nhập số điện thoại*"
                               pattern="[0-9 +.\-]{9,15}" required>
                    </label>

                    <label for="cpMessage">Nội dung
                        <textarea id="cpMessage" name="message" rows="5" placeholder="Nhập nội dung cần tư vấn*" required></textarea>
                    </label>

                    <button type="submit">Gửi thông tin</button>
                </form>

            </div>
        </div>
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>