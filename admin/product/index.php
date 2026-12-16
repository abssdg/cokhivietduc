<?php
$tieuDeTrang = 'Sản phẩm - Quản trị Inox Việt Đức';
$mucDangXem = 'product';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($daDangNhap): ?>
<section id="tab-products" class="panel">
    <div class="toolbar">
        <input type="search" id="spSearch" placeholder="Tìm sản phẩm...">
        <select id="spCatFilter" aria-label="Lọc theo danh mục"></select>
        <select id="spSapXep" aria-label="Sắp xếp">
            <option value="">Thứ tự mặc định</option>
            <option value="Bán chạy">Bán chạy</option>
            <option value="Mới">Mới</option>
            <option value="giaTang">Giá tăng</option>
            <option value="giaGiam">Giá giảm</option>
        </select>
        <a href="add.php" class="btn btn-primary">+ Thêm sản phẩm</a>
    </div>

    <div class="bulk-bar" id="spBulkBar" hidden>
        <button type="button" class="btn btn-small btn-danger" id="spBulkToggle">Xóa nhiều</button>
        <div class="bulk-actions" id="spBulkActions" hidden>
            <label class="bulk-check">
                <input type="checkbox" id="spChonTatCa">
                <span>Chọn tất cả</span>
            </label>
            <span class="bulk-count" id="spBulkCount">Đã chọn 0</span>
            <button type="button" class="btn btn-small btn-danger" id="spXoaNhieu" disabled>Xóa đã chọn</button>
            <button type="button" class="btn btn-small" id="spHuyChon">Hủy</button>
        </div>
    </div>

    <div id="spListAdmin" class="rows"></div>
    <div id="spPagination" class="pagination" hidden></div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>