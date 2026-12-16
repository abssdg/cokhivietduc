<?php
require_once __DIR__ . '/../../lib/db.php';
admin_session();
$daDangNhap = !empty($_SESSION['admin_id']);

$id = isset($_GET['id']) ? trim(tham_so($_GET, 'id')) : '';
$tieuDeTrang = 'Sửa sản phẩm - Quản trị Inox Việt Đức';
$mucDangXem = 'product';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($daDangNhap): ?>
<section class="panel">
    <form id="spForm" class="editor" data-mode="edit">
        <h2 id="spFormTitle">Sửa sản phẩm</h2>
        <input type="hidden" id="spId">
        <div class="grid2">
            <label>Tên sản phẩm *
                <input type="text" id="spTen" required>
            </label>
            <label>Giá (hiển thị nguyên văn)
                <input type="text" id="spGia">
            </label>
            <label>Giá cũ (gạch ngang, để trống nếu không có)
                <input type="text" id="spGiaCu">
            </label>
            <label>Danh mục
                <select id="spDanhMuc"></select>
            </label>
            <div class="field">
                <span class="field-label">Nhãn</span>
                <div class="check-group">
                    <label class="check"><input type="checkbox" id="spNhanBanChay" value="Bán chạy"> Bán chạy</label>
                    <label class="check"><input type="checkbox" id="spNhanMoi" value="Mới"> Mới</label>
                </div>
            </div>
        </div>
        <label>Ảnh sản phẩm
            <span class="row">
                <input type="file" id="spAnhFile" accept="image/*">
                <input type="text" id="spAnhUrl">
            </span>
            <img id="spAnhPreview" class="preview" alt="Xem trước ảnh sản phẩm" hidden>
        </label>
        <div class="field">
            <span class="field-label">Ảnh phụ (chọn được nhiều ảnh)</span>
            <input type="file" id="spAnhPhuFile" accept="image/*" multiple>
            <div class="gallery-edit" id="spAnhPhuList"></div>
        </div>
        <label>Mô tả ngắn
            <textarea id="spMoTa" rows="2"></textarea>
        </label>
        <label>Thông số
            <textarea id="spThongSo" rows="4"></textarea>
        </label>
        <div class="field">
            <span class="field-label">Nội dung chi tiết</span>
            <textarea id="spNoiDung" rows="7"></textarea>
        </div>
        <p class="error" id="spFormError" hidden></p>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Lưu sản phẩm</button>
            <a href="./" class="btn">Hủy</a>
        </div>
    </form>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>