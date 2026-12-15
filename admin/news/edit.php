<?php
require_once __DIR__ . '/../../api/db.php';
admin_session();
$daDangNhap = !empty($_SESSION['admin_id']);

$id = isset($_GET['id']) ? trim(tham_so($_GET, 'id')) : '';
$tieuDeTrang = 'Sửa bài viết - Quản trị Inox Việt Đức';
$mucDangXem = 'news';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($daDangNhap): ?>
<section class="panel">
<form id="bvForm" class="editor" data-mode="edit">
      <h2 id="bvFormTitle">Sửa bài viết</h2>
      <input type="hidden" id="bvId">
      <div class="grid2">
        <label>Tiêu đề *
          <input type="text" id="bvTieuDe" required placeholder="Bí quyết chọn cột cờ inox bền đẹp">
        </label>
        <label>Ngày đăng
          <input type="date" id="bvNgay">
        </label>
        <label>Chuyên mục
          <input type="text" id="bvChuyenMuc" list="bvCats" placeholder="Kiến thức cột cờ">
          <datalist id="bvCats">
            <option value="Kiến thức cột cờ"></option>
            <option value="Kiến thức bể tách mỡ"></option>
            <option value="Gia công inox"></option>
            <option value="Tin tức"></option>
          </datalist>
        </label>
        <label>Thẻ (cách nhau dấu phẩy)
          <input type="text" id="bvTags" placeholder="Cột cờ inox, Inox 304">
        </label>
      </div>
      <label>Ảnh bìa
        <span class="row">
          <input type="file" id="bvAnhFile" accept="image/*">
          <input type="text" id="bvAnhUrl" placeholder="/assets/images/ten-anh.png (hoặc chọn file ở trên)">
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
