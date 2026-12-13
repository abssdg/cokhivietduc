/* =========================================================
   TRANG QUẢN TRỊ — page/admin.html
   ---------------------------------------------------------
   - Đăng nhập 1 tài khoản (mặc định admin/admin123), đổi được
     mật khẩu trong Cài đặt. Mật khẩu lưu dạng băm SHA-256
     kèm muối ngẫu nhiên trong localStorage.
   - Quản lí sản phẩm & bài viết, lưu qua InoxData (site-data.js).
   - Ảnh tải lên được thu nhỏ còn tối đa 1280px trước khi lưu.
   LƯU Ý: đây là khóa giao diện phía trình duyệt, không thay
   thế được đăng nhập phía máy chủ.
   ========================================================= */
(function () {
  if (!window.InoxData) return;
  var D = window.InoxData;
  var esc = D.esc;

  var AUTH_KEY = "inox_admin_auth_v1";
  var SES_KEY = "inox_admin_session";
  var MAC_KHAU_MAC_DINH = "admin123";

  function $(id) { return document.getElementById(id); }

  /* ---------- Băm mật khẩu ---------- */

  function ngauNhienHex(n) {
    var b = new Uint8Array(n);
    (window.crypto || {}).getRandomValues ? crypto.getRandomValues(b) : b.forEach(function (_, i) { b[i] = i * 37 % 256; });
    return Array.prototype.map.call(b, function (x) { return ("0" + x.toString(16)).slice(-2); }).join("");
  }

  function bamMatKhau(text) {
    if (window.crypto && crypto.subtle) {
      return crypto.subtle.digest("SHA-256", new TextEncoder().encode(text))
        .then(function (buf) {
          return Array.prototype.map.call(new Uint8Array(buf), function (x) {
            return ("0" + x.toString(16)).slice(-2);
          }).join("");
        });
    }
    // Dự phòng khi không có crypto.subtle (mở bằng file://, http cũ...)
    var h = 5381;
    for (var i = 0; i < text.length; i++) h = ((h << 5) + h + text.charCodeAt(i)) >>> 0;
    return Promise.resolve("fb" + h.toString(16));
  }

  function layAuth() {
    try { return JSON.parse(localStorage.getItem(AUTH_KEY) || "null"); }
    catch (e) { return null; }
  }

  function luuAuth(auth) {
    try { localStorage.setItem(AUTH_KEY, JSON.stringify(auth)); } catch (e) {}
  }

  var authSanSang = (function () {
    var auth = layAuth();
    if (auth && auth.passHash) return Promise.resolve(auth);
    var salt = ngauNhienHex(16);
    return bamMatKhau(salt + ":" + MAC_KHAU_MAC_DINH).then(function (hash) {
      var moi = { user: "admin", salt: salt, passHash: hash, macDinh: true };
      luuAuth(moi);
      return moi;
    });
  })();

  function kiemTraDangNhap(user, pass) {
    return authSanSang.then(function (auth) {
      return bamMatKhau(auth.salt + ":" + pass).then(function (hash) {
        return user.trim() === auth.user && hash === auth.passHash ? auth : null;
      });
    });
  }

  /* ---------- Giao diện: thông báo ---------- */

  var toastTimer = null;
  function toast(msg) {
    var t = $("toast");
    t.textContent = msg;
    t.hidden = false;
    t.classList.add("show");
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () {
      t.classList.remove("show");
      t.hidden = true;
    }, 3200);
  }

  function baoLoi(formErrId, msg) {
    var el = $(formErrId);
    if (!el) return;
    el.textContent = msg || "";
    el.hidden = !msg;
  }

  /* Hộp thoại xác nhận riêng (thay confirm() mặc định,
     vốn bị chặn/auto-hủy trong một số webview) */
  var confirmResolve = null;
  function hoiXacNhan(text, nutDongY) {
    return new Promise(function (resolve) {
      confirmResolve = resolve;
      $("confirmText").textContent = text;
      $("confirmYes").textContent = nutDongY || "Đồng ý";
      $("confirmModal").hidden = false;
      $("confirmNo").focus();
    });
  }
  function dongXacNhan(dongY) {
    $("confirmModal").hidden = true;
    if (confirmResolve) { confirmResolve(dongY); confirmResolve = null; }
  }
  $("confirmYes").addEventListener("click", function () { dongXacNhan(true); });
  $("confirmNo").addEventListener("click", function () { dongXacNhan(false); });
  $("confirmModal").addEventListener("keydown", function (e) {
    if (e.key === "Escape") dongXacNhan(false);
  });

  /* ---------- Ảnh: chọn file -> thu nhỏ -> dataURL ---------- */

  function thuNhoAnh(file) {
    return new Promise(function (resolve, reject) {
      var reader = new FileReader();
      reader.onload = function () {
        var img = new Image();
        img.onload = function () {
          var MAX = 1280;
          var w = img.naturalWidth, h = img.naturalHeight;
          if (!w || !h) { resolve(reader.result); return; }
          var scale = Math.min(1, MAX / Math.max(w, h));
          var canvas = document.createElement("canvas");
          canvas.width = Math.round(w * scale);
          canvas.height = Math.round(h * scale);
          var ctx = canvas.getContext("2d");
          ctx.fillStyle = "#ffffff";
          ctx.fillRect(0, 0, canvas.width, canvas.height);
          ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
          resolve(canvas.toDataURL("image/jpeg", 0.85));
        };
        img.onerror = reject;
        img.src = reader.result;
      };
      reader.onerror = reject;
      reader.readAsDataURL(file);
    });
  }

  function ganAnh(fileId, urlId, previewId) {
    var fileEl = $(fileId), urlEl = $(urlId), prev = $(previewId);
    function capNhatPrev() {
      var v = urlEl.value.trim();
      if (v) { prev.src = v; prev.hidden = false; }
      else prev.hidden = true;
    }
    fileEl.addEventListener("change", function () {
      if (!fileEl.files || !fileEl.files[0]) return;
      thuNhoAnh(fileEl.files[0]).then(function (dataUrl) {
        urlEl.value = dataUrl;
        capNhatPrev();
        toast("Đã thêm ảnh (đã thu nhỏ để lưu trữ).");
      }).catch(function () {
        toast("Không đọc được file ảnh này.");
      });
    });
    urlEl.addEventListener("input", capNhatPrev);
    return capNhatPrev;
  }

  var capNhatPrevSP = ganAnh("spAnhFile", "spAnhUrl", "spAnhPreview");
  var capNhatPrevBV = ganAnh("bvAnhFile", "bvAnhUrl", "bvAnhPreview");

  /* ---------- Danh mục ---------- */

  function chonDanhMucLayTu(list) {
    var set = D.DANH_MUC.slice();
    (list || []).forEach(function (sp) {
      if (sp.danhMuc && set.indexOf(sp.danhMuc) === -1) set.push(sp.danhMuc);
    });
    return set;
  }

  function dienSelectDanhMuc(selectEl, list, themTatCa) {
    selectEl.innerHTML = "";
    if (themTatCa) {
      var o = document.createElement("option");
      o.value = ""; o.textContent = "Tất cả danh mục";
      selectEl.appendChild(o);
    }
    chonDanhMucLayTu(list).forEach(function (ten) {
      var opt = document.createElement("option");
      opt.value = ten; opt.textContent = ten;
      selectEl.appendChild(opt);
    });
  }

  function idMoi(base, danhSach) {
    var goc = D.slugify(base);
    var id = goc, i = 2;
    var tonTai = {};
    danhSach.forEach(function (x) { tonTai[x.id] = true; });
    while (tonTai[id]) id = goc + "-" + (i++);
    return id;
  }

  /* ---------- SẢN PHẨM ---------- */

  function renderSP() {
    var list = D.laySP();
    dienSelectDanhMuc($("spCatFilter"), list, true);
    dienSelectDanhMuc($("spDanhMuc"), list, false);

    var tuKhoa = $("spSearch").value.trim().toLowerCase();
    var cat = $("spCatFilter").value;
    var loc = list.filter(function (sp) {
      if (cat && sp.danhMuc !== cat) return false;
      if (tuKhoa && (sp.ten + " " + sp.gia + " " + sp.danhMuc).toLowerCase().indexOf(tuKhoa) === -1) return false;
      return true;
    });

    $("spListAdmin").innerHTML = loc.length ? loc.map(function (sp) {
      return '<div class="row-item">' +
        '<img class="thumb" src="' + esc(sp.anh) + '" alt="">' +
        '<div class="row-main">' +
          "<b>" + esc(sp.ten) + "</b>" +
          '<span>' + esc(sp.danhMuc) + (sp.nhan ? " · " + esc(sp.nhan) : "") +
          (sp.noiBat ? " · nổi bật trang chủ" : "") + "</span>" +
          '<span class="gia">' + esc(sp.gia || "Chưa có giá") + "</span>" +
        "</div>" +
        '<div class="row-actions">' +
          '<a class="btn btn-small" target="_blank" rel="noopener" href="chitietsp.html?id=' + encodeURIComponent(sp.id) + '">Xem</a>' +
          '<button type="button" class="btn btn-small" data-sp-edit="' + esc(sp.id) + '">Sửa</button>' +
          '<button type="button" class="btn btn-small btn-danger" data-sp-del="' + esc(sp.id) + '">Xóa</button>' +
        "</div></div>";
    }).join("") : '<p class="empty">Chưa có sản phẩm nào khớp. Bấm “+ Thêm sản phẩm” để tạo.</p>';
  }

  function moFormSP(sp) {
    $("spFormTitle").textContent = sp ? "Sửa sản phẩm" : "Thêm sản phẩm";
    $("spId").value = sp ? sp.id : "";
    $("spTen").value = sp ? sp.ten : "";
    $("spGia").value = sp ? sp.gia : "";
    dienSelectDanhMuc($("spDanhMuc"), D.laySP(), false);
    if (sp) {
      $("spDanhMuc").value = sp.danhMuc;
      if ($("spDanhMuc").value !== sp.danhMuc) {
        var o = document.createElement("option");
        o.value = sp.danhMuc; o.textContent = sp.danhMuc;
        $("spDanhMuc").appendChild(o); $("spDanhMuc").value = sp.danhMuc;
      }
    }
    $("spNhan").value = sp ? (sp.nhan || "") : "";
    $("spAnhUrl").value = sp ? sp.anh : "";
    $("spAnhFile").value = "";
    capNhatPrevSP();
    $("spMoTa").value = sp ? sp.moTa : "";
    $("spThongSo").value = sp ? (sp.thongSo || []).join("\n") : "";
    $("spNoiDung").value = sp ? sp.noiDung : "";
    $("spNoiBat").checked = sp ? !!sp.noiBat : true;
    baoLoi("spFormError", "");
    $("spForm").hidden = false;
    $("spTen").focus();
  }

  $("spForm").addEventListener("submit", function (e) {
    e.preventDefault();
    var ten = $("spTen").value.trim();
    if (!ten) { baoLoi("spFormError", "Hãy nhập tên sản phẩm."); return; }

    var list = D.laySP();
    var idCu = $("spId").value;
    var cu = null;
    list.forEach(function (x) { if (x.id === idCu) cu = x; });

    var sp = {
      id: cu ? cu.id : idMoi(ten, list),
      ten: ten,
      gia: $("spGia").value.trim(),
      anh: $("spAnhUrl").value.trim() || "../assets/images/chup-hut-khoi.png",
      anhPhu: cu ? (cu.anhPhu || []) : [],
      nhan: $("spNhan").value,
      danhMuc: $("spDanhMuc").value || "Sản phẩm khác",
      noiBat: $("spNoiBat").checked,
      macDinh: cu ? !!cu.macDinh : false,
      moTa: $("spMoTa").value.trim(),
      thongSo: $("spThongSo").value.split("\n").map(function (x) { return x.trim(); }).filter(Boolean),
      noiDung: $("spNoiDung").value.trim()
    };

    if (cu) {
      list = list.map(function (x) { return x.id === cu.id ? sp : x; });
    } else {
      list.unshift(sp);
    }

    if (!D.luuSP(list)) {
      baoLoi("spFormError", "Không lưu được: hết dung lượng trình duyệt (thường do ảnh quá lớn). Hãy xuất JSON dự phòng rồi dùng ảnh theo link thay thế.");
      return;
    }
    $("spForm").hidden = true;
    renderSP(); capNhatThongKe();
    toast("Đã lưu sản phẩm “" + ten + "”.");
  });

  $("spCancel").addEventListener("click", function () { $("spForm").hidden = true; });
  $("spAdd").addEventListener("click", function () { moFormSP(null); });
  $("spSearch").addEventListener("input", renderSP);
  $("spCatFilter").addEventListener("change", renderSP);
  $("spListAdmin").addEventListener("click", function (e) {
    var editBtn = e.target.closest("[data-sp-edit]");
    var delBtn = e.target.closest("[data-sp-del]");
    if (editBtn) {
      var sp = D.timSP(editBtn.getAttribute("data-sp-edit"));
      if (sp) moFormSP(sp);
    } else if (delBtn) {
      var id = delBtn.getAttribute("data-sp-del");
      var sp2 = D.timSP(id);
      if (!sp2) return;
      hoiXacNhan("Xóa sản phẩm “" + sp2.ten + "”?", "Xóa").then(function (ok) {
        if (!ok) return;
        D.luuSP(D.laySP().filter(function (x) { return x.id !== id; }));
        renderSP(); capNhatThongKe();
        toast("Đã xóa sản phẩm.");
      });
    }
  });

  /* ---------- BÀI VIẾT ---------- */

  function renderBV() {
    var list = D.layBV();
    var tuKhoa = $("bvSearch").value.trim().toLowerCase();
    var loc = list.filter(function (bv) {
      return !tuKhoa || (bv.tieuDe + " " + bv.chuyenMuc).toLowerCase().indexOf(tuKhoa) !== -1;
    });

    $("bvListAdmin").innerHTML = loc.length ? loc.map(function (bv) {
      return '<div class="row-item">' +
        '<img class="thumb" src="' + esc(bv.anh) + '" alt="">' +
        '<div class="row-main">' +
          "<b>" + esc(bv.tieuDe) + "</b>" +
          '<span>' + esc(bv.chuyenMuc) + " · " + esc(D.dinhDangNgay(bv.ngay)) + "</span>" +
        "</div>" +
        '<div class="row-actions">' +
          '<a class="btn btn-small" target="_blank" rel="noopener" href="chitietbaiviet.html?id=' + encodeURIComponent(bv.id) + '">Xem</a>' +
          '<button type="button" class="btn btn-small" data-bv-edit="' + esc(bv.id) + '">Sửa</button>' +
          '<button type="button" class="btn btn-small btn-danger" data-bv-del="' + esc(bv.id) + '">Xóa</button>' +
        "</div></div>";
    }).join("") : '<p class="empty">Chưa có bài viết nào. Bấm “+ Viết bài mới” để tạo.</p>';
  }

  function moFormBV(bv) {
    $("bvFormTitle").textContent = bv ? "Sửa bài viết" : "Viết bài mới";
    $("bvId").value = bv ? bv.id : "";
    $("bvTieuDe").value = bv ? bv.tieuDe : "";
    var homNay = new Date();
    var iso = homNay.getFullYear() + "-" +
      String(homNay.getMonth() + 1).padStart(2, "0") + "-" +
      String(homNay.getDate()).padStart(2, "0");
    $("bvNgay").value = bv ? bv.ngay : iso;
    $("bvChuyenMuc").value = bv ? bv.chuyenMuc : "";
    $("bvTags").value = bv ? (bv.tags || []).join(", ") : "";
    $("bvAnhUrl").value = bv ? bv.anh : "";
    $("bvAnhFile").value = "";
    capNhatPrevBV();
    $("bvTomTat").value = bv ? bv.tomTat : "";
    $("bvNoiDung").value = bv ? bv.noiDung : "";
    baoLoi("bvFormError", "");
    $("bvForm").hidden = false;
    $("bvTieuDe").focus();
  }

  $("bvForm").addEventListener("submit", function (e) {
    e.preventDefault();
    var tieuDe = $("bvTieuDe").value.trim();
    if (!tieuDe) { baoLoi("bvFormError", "Hãy nhập tiêu đề bài viết."); return; }

    var list = D.layBV();
    var idCu = $("bvId").value;
    var cu = null;
    list.forEach(function (x) { if (x.id === idCu) cu = x; });

    var bv = {
      id: cu ? cu.id : idMoi(tieuDe, list),
      tieuDe: tieuDe,
      chuyenMuc: $("bvChuyenMuc").value.trim() || "Tin tức",
      ngay: $("bvNgay").value || "",
      anh: $("bvAnhUrl").value.trim() || "../assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc-chitiet.png",
      tomTat: $("bvTomTat").value.trim(),
      tags: $("bvTags").value.split(",").map(function (x) { return x.trim(); }).filter(Boolean),
      macDinh: cu ? !!cu.macDinh : false,
      noiDung: $("bvNoiDung").value.trim()
    };

    if (cu) {
      list = list.map(function (x) { return x.id === cu.id ? bv : x; });
    } else {
      list.unshift(bv);
    }

    if (!D.luuBV(list)) {
      baoLoi("bvFormError", "Không lưu được: hết dung lượng trình duyệt (thường do ảnh quá lớn).");
      return;
    }
    $("bvForm").hidden = true;
    renderBV(); capNhatThongKe();
    toast("Đã lưu bài viết “" + tieuDe + "”.");
  });

  $("bvCancel").addEventListener("click", function () { $("bvForm").hidden = true; });
  $("bvAdd").addEventListener("click", function () { moFormBV(null); });
  $("bvSearch").addEventListener("input", renderBV);
  $("bvListAdmin").addEventListener("click", function (e) {
    var editBtn = e.target.closest("[data-bv-edit]");
    var delBtn = e.target.closest("[data-bv-del]");
    if (editBtn) {
      var bv = D.timBV(editBtn.getAttribute("data-bv-edit"));
      if (bv) moFormBV(bv);
    } else if (delBtn) {
      var id = delBtn.getAttribute("data-bv-del");
      var bv2 = D.timBV(id);
      if (!bv2) return;
      hoiXacNhan("Xóa bài viết “" + bv2.tieuDe + "”?", "Xóa").then(function (ok) {
        if (!ok) return;
        D.luuBV(D.layBV().filter(function (x) { return x.id !== id; }));
        renderBV(); capNhatThongKe();
        toast("Đã xóa bài viết.");
      });
    }
  });

  /* ---------- Thống kê & chuyển tab ---------- */

  function dungLuongText() {
    var kb = D.dungLuong() / 1024;
    return kb >= 1024 ? (kb / 1024).toFixed(2) + " MB" : kb.toFixed(1) + " KB";
  }

  function capNhatThongKe() {
    $("statSP").textContent = D.laySP().length;
    $("statBV").textContent = D.layBV().length;
    $("statDungLuong").textContent = dungLuongText();
    var sd = $("settingsDungLuong");
    if (sd) sd.textContent = dungLuongText();
  }

  document.querySelectorAll(".tab").forEach(function (btn) {
    btn.addEventListener("click", function () {
      document.querySelectorAll(".tab").forEach(function (b) {
        b.classList.toggle("is-active", b === btn);
      });
      ["overview", "products", "news", "settings"].forEach(function (ten) {
        $("tab-" + ten).hidden = ten !== btn.getAttribute("data-tab");
      });
    });
  });

  document.querySelectorAll("[data-goto]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var tab = document.querySelector('.tab[data-tab="' + btn.getAttribute("data-goto") + '"]');
      if (tab) tab.click();
    });
  });

  /* ---------- Cài đặt: mật khẩu & dữ liệu ---------- */

  $("passForm").addEventListener("submit", function (e) {
    e.preventDefault();
    baoLoi("passError", "");
    $("passOk").hidden = true;
    var moi = $("passNew").value, nhapLai = $("passNew2").value;
    if (moi.length < 6) { baoLoi("passError", "Mật khẩu mới cần ít nhất 6 ký tự."); return; }
    if (moi !== nhapLai) { baoLoi("passError", "Mật khẩu mới nhập lại không khớp."); return; }

    kiemTraDangNhap(layAuth().user, $("passCur").value).then(function (auth) {
      if (!auth) { baoLoi("passError", "Mật khẩu hiện tại không đúng."); return null; }
      var salt = ngauNhienHex(16);
      return bamMatKhau(salt + ":" + moi).then(function (hash) {
        luuAuth({ user: auth.user, salt: salt, passHash: hash, macDinh: false });
        $("passForm").reset();
        $("passOk").hidden = false;
        $("defaultHint").hidden = true;
        toast("Đã đổi mật khẩu.");
      });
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
  $("btnExport").addEventListener("click", xuatJSON);
  $("btnExportTop").addEventListener("click", xuatJSON);

  $("fileImport").addEventListener("change", function () {
    var f = $("fileImport").files && $("fileImport").files[0];
    if (!f) return;
    var reader = new FileReader();
    reader.onload = function () {
      try {
        D.nhapJSON(String(reader.result));
        renderSP(); renderBV(); capNhatThongKe();
        toast("Đã nhập dữ liệu từ file.");
      } catch (err) {
        toast("Không nhập được file: " + err.message);
      }
      $("fileImport").value = "";
    };
    reader.readAsText(f);
  });

  $("btnReset").addEventListener("click", function () {
    hoiXacNhan("Khôi phục toàn bộ sản phẩm & bài viết về dữ liệu mẫu? Dữ liệu đang sửa trên trình duyệt này sẽ bị thay thế.", "Khôi phục").then(function (ok) {
      if (!ok) return;
      D.khoiPhucMau();
      $("spForm").hidden = true;
      $("bvForm").hidden = true;
      renderSP(); renderBV(); capNhatThongKe();
      toast("Đã khôi phục dữ liệu mẫu.");
    });
  });

  /* ---------- Đăng nhập / đăng xuất ---------- */

  function hienThiUngDung() {
    $("loginView").hidden = true;
    $("adminApp").hidden = false;
    renderSP(); renderBV(); capNhatThongKe();
  }

  function hienThiDangNhap() {
    $("adminApp").hidden = true;
    $("loginView").hidden = false;
    var auth = layAuth();
    $("defaultHint").hidden = !(auth && auth.macDinh);
    $("loginPass").value = "";
    $("loginUser").focus();
  }

  $("loginForm").addEventListener("submit", function (e) {
    e.preventDefault();
    baoLoi("loginError", "");
    kiemTraDangNhap($("loginUser").value, $("loginPass").value).then(function (auth) {
      if (!auth) {
        baoLoi("loginError", "Tên đăng nhập hoặc mật khẩu không đúng.");
        $("loginPass").value = "";
        $("loginPass").focus();
        return;
      }
      try { sessionStorage.setItem(SES_KEY, "1"); } catch (err) {}
      hienThiUngDung();
      toast("Đăng nhập thành công.");
    });
  });

  $("btnLogout").addEventListener("click", function () {
    try { sessionStorage.removeItem(SES_KEY); } catch (e) {}
    location.reload();
  });

  /* ---------- Khởi tạo ---------- */

  var daDangNhap = false;
  try { daDangNhap = sessionStorage.getItem(SES_KEY) === "1"; } catch (e) {}
  if (daDangNhap) hienThiUngDung(); else hienThiDangNhap();
  authSanSang.then(function () {
    if ($("loginView").hidden === false) hienThiDangNhap();
  });
})();
