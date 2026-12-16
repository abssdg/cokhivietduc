/* Khách hàng: đổi trạng thái */
(function () {
  var A = window.Admin;
  if (!A) return;
  var toast = A.toast;

  A.khoiTao.push(function () {
    // Trang khách hàng: đổi trạng thái là lưu ngay (không cần nút Cập nhật).
    // - Gửi nền, chỉ báo "đã cập nhật" khi máy chủ xác nhận (JSON success).
    // - Không khóa ô chọn (để không mất focus khi dùng bàn phím); đổi tiếp
    //   trong lúc đang gửi thì gửi lại giá trị cuối cùng sau khi xong.
    // - Lỗi thì trả ô về giá trị đã lưu gần nhất.
    document.querySelectorAll(".form-cap select[name='trangThai']").forEach(function (sel) {
      var daLuu = sel.value, dangGui = false;
      var LOI_CHUNG = "Không cập nhật được trạng thái. Vui lòng thử lại.";

      function gui() {
        if (dangGui || sel.value === daLuu) return;
        var muon = sel.value;
        dangGui = true;
        sel.setAttribute("aria-busy", "true");
        var fd = new FormData(sel.form);
        fd.set("trangThai", muon);
        fetch(sel.form.action, {
          method: "POST", body: fd, credentials: "same-origin",
          headers: { "X-Requested-With": "fetch", "Accept": "application/json" }
        }).then(function (r) {
          return r.json().catch(function () { return null; }).then(function (d) {
            if (!r.ok || !d || d.success !== true) {
              var loi = new Error((d && d.message) || LOI_CHUNG);
              loi.tuMayChu = true;
              throw loi;
            }
            return d;
          });
        }).then(function (d) {
          daLuu = d.data.trangThai;
          document.dispatchEvent(new CustomEvent("admin:khach-doi-trang-thai", { detail: d.data }));
          if (sel.value === daLuu) toast(d.message);
        }).catch(function (e) {
          sel.value = daLuu;
          toast(e && e.tuMayChu ? e.message : LOI_CHUNG);
        }).then(function () {
          dangGui = false;
          sel.removeAttribute("aria-busy");
          if (sel.value !== daLuu) gui();
        });
      }

      sel.addEventListener("change", gui);
    });
  });
})();
