<?php
require_once __DIR__ . '/../../lib/db.php';
admin_session();
$daDangNhap = !empty($_SESSION['admin_id']);
require_once __DIR__ . '/common.php';

$bn = null;
$soAnhSlider = 0;
if ($daDangNhap) {
    $pdo = db_pdo();
    $stmt = $pdo->prepare("SELECT * FROM banners WHERE banner_id = ?");
    $stmt->execute([(int)tham_so($_GET, 'id')]);
    $bn = $stmt->fetch() ?: null;
    $soAnhSlider = (int)$pdo->query("SELECT COUNT(*) FROM banners WHERE position = 'slider'")->fetchColumn();
    if (!$bn) {
        http_response_code(404);
    }
}

$tieuDeTrang = 'Sửa banner - Quản trị Inox Việt Đức';
$mucDangXem = 'banner';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($daDangNhap): ?>
<section class="panel bn-page">
    <?php bn_dau_trang('Sửa banner', $bn ? 'Đang ở nhóm: ' . bn_ten_vi_tri($bn['position'] ?? 'slider') . '.' : 'Không tìm thấy banner.'); ?>
    <?php bn_hien_loi(); ?>
    <?php if ($bn): ?>
        <?php bn_ve_form($bn, 'slider', $soAnhSlider); ?>
    <?php else: ?>
        <p class="empty">Không tìm thấy banner cần sửa. Có thể banner đã bị xóa.</p>
    <?php endif; ?>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
