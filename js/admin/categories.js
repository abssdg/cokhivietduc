/* Danh mục sản phẩm */
(function () {
  var A = window.Admin;
  if (!A) return;
  var $ = A.$;
  var ganSuKien = A.ganSuKien;
  var toast = A.toast;
  var hoiXacNhan = A.hoiXacNhan;
  var taiAnhLenServer = A.taiAnhLenServer;

  A.khoiTao.push(function () {
    // Trang danh mục: xác nhận trước khi xóa qua hộp thoại chung
    document.querySelectorAll(".form-xoa-danhmuc").forEach(function (form) {
      form.addEventListener("submit", function (e) {
        e.preventDefault();
        var ten = form.getAttribute("data-ten") || "danh mục này";
        hoiXacNhan('Xóa danh mục "' + ten + '"? Hành động này không thể hoàn tác.', "Xóa").then(function (ok) {
          if (ok) form.submit();
        });
      });
    });

    // Trang danh mục: Thêm/Sửa mở hộp thoại nhập tên + ảnh đại diện
    (function () {
      var modal = $("catModal");
      if (!modal) return;
      var titleEl = $("catModalTitle"), submitBtn = $("catSubmitBtn");
      var hanhDongEl = $("catHanhDong"), idEl = $("catId"), tenEl = $("catTen");
      var urlEl = $("catAnhUrl"), fileEl = $("catFile"), preview = $("catPreview");

      function moModal() {
        modal.hidden = false;
        if (tenEl) setTimeout(function () { tenEl.focus(); }, 30);
      }
      function dongModal() { modal.hidden = true; }
      function dienAnh(duongDan) {
        if (urlEl) urlEl.value = duongDan || "";
        if (preview) {
          preview.src = duongDan || "";
          preview.hidden = !duongDan;
        }
      }

      ganSuKien("btnThemDanhMuc", "click", function () {
        if (hanhDongEl) hanhDongEl.value = "them";
        if (idEl) idEl.value = "";
        if (tenEl) tenEl.value = "";
        if (fileEl) fileEl.value = "";
        dienAnh("");
        if (titleEl) titleEl.textContent = "Thêm danh mục";
        if (submitBtn) submitBtn.textContent = "Thêm danh mục";
        moModal();
      });

      document.querySelectorAll(".cat-btn-sua").forEach(function (btn) {
        btn.addEventListener("click", function () {
          var row = btn.closest("tr");
          if (!row) return;
          if (hanhDongEl) hanhDongEl.value = "sua";
          if (idEl) idEl.value = row.getAttribute("data-id") || "";
          if (tenEl) tenEl.value = row.getAttribute("data-ten") || "";
          if (fileEl) fileEl.value = "";
          dienAnh(row.getAttribute("data-anh") || "");
          if (titleEl) titleEl.textContent = "Sửa danh mục";
          if (submitBtn) submitBtn.textContent = "Lưu";
          moModal();
        });
      });

      ganSuKien("catCancelBtn", "click", dongModal);
      modal.addEventListener("click", function (e) { if (e.target === modal) dongModal(); });
      modal.addEventListener("keydown", function (e) { if (e.key === "Escape") dongModal(); });

      if (fileEl) {
        fileEl.addEventListener("change", function () {
          if (!fileEl.files || !fileEl.files[0]) return;
          toast("Đang tải ảnh lên...");
          if (submitBtn) submitBtn.disabled = true; // chờ upload xong mới cho lưu
          taiAnhLenServer(fileEl.files[0], tenEl ? tenEl.value : "").then(function (d) {
            dienAnh(d.url || "");
            toast("Đã tải ảnh lên thư mục uploads.");
          }).catch(function (err) {
            toast(err.message || "Không tải được ảnh lên.");
          }).then(function () {
            if (submitBtn) submitBtn.disabled = false;
          });
        });
      }
      if (urlEl) {
        urlEl.addEventListener("input", function () { dienAnh(urlEl.value.trim()); });
      }
    })();
  });
})();
