/* =========================================================
   TRANG QUẢN TRỊ — page/admin.html
   ---------------------------------------------------------
   - Đăng nhập 1 tài khoản (mặc định admin/admin123), đổi được
     mật khẩu trong Cài đặt. Đăng nhập lưu phiên phía máy chủ
     (PHP session), mật khẩu băm bằng password_hash() trong
     MySQL (bảng admin_users) — xem api/db.php.
   - Quản lí sản phẩm & bài viết, lưu thật vào MySQL qua API
     (/api/products, /api/articles) bằng InoxData.
   - Ảnh tải lên được thu nhỏ còn tối đa 1280px trước khi lưu.
   ========================================================= */
(function () {
  if (!window.InoxData) return;
  var D = window.InoxData;
  var esc = D.esc;

  function $(id) { return document.getElementById(id); }

  /* ---------- Gọi API đăng nhập (phiên máy chủ) ---------- */

  function apiAuth(url, data) {
    var headers = {};
    if (data) headers["Content-Type"] = "application/json";
    var tok = document.querySelector('meta[name="csrf-token"]');
    if (tok && tok.content) headers["X-CSRF-TOKEN"] = tok.content;
    return fetch(url, {
      method: data ? "POST" : "GET",
      credentials: "same-origin",
      headers: headers,
      body: data ? JSON.stringify(data) : undefined
    }).then(function (res) {
      return res.json().catch(function () { return {}; }).then(function (d) {
        if (!res.ok) throw new Error(d.error || ("Lỗi máy chủ (HTTP " + res.status + ")"));
        return d;
      });
    }).catch(function (err) {
      if (err instanceof TypeError) {
        throw new Error("Không kết nối được máy chủ. Hãy kiểm tra MySQL XAMPP đã bật chưa (127.0.0.1:3306).");
      }
      throw err;
    });
  }

  function dangNhap(user, pass) {
    return apiAuth("/api/login", { username: user.trim(), password: pass });
  }

  function layPhien() {
    return apiAuth("/api/me");
  }

  function dangXuat() {
    return apiAuth("/api/logout", {}).catch(function () {});
  }

  function doiMatKhauAPI(matKhauCu, matKhauMoi) {
    return apiAuth("/api/change-password", {
      currentPassword: matKhauCu,
      newPassword: matKhauMoi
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
          '<a class="btn btn-small" target="_blank" rel="noopener" href="/chitietsp?id=' + encodeURIComponent(sp.id) + '">Xem</a>' +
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

    var nutGui = e.target.querySelector('button[type="submit"]');
    if (nutGui) nutGui.disabled = true;

    D.luuSPTrenServer(sp, !cu).then(function () {
      $("spForm").hidden = true;
      renderSP(); capNhatThongKe();
      toast("Đã lưu sản phẩm “" + ten + "” vào MySQL.");
    }).catch(function (err) {
      baoLoi("spFormError", err.message || "Không lưu được vào database.");
    }).then(function () {
      if (nutGui) nutGui.disabled = false;
    });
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
        return D.xoaSPTrenServer(id).then(function () {
          renderSP(); capNhatThongKe();
          toast("Đã xóa sản phẩm khỏi MySQL.");
        }).catch(function (err) {
          toast(err.message || "Không xóa được sản phẩm.");
        });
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
          '<a class="btn btn-small" target="_blank" rel="noopener" href="/chitietbaiviet?id=' + encodeURIComponent(bv.id) + '">Xem</a>' +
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

    var nutGuiB = e.target.querySelector('button[type="submit"]');
    if (nutGuiB) nutGuiB.disabled = true;

    D.luuBVTrenServer(bv, !cu).then(function () {
      $("bvForm").hidden = true;
      renderBV(); capNhatThongKe();
      toast("Đã lưu bài viết “" + tieuDe + "” vào MySQL.");
    }).catch(function (err) {
      baoLoi("bvFormError", err.message || "Không lưu được vào database.");
    }).then(function () {
      if (nutGuiB) nutGuiB.disabled = false;
    });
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
        return D.xoaBVTrenServer(id).then(function () {
          renderBV(); capNhatThongKe();
          toast("Đã xóa bài viết khỏi MySQL.");
        }).catch(function (err) {
          toast(err.message || "Không xóa được bài viết.");
        });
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

    doiMatKhauAPI($("passCur").value, moi).then(function () {
      $("passForm").reset();
      $("passOk").hidden = false;
      $("defaultHint").hidden = true;
      toast("Đã đổi mật khẩu.");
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
  $("btnExport").addEventListener("click", xuatJSON);
  $("btnExportTop").addEventListener("click", xuatJSON);

  $("fileImport").addEventListener("change", function () {
    var f = $("fileImport").files && $("fileImport").files[0];
    if (!f) return;
    var reader = new FileReader();
    reader.onload = function () {
      D.nhapJSONLenServer(String(reader.result)).then(function () {
        renderSP(); renderBV(); capNhatThongKe();
        toast("Đã nhập dữ liệu vào MySQL từ file.");
      }).catch(function (err) {
        toast("Không nhập được file: " + err.message);
      }).then(function () {
        $("fileImport").value = "";
      });
    };
    reader.readAsText(f);
  });

  $("btnReset").addEventListener("click", function () {
    hoiXacNhan("Khôi phục toàn bộ sản phẩm & bài viết trong MySQL về dữ liệu mẫu? Dữ liệu đang sửa sẽ bị thay thế.", "Khôi phục").then(function (ok) {
      if (!ok) return;
      return D.khoiPhucMauTrenServer().then(function () {
        $("spForm").hidden = true;
        $("bvForm").hidden = true;
        renderSP(); renderBV(); capNhatThongKe();
        toast("Đã khôi phục dữ liệu mẫu trong MySQL.");
      }).catch(function (err) {
        toast(err.message || "Không khôi phục được dữ liệu mẫu.");
      });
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
    $("defaultHint").hidden = true; // layPhien() sẽ hiện lại nếu vẫn dùng mật khẩu mặc định
    $("loginPass").value = "";
    $("loginUser").focus();
  }

  $("loginForm").addEventListener("submit", function (e) {
    e.preventDefault();
    baoLoi("loginError", "");

    var nutDangNhap = e.target.querySelector('button[type="submit"]');
    if (nutDangNhap) nutDangNhap.disabled = true;

    dangNhap($("loginUser").value, $("loginPass").value).then(function (data) {
      // Cập nhật CSRF token mới sau đăng nhập (token cũ không còn dùng được)
      if (data && data.csrfToken) {
        var metaTok = document.querySelector('meta[name="csrf-token"]');
        if (metaTok) metaTok.content = data.csrfToken;
      }
      // Tải bản đầy đủ (kèm nội dung dài) để sửa sản phẩm/bài viết không mất chữ
      return D.taiTuServer(true);
    }).then(function () {
      hienThiUngDung();
      toast("Đăng nhập thành công.");
    }).catch(function (err) {
      // Sai mật khẩu: giữ nguyên câu thông báo quen thuộc phía giao diện
      var msg = (err.message && err.message.indexOf("không đúng") !== -1)
        ? "Tên đăng nhập hoặc mật khẩu không đúng."
        : (err.message || "Tên đăng nhập hoặc mật khẩu không đúng.");
      baoLoi("loginError", msg);
      $("loginPass").value = "";
      $("loginPass").focus();
    }).then(function () {
      if (nutDangNhap) nutDangNhap.disabled = false;
    });
  });

  $("btnLogout").addEventListener("click", function () {
    dangXuat().then(function () { location.reload(); });
  });

  /* ---------- Khởi tạo: kiểm tra phiên đăng nhập phía máy chủ ---------- */

  var duLieuXong = window.InoxDataReady || Promise.resolve();
  Promise.all([layPhien(), duLieuXong]).then(function (res) {
    var me = res[0];
    if (me && me.loggedIn) {
      // Đã đăng nhập từ phiên trước: tải bản đầy đủ rồi mới hiện danh sách
      D.taiTuServer(true).then(function () { hienThiUngDung(); }, function () { hienThiUngDung(); });
    } else {
      hienThiDangNhap();
      if (me) $("defaultHint").hidden = !me.isDefault;
    }
  }).catch(function () {
    hienThiDangNhap();
  });
})();
