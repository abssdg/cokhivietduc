<?php
require_once __DIR__ . '/../../lib/db.php';
admin_session();
$daDangNhap = !empty($_SESSION['admin_id']);
require_once __DIR__ . '/common.php';

$viTriMacDinh = bn_chuan_hoa_vi_tri(tham_so($_GET, 'vi_tri', 'slider'));
$tieuDeTrang = 'Thêm banner - Quản trị Inox Việt Đức';
$mucDangXem = 'banner';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($daDangNhap): ?>
<section class="panel bn-page">
    <?php bn_dau_trang('Thêm banner', 'Tải ảnh lên, chọn vị trí hiển thị rồi bấm Thêm banner.'); ?>
    <?php bn_hien_loi(); ?>
    <?php bn_ve_form(null, $viTriMacDinh, 0); ?>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
