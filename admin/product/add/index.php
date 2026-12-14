<?php
$tieuDeTrang = 'Thêm sản phẩm - Quản trị Inox Việt Đức';
$mucDangXem = 'product';
require __DIR__ . '/../../includes/header.php';
?>
<?php if ($daDangNhap): ?>
<section class="panel">
<form id="spForm" class="editor">
      <h2 id="spFormTitle">Thêm sản phẩm</h2>
      <input type="hidden" id="spId">
      <div class="grid2">
        <label>Tên sản phẩm *
          <input type="text" id="spTen" required placeholder="Bàn inox 2 tầng nhà bếp">
        </label>
        <label>Giá (hiển thị nguyên văn)
          <input type="text" id="spGia" placeholder="3.100.000đ hoặc Liên hệ">
        </label>
        <label>Giá cũ (gạch ngang, để trống nếu không có)
          <input type="text" id="spGiaCu" placeholder="Ví dụ: 3.400.000đ">
        </label>
        <label>Danh mục
          <select id="spDanhMuc"></select>
        </label>
        <label>Nhãn
          <select id="spNhan">
            <option value="">Không nhãn</option>
            <option value="Bán chạy">Bán chạy</option>
            <option value="Mới">Mới</option>
          </select>
        </label>
      </div>
      <label>Ảnh sản phẩm
        <span class="row">
          <input type="file" id="spAnhFile" accept="image/*">
          <input type="text" id="spAnhUrl" placeholder="/assets/images/ten-anh.png (hoặc chọn file ở trên)">
        </span>
        <img id="spAnhPreview" class="preview" alt="Xem trước ảnh sản phẩm" hidden>
      </label>
      <label>Mô tả ngắn
        <textarea id="spMoTa" rows="2"></textarea>
      </label>
      <label>Thông số (mỗi thông số 1 dòng)
        <textarea id="spThongSo" rows="4" placeholder="Chất liệu: Inox 304..."></textarea>
      </label>
      <label>Nội dung chi tiết (đoạn trống cách nhau 1 dòng trống; dòng bắt đầu “##” là tiêu đề nhỏ)
        <textarea id="spNoiDung" rows="7"></textarea>
      </label>
      <label class="check">
        <input type="checkbox" id="spNoiBat"> Hiện ở mục “Sản phẩm bán chạy” trang chủ
      </label>
      <p class="error" id="spFormError" hidden></p>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Lưu sản phẩm</button>
        <a href="../" class="btn">Hủy</a>
      </div>
    </form>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
