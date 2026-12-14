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
      <a href="add/" class="btn btn-primary">+ Thêm sản phẩm</a>
    </div>

    

    <div id="spListAdmin" class="rows"></div>
  </section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
