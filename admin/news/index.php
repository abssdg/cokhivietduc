<?php
$tieuDeTrang = 'Tin tức - Quản trị Inox Việt Đức';
$mucDangXem = 'news';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($daDangNhap): ?>
<section id="tab-news" class="panel">
    <div class="toolbar">
      <input type="search" id="bvSearch" placeholder="Tìm bài viết...">
      <a href="add.php" class="btn btn-primary">+ Viết bài mới</a>
    </div>

    <div class="bulk-bar" id="bvBulkBar" hidden>
      <button type="button" class="btn btn-small btn-danger" id="bvBulkToggle">Xóa nhiều</button>
      <div class="bulk-actions" id="bvBulkActions" hidden>
        <label class="bulk-check">
          <input type="checkbox" id="bvChonTatCa">
          <span>Chọn tất cả</span>
        </label>
        <span class="bulk-count" id="bvBulkCount">Đã chọn 0</span>
        <button type="button" class="btn btn-small btn-danger" id="bvXoaNhieu" disabled>Xóa đã chọn</button>
        <button type="button" class="btn btn-small" id="bvHuyChon">Hủy</button>
      </div>
    </div>

    <div id="bvListAdmin" class="rows"></div>
    <div id="bvPagination" class="pagination" hidden></div>
  </section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
