<?php
require_once __DIR__ . '/../../lib/db.php';
admin_session();
$daDangNhap = !empty($_SESSION['admin_id']);

$tieuDeTrang = 'Viết bài mới - Quản trị Inox Việt Đức';
$mucDangXem = 'news';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($daDangNhap): ?>
<section class="panel">
    <form id="bvForm" class="editor" data-mode="add">
        <h2 id="bvFormTitle">Viết bài mới</h2>
        <input type="hidden" id="bvId">
        <div class="grid2">
            <label>Tiêu đề *
                <input type="text" id="bvTieuDe">
            </label>
            <label>Ngày đăng
                <input type="date" id="bvNgay">
            </label>
        </div>
        <label>Ảnh bìa
            <span class="row">
                <input type="file" id="bvAnhFile" accept="image/*">
                <input type="text" id="bvAnhUrl">
            </span>
            <img id="bvAnhPreview" class="preview" alt="Xem trước ảnh bìa" hidden>
        </label>
        <label>Tóm tắt
            <textarea id="bvTomTat" rows="2"></textarea>
        </label>
        <div class="field">
            <span class="field-label">Nội dung</span>
            <textarea id="bvNoiDung" rows="10"></textarea>
        </div>
        <p class="error" id="bvFormError" hidden></p>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Lưu bài viết</button>
            <a href="./" class="btn">Hủy</a>
        </div>
    </form>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>