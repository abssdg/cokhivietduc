<?php
$tieuDeTrang = 'Tin tức - Quản trị Inox Việt Đức';
$mucDangXem = 'news';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($daDangNhap): ?>
<section id="tab-news" class="panel">
    <div class="toolbar">
      <input type="search" id="bvSearch" placeholder="Tìm bài viết...">
      <a href="add/" class="btn btn-primary">+ Viết bài mới</a>
    </div>

    

    <div id="bvListAdmin" class="rows"></div>
  </section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
