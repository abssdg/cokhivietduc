<?php require_once __DIR__ . '/../includes/url.php'; url_chuyen_huong_cu(); ?>
<?php require_once __DIR__ . '/../includes/seo.php'; ?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php seo_head(['title' => 'Chính sách bảo hành, đổi trả & giao hàng', 'description' => 'Chính sách bảo hành, đổi trả, vận chuyển và thanh toán khi mua sản phẩm inox tại Cơ Khí Inox Việt Đức.', 'path' => '/chinh-sach']); ?>
    <link rel="stylesheet" href="/assets/css/colors.css">
    <link rel="stylesheet" href="/assets/css/trangchu.css?v=19">
    <link rel="stylesheet" href="/assets/css/menu.css?v=2">
    <link rel="stylesheet" href="/assets/css/footer.css">
    <link rel="stylesheet" href="/assets/css/info-page.css">
    <link rel="stylesheet" href="/assets/css/responsive.css?v=4">   <!-- luôn để cuối cùng -->

    <script src="/assets/js/url.js?v=1" defer></script>
<script src="/assets/js/router.js?v=5" defer></script>
    <script src="/assets/js/category-menu.js?v=27" defer></script>
    <script src="/assets/js/mobile-bar.js?v=10" defer></script>
    <script src="/assets/js/back-to-top.js" defer></script>
    <script src="/assets/js/contact-float.js?v=4" defer></script>
    <script src="/assets/js/info-page.js" defer></script>
    <script src="/assets/js/active-menu.js?v=2" defer></script>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <main class="ip">
        <div class="container">

            <nav class="ip-breadcrumb" aria-label="Breadcrumb">
                <a href="/">Trang chủ</a>
                <span>/</span>
                <span>Chính sách</span>
            </nav>

            <h1 class="ip-title">Chính sách của Inox Việt Đức</h1>
            <p class="ip-intro">Quy định về bảo hành, vận chuyển, đổi trả và bảo mật thông tin áp dụng khi bạn mua hàng hoặc đặt gia công tại xưởng.</p>

            <div class="ip-layout">

                <aside class="ip-toc" aria-label="Mục lục">
                    <p class="ip-toc-title">Nội dung</p>
                    <a href="#bao-hanh">Chính sách bảo hành</a>
                    <a href="#van-chuyen">Vận chuyển và lắp đặt</a>
                    <a href="#doi-tra">Đổi trả</a>
                    <a href="#gia-cong">Gia công theo yêu cầu</a>
                    <a href="#bao-mat">Bảo mật thông tin</a>
                </aside>

                <div class="ip-content">

                    <section class="ip-card" id="bao-hanh">
                        <h2>Chính sách bảo hành</h2>
                        <div class="ip-highlight">
                            <div><b>24 tháng</b><span>Bảo hành thân cột</span></div>
                            <div><b>12 tháng</b><span>Bảo hành phụ kiện</span></div>
                        </div>
                        <!-- TODO: xác nhận lại điều kiện bảo hành thực tế -->
                        <h3>Phạm vi bảo hành</h3>
                        <ul class="ip-list">
                            <li>Lỗi do nhà sản xuất: mối hàn, bề mặt, sai kích thước so với thỏa thuận.</li>
                            <li>Phụ kiện đi kèm (puli, dây cáp, quả cầu đỉnh cột, đế mặt bích, bulong) được bảo hành theo thời hạn riêng.</li>
                        </ul>
                        <h3>Không thuộc phạm vi bảo hành</h3>
                        <ul class="ip-list">
                            <li>Hư hỏng do lắp đặt sai kỹ thuật, tự ý sửa chữa hoặc va đập, tác động ngoại lực.</li>
                            <li>Hao mòn tự nhiên, bề mặt xước do sử dụng, vệ sinh sai cách.</li>
                            <li>Thiên tai, hỏa hoạn và các sự cố bất khả kháng.</li>
                        </ul>
                        <p>Khi cần bảo hành, vui lòng liên hệ hotline kèm hóa đơn hoặc phiếu giao hàng và hình ảnh tình trạng sản phẩm.</p>
                    </section>

                    <section class="ip-card" id="van-chuyen">
                        <h2>Vận chuyển và lắp đặt</h2>
                        <!-- TODO: xác nhận phí giao hàng ngoài 2km -->
                        <ul class="ip-list">
                            <li>Giao hàng miễn phí trong bán kính 2km tính từ xưởng tại Bà Điểm, TP Hồ Chí Minh.</li>
                            <li>Ngoài phạm vi trên, phí vận chuyển được báo trước theo khoảng cách và khối lượng hàng.</li>
                            <li>Giao hàng toàn quốc qua đơn vị vận chuyển, chúng tôi đóng gói cẩn thận để hạn chế móp xước.</li>
                            <li>Lắp đặt tại công trình được thỏa thuận riêng trong báo giá.</li>
                        </ul>
                    </section>

                    <section class="ip-card" id="doi-tra">
                        <h2>Đổi trả</h2>
                        <!-- TODO: xác nhận số ngày và điều kiện đổi trả -->
                        <ul class="ip-list">
                            <li>Đổi trả khi sản phẩm lỗi do nhà sản xuất hoặc giao sai so với đơn hàng đã xác nhận.</li>
                            <li>Sản phẩm đổi trả cần còn nguyên trạng, chưa lắp đặt hoặc sử dụng, còn đầy đủ phụ kiện.</li>
                            <li>Hãy báo cho chúng tôi sớm sau khi nhận hàng, kèm hình ảnh hoặc video tình trạng sản phẩm.</li>
                            <li>Hàng gia công theo yêu cầu riêng chỉ đổi trả khi lỗi do sản xuất sai bản vẽ đã duyệt.</li>
                        </ul>
                    </section>

                    <section class="ip-card" id="gia-cong">
                        <h2>Gia công theo yêu cầu</h2>
                        <ul class="ip-list">
                            <li>Bản vẽ, kích thước và vật liệu được hai bên thống nhất bằng văn bản hoặc tin nhắn trước khi sản xuất.</li>
                            <li>Có thể thay đổi bản vẽ trước khi vào sản xuất. Sau khi bắt đầu gia công, mọi thay đổi có thể phát sinh chi phí và thời gian.</li>
                            <li>Chúng tôi cam kết thực hiện đúng bản vẽ đã duyệt và bàn giao đúng thời hạn đã nêu trong báo giá.</li>
                        </ul>
                    </section>

                    <section class="ip-card" id="bao-mat">
                        <h2>Bảo mật thông tin</h2>
                        <ul class="ip-list">
                            <li>Thông tin bạn gửi qua phiếu liên hệ (họ tên, số điện thoại, email, nội dung) chỉ dùng để tư vấn và chăm sóc khách hàng.</li>
                            <li>Chúng tôi không bán hoặc chia sẻ thông tin của bạn cho bên thứ ba, trừ khi có yêu cầu của cơ quan chức năng.</li>
                            <li>Bạn có thể yêu cầu chỉnh sửa hoặc xóa thông tin đã cung cấp bằng cách liên hệ qua email <a href="mailto:hoangphuc666666@gmail.com">hoangphuc666666@gmail.com</a>.</li>
                        </ul>
                    </section>

                    <div class="ip-cta">
                        <div>
                            <strong>Cần giải đáp thêm về chính sách?</strong>
                            <span>Xem mục <a href="/huong-dan">Hướng dẫn</a> hoặc liên hệ trực tiếp với chúng tôi.</span>
                        </div>
                        <a href="tel:0938524622" class="btn">0938 524 622</a>
                    </div>

                </div>

            </div>
        </div>
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html> 