/* Banner trang chủ */
(function () {
  var A = window.Admin;
  if (!A) return;
  var $ = A.$;
  var toast = A.toast;
  var hoiXacNhan = A.hoiXacNhan;
  var taiAnhLenServer = A.taiAnhLenServer;

  A.khoiTao.push(function () {
    // Trang thêm/sửa banner (/admin/banner/add.php, edit.php):
    // kéo thả / chọn ảnh để tải lên, kiểm tra kích thước ảnh theo vị trí,
    // đếm ký tự tiêu đề và nhắc khi rời trang mà chưa lưu.
    (function () {
      var form = $("bnForm");
      if (!form) return;
      var urlEl = $("bnUrl"), fileEl = $("bnFile"), preview = $("bnPreview"), drop = $("bnDrop");
      var sizeHint = $("bnSizeHint"), info = $("bnImgInfo"), submitBtn = $("bnSubmitBtn");
      var tieuDeEl = $("bnTieuDe"), demEl = $("bnTieuDeDem"), trangThai = $("bnTrangThai");
      var daSua = false, dangGui = false;

      function viTri() {
        var r = form.querySelector('input[name="vi_tri"]:checked');
        return r ? r.value : "slider";
      }
      function kichThuoc() {
        var v = (form.getAttribute("data-kt-" + viTri()) || "1600x1000").split("x");
        return { w: +v[0], h: +v[1] };
      }
      function kiemTraAnh() {
        if (!info) return;
        if (!preview || preview.hidden || !preview.naturalWidth) { info.textContent = ""; info.className = "bn-img-info"; return; }
        var w = preview.naturalWidth, h = preview.naturalHeight, kt = kichThuoc();
        var lech = Math.abs(w / h - kt.w / kt.h) / (kt.w / kt.h);
        var loi = [];
        if (w < kt.w * 0.75) loi.push("nhỏ hơn khuyên dùng, có thể bị mờ");
        if (lech > 0.08) loi.push("khác tỉ lệ, phần ngoài khung sẽ bị cắt");
        info.textContent = "Ảnh " + w + " × " + h + " px" + (loi.length ? " · " + loi.join(", ") : " · đúng kích thước");
        info.className = "bn-img-info " + (loi.length ? "is-warn" : "is-ok");
      }
      function xemTruoc(duongDan) {
        if (!preview) return;
        preview.hidden = !duongDan;
        if (duongDan) preview.src = duongDan; else preview.removeAttribute("src");
        if (drop) drop.classList.toggle("is-empty", !duongDan);
        kiemTraAnh();
      }
      function doiViTri() {
        var kt = kichThuoc();
        form.setAttribute("data-vi-tri", viTri());
        if (sizeHint) sizeHint.textContent = "Khuyên dùng " + kt.w + " × " + kt.h + " px";
        kiemTraAnh();
      }
      function danhDauDaSua() {
        daSua = true;
        if (trangThai) { trangThai.textContent = "Có thay đổi chưa lưu"; trangThai.classList.add("is-dirty"); }
      }
      function taiLen(file) {
        if (!file) return;
        if (!/^image\//.test(file.type)) { toast("Chỉ nhận file ảnh (JPG, PNG, WebP, GIF)."); return; }
        if (drop) drop.classList.add("is-loading");
        if (submitBtn) submitBtn.disabled = true; // chờ upload xong mới cho lưu
        taiAnhLenServer(file, tieuDeEl ? tieuDeEl.value : "").then(function (d) {
          if (urlEl) urlEl.value = d.url || "";
          xemTruoc(d.url || "");
          danhDauDaSua();
          toast(d.daCo ? "Ảnh này đã có trên máy chủ, dùng lại file cũ." : "Đã tải ảnh lên.");
        }).catch(function (err) {
          toast(err.message || "Không tải được ảnh lên.");
        }).then(function () {
          if (drop) drop.classList.remove("is-loading");
          if (submitBtn) submitBtn.disabled = false;
          if (fileEl) fileEl.value = "";
        });
      }

      if (preview) preview.addEventListener("load", kiemTraAnh);
      if (preview) preview.addEventListener("error", function () {
        if (info) { info.textContent = "Không mở được ảnh từ đường dẫn này."; info.className = "bn-img-info is-warn"; }
      });
      if (preview && preview.complete) kiemTraAnh();
      form.querySelectorAll('input[name="vi_tri"]').forEach(function (r) {
        r.addEventListener("change", function () { doiViTri(); danhDauDaSua(); });
      });
      doiViTri();

      if (fileEl) fileEl.addEventListener("change", function () { taiLen(fileEl.files && fileEl.files[0]); });
      if (drop) {
        ["dragenter", "dragover"].forEach(function (ev) {
          drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add("is-over"); });
        });
        ["dragleave", "drop"].forEach(function (ev) {
          drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove("is-over"); });
        });
        drop.addEventListener("drop", function (e) {
          taiLen(e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]);
        });
      }
      if (urlEl) urlEl.addEventListener("input", function () { xemTruoc(urlEl.value.trim()); danhDauDaSua(); });
      if (tieuDeEl && demEl) {
        tieuDeEl.addEventListener("input", function () {
          demEl.textContent = tieuDeEl.value.length + "/150";
          danhDauDaSua();
        });
      }
      if ($("bnLienKet")) $("bnLienKet").addEventListener("input", danhDauDaSua);

      form.addEventListener("submit", function () { dangGui = true; });
      window.addEventListener("beforeunload", function (e) {
        if (daSua && !dangGui && !window.bnBoQuaNhacRoiTrang) { e.preventDefault(); e.returnValue = ""; }
      });
    })();

    // Xóa banner (ở danh sách hoặc trang sửa): hỏi lại trước khi xóa
    document.querySelectorAll(".form-xoa-banner").forEach(function (form) {
      form.addEventListener("submit", function (e) {
        e.preventDefault();
        var ten = form.getAttribute("data-ten") || "banner này";
        hoiXacNhan('Xóa banner "' + ten + '"? Hành động này không thể hoàn tác.', "Xóa").then(function (ok) {
          if (!ok) return;
          window.bnBoQuaNhacRoiTrang = true; // đã xác nhận xóa: không hỏi "rời trang" nữa
          form.submit();
        });
      });
    });
  });
})();
