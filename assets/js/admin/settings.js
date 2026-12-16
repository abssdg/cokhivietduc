/* Cài đặt: mật khẩu & dữ liệu */
(function () {
  var A = window.Admin;
  if (!A) return;
  var D = A.D;
  var $ = A.$;
  var ganSuKien = A.ganSuKien;
  var chuyenKemThongBao = A.chuyenKemThongBao;
  var toast = A.toast;
  var baoLoi = A.baoLoi;
  var hoiXacNhan = A.hoiXacNhan;
  var doiMatKhauAPI = A.doiMatKhauAPI;

  /* ---------- Cài đặt: mật khẩu & dữ liệu ---------- */

  ganSuKien("passForm", "submit", function (e) {
    e.preventDefault();
    baoLoi("passError", "");
    if ($("passOk")) $("passOk").hidden = true;
    var moi = $("passNew").value, nhapLai = $("passNew2").value;
    if (moi.length < 8) { baoLoi("passError", "Mật khẩu mới cần ít nhất 8 ký tự."); return; }
    if (moi !== nhapLai) { baoLoi("passError", "Mật khẩu mới nhập lại không khớp."); return; }

    doiMatKhauAPI($("passCur").value, moi).then(function () {
      $("passForm").reset();
      if ($("passOk")) $("passOk").hidden = false;
      toast("Đã đổi mật khẩu.");
      if (/[?&]doimk=1/.test(location.search)) {
        chuyenKemThongBao("/admin/", "Đã đổi mật khẩu.");
      }
    }).catch(function (err) {
      baoLoi("passError", err.message || "Không đổi được mật khẩu.");
    });
  });

  function xuatJSON() {
    var blob = new Blob([D.xuatJSON()], { type: "application/json" });
    var a = document.createElement("a");
    a.href = URL.createObjectURL(blob);
    a.download = "inox-vietduc-du-lieu.json";
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(function () { URL.revokeObjectURL(a.href); }, 1000);
    toast("Đã xuất file dữ liệu dự phòng.");
  }
  ganSuKien("btnExport", "click", xuatJSON);

  ganSuKien("fileImport", "change", function () {
    var f = $("fileImport").files && $("fileImport").files[0];
    if (!f) return;
    var reader = new FileReader();
    reader.onload = function () {
      D.nhapJSONLenServer(String(reader.result)).then(function () {
        toast("Đã nhập dữ liệu vào MySQL từ file.");
      }).catch(function (err) {
        toast("Không nhập được file: " + err.message);
      }).then(function () {
        $("fileImport").value = "";
      });
    };
    reader.readAsText(f);
  });

  ganSuKien("btnReset", "click", function () {
    hoiXacNhan("Khôi phục toàn bộ sản phẩm & bài viết trong MySQL về dữ liệu mẫu? Dữ liệu đang sửa sẽ bị thay thế.", "Khôi phục").then(function (ok) {
      if (!ok) return;
      return D.khoiPhucMauTrenServer().then(function () {
        toast("Đã khôi phục dữ liệu mẫu trong MySQL.");
      }).catch(function (err) {
        toast(err.message || "Không khôi phục được dữ liệu mẫu.");
      });
    });
  });
})();
