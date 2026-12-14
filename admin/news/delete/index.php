<?php
$tieuDeTrang = 'Xóa bài viết - Quản trị Inox Việt Đức';
$mucDangXem = 'news';
require __DIR__ . '/../../includes/header.php';
?>
<?php if ($daDangNhap): ?>
<section class="panel">
  <h2>Xóa bài viết</h2>
  <div class="editor editor-static" id="delInfo" data-loai="news">
    <div class="row-item">
      <img id="delAnh" class="thumb" alt="">
      <div class="row-main">
        <b id="delTen">Đang tải…</b>
        <span id="delThongTin"></span>
      </div>
    </div>
    <p class="error" id="delError" hidden></p>
    <div class="form-actions">
      <button type="button" id="btnXacNhanXoa" class="btn btn-danger">Xóa bài viết</button>
      <a class="btn" href="../">Hủy</a>
    </div>
  </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
