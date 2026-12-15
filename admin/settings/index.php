<?php
$tieuDeTrang = 'Cài đặt - Quản trị Inox Việt Đức';
$mucDangXem = 'settings';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($daDangNhap): ?>
<section id="tab-settings" class="panel">
    <h2>Đổi mật khẩu</h2>
    <?php if (!empty($_SESSION['phai_doi_mk'])): ?>
    <p class="error">Tài khoản đang dùng mật khẩu mặc định. Hãy đổi mật khẩu để tiếp tục sử dụng trang quản trị.</p>
    <?php endif; ?>
    <form id="passForm" class="editor editor-static">
      <label>Mật khẩu hiện tại
        <input type="password" id="passCur" required>
      </label>
      <label>Mật khẩu mới
        <input type="password" id="passNew" required minlength="8" placeholder="Ít nhất 8 ký tự">
      </label>
      <label>Nhập lại mật khẩu mới
        <input type="password" id="passNew2" required>
      </label>
      <p class="error" id="passError" hidden></p>
      <p class="ok" id="passOk" hidden>Đã đổi mật khẩu.</p>
      <button type="submit" class="btn btn-primary">Đổi mật khẩu</button>
    </form>

    <h2>Dữ liệu website</h2>
    <div class="editor editor-static">
      
      <div class="quick">
        <button type="button" id="btnExport" class="btn btn-primary">Xuất JSON dự phòng</button>
        <label class="btn" for="fileImport">Nhập JSON từ file</label>
        <input type="file" id="fileImport" accept="application/json,.json" hidden>
        <button type="button" id="btnReset" class="btn btn-danger">Khôi phục dữ liệu mẫu</button>
      </div>
      <p class="hint-inline">Nhập JSON sẽ thay thế toàn bộ sản phẩm &amp; bài viết hiện tại trong MySQL.</p>
    </div>
  </section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
