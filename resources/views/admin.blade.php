<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Quản trị - Inox Việt Đức</title>
<link rel="stylesheet" href="/assets/css/colors.css">
<link rel="stylesheet" href="/assets/css/admin.css">
<script src="/assets/js/site-data.js?v=5" defer></script>
<script src="/assets/js/admin.js?v=5" defer></script>
</head>
<body>

<!-- ============ ĐĂNG NHẬP ============ -->
<div id="loginView">
  <form id="loginForm" class="login-card" autocomplete="off">
    <img src="/assets/images/logo.png" alt="Inox Việt Đức" class="login-logo">
    <h1>Quản trị website</h1>
    <p class="login-sub">Đăng nhập để quản lí sản phẩm &amp; tin tức</p>

    <label>Tên đăng nhập
      <input type="text" id="loginUser" required placeholder="admin">
    </label>
    <label>Mật khẩu
      <input type="password" id="loginPass" required placeholder="••••••••">
    </label>
    <p id="loginError" class="error" hidden></p>
    <button type="submit" class="btn btn-primary btn-block">Đăng nhập</button>

    <p id="defaultHint" class="hint" hidden>
      Tài khoản mặc định: <b>admin</b> / <b>admin123</b><br>
      Hãy đổi mật khẩu trong mục Cài đặt sau khi đăng nhập.
    </p>
    <p class="hint hint-small">
      Dữ liệu lưu trong MySQL (XAMPP) qua máy chủ. Hãy xuất dữ liệu dự phòng
      định kỳ ở mục Cài đặt.
    </p>
  </form>
</div>

<!-- ============ ỨNG DỤNG QUẢN TRỊ ============ -->
<main id="adminApp" hidden>
  <header class="topbar">
    <div class="topbar-brand">
      <img src="/assets/images/logo.png" alt="Inox Việt Đức">
      <span>Quản trị <small>Inox Việt Đức</small></span>
    </div>
    <div class="topbar-actions">
      <a class="btn btn-ghost" href="/trangchu">Xem trang chủ</a>
      <button type="button" id="btnLogout" class="btn btn-ghost">Đăng xuất</button>
    </div>
  </header>

  <nav class="tabs" aria-label="Mục quản trị">
    <button type="button" data-tab="overview" class="tab is-active">Tổng quan</button>
    <button type="button" data-tab="products" class="tab">Sản phẩm</button>
    <button type="button" data-tab="news" class="tab">Tin tức</button>
    <button type="button" data-tab="settings" class="tab">Cài đặt &amp; dữ liệu</button>
  </nav>

  <!-- TỔNG QUAN -->
  <section id="tab-overview" class="panel">
    <div class="stats">
      <div class="stat"><span id="statSP">0</span><label>Sản phẩm</label></div>
      <div class="stat"><span id="statBV">0</span><label>Bài viết</label></div>
      <div class="stat"><span id="statDungLuong">0 KB</span><label>Dung lượng dữ liệu</label></div>
    </div>
    <div class="quick">
      <button type="button" class="btn btn-primary" data-goto="products">+ Thêm sản phẩm</button>
      <button type="button" class="btn btn-primary" data-goto="news">+ Viết bài mới</button>
      <button type="button" class="btn" id="btnExportTop">Xuất dữ liệu dự phòng</button>
    </div>
    <div class="note">
      <b>Lưu ý:</b> dữ liệu lưu trong <b>MySQL (XAMPP)</b> và dùng chung cho mọi
      trình duyệt/máy truy cập trang này. Hãy xuất file JSON dự phòng ở mục
      “Cài đặt &amp; dữ liệu” trước khi đổi cấu trúc database.
    </div>
  </section>

  <!-- SẢN PHẨM -->
  <section id="tab-products" class="panel" hidden>
    <div class="toolbar">
      <input type="search" id="spSearch" placeholder="Tìm sản phẩm...">
      <select id="spCatFilter" aria-label="Lọc theo danh mục"></select>
      <button type="button" id="spAdd" class="btn btn-primary">+ Thêm sản phẩm</button>
    </div>

    <form id="spForm" class="editor" hidden>
      <h2 id="spFormTitle">Thêm sản phẩm</h2>
      <input type="hidden" id="spId">
      <div class="grid2">
        <label>Tên sản phẩm *
          <input type="text" id="spTen" required placeholder="Bàn inox 2 tầng nhà bếp">
        </label>
        <label>Giá (hiển thị nguyên văn)
          <input type="text" id="spGia" placeholder="3.100.000đ hoặc Liên hệ">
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
        <button type="button" id="spCancel" class="btn">Hủy</button>
      </div>
    </form>

    <div id="spListAdmin" class="rows"></div>
  </section>

  <!-- TIN TỨC -->
  <section id="tab-news" class="panel" hidden>
    <div class="toolbar">
      <input type="search" id="bvSearch" placeholder="Tìm bài viết...">
      <button type="button" id="bvAdd" class="btn btn-primary">+ Viết bài mới</button>
    </div>

    <form id="bvForm" class="editor" hidden>
      <h2 id="bvFormTitle">Viết bài mới</h2>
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
      <label>Nội dung (đoạn trống cách nhau 1 dòng trống; dòng bắt đầu “##” là tiêu đề)
        <textarea id="bvNoiDung" rows="10"></textarea>
      </label>
      <p class="error" id="bvFormError" hidden></p>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Lưu bài viết</button>
        <button type="button" id="bvCancel" class="btn">Hủy</button>
      </div>
    </form>

    <div id="bvListAdmin" class="rows"></div>
  </section>

  <!-- CÀI ĐẶT & DỮ LIỆU -->
  <section id="tab-settings" class="panel" hidden>
    <h2>Đổi mật khẩu</h2>
    <form id="passForm" class="editor editor-static">
      <label>Mật khẩu hiện tại
        <input type="password" id="passCur" required>
      </label>
      <label>Mật khẩu mới
        <input type="password" id="passNew" required minlength="6" placeholder="Ít nhất 6 ký tự">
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
      <p>Dung lượng dữ liệu (ước tính): <b id="settingsDungLuong">0 KB</b>
      <span class="hint-inline">(lưu trong MySQL, ảnh tải lên đã tự thu nhỏ)</span></p>
      <div class="quick">
        <button type="button" id="btnExport" class="btn btn-primary">Xuất JSON dự phòng</button>
        <label class="btn" for="fileImport">Nhập JSON từ file</label>
        <input type="file" id="fileImport" accept="application/json,.json" hidden>
        <button type="button" id="btnReset" class="btn btn-danger">Khôi phục dữ liệu mẫu</button>
      </div>
      <p class="hint-inline">Nhập JSON sẽ thay thế toàn bộ sản phẩm &amp; bài viết hiện tại trong MySQL.</p>
    </div>
  </section>
</main>

<div id="confirmModal" class="modal" hidden>
  <div class="modal-card">
    <p id="confirmText"></p>
    <div class="form-actions">
      <button type="button" id="confirmYes" class="btn btn-danger">Đồng ý</button>
      <button type="button" id="confirmNo" class="btn">Hủy</button>
    </div>
  </div>
</div>

<div id="toast" class="toast" hidden></div>

</body>
</html>
