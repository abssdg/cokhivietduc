/* =========================================================
   TRANG QUẢN TRỊ — thư mục /admin/ (mỗi chức năng một trang):
     /admin/                  Tổng quan
     /admin/product/          Danh sách sản phẩm
     /admin/product/add/      Thêm sản phẩm
     /admin/product/edit/?id= Sửa sản phẩm
     /admin/product/delete/?id= Xoá sản phẩm
     /admin/news/...          Tin tức (tương tự)
     /admin/settings/         Cài đặt & dữ liệu
   ---------------------------------------------------------
   - Đăng nhập bằng phiên phía máy chủ (PHP session), mật khẩu
     băm bằng password_hash() trong MySQL (bảng admin_users)
     — xem api/db.php. Đổi mật khẩu ở trang Cài đặt.
   - Quản lí sản phẩm & bài viết, lưu thật vào MySQL qua API
     (/api/products.php, /api/articles.php) bằng InoxData.
     Thêm/sửa xong chuyển về trang danh sách kèm thông báo;
     xoá có trang xác nhận riêng.
   - Ảnh tải lên được thu nhỏ còn tối đa 1280px trước khi lưu.
   ========================================================= */
(function () {
  if (!window.InoxData) return;
  var D = window.InoxData;
  var esc = D.esc;

  function $(id) { return document.getElementById(id); }

  // Gắn sự kiện chỉ khi phần tử tồn tại trên trang hiện tại
  // (mỗi trang admin con chỉ có một phần giao diện)
  function ganSuKien(id, suKien, fn) {
    var el = $(id);
    if (el) el.addEventListener(suKien, fn);
  }

  function chuyenKemThongBao(url, msg) {
    try { sessionStorage.setItem("adminToast", msg); } catch (e) {}
    location.href = url;
  }

  /* ---------- Gọi API đăng nhập (phiên máy chủ) ---------- */

  function apiAuth(url, data) {
    return fetch(url, {
      method: data ? "POST" : "GET",
      credentials: "same-origin",
      headers: data ? { "Content-Type": "application/json" } : undefined,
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
    return apiAuth("/api/login.php", { username: user.trim(), password: pass });
  }

  function layPhien() {
    return apiAuth("/api/me.php");
  }

  function dangXuat() {
    return apiAuth("/api/logout.php", {}).catch(function () {});
  }

  function doiMatKhauAPI(matKhauCu, matKhauMoi) {
    return apiAuth("/api/change-password.php", {
      currentPassword: matKhauCu,
      newPassword: matKhauMoi
    });
  }

  /* ---------- Giao diện: thông báo ---------- */

  var toastTimer = null;
  function toast(msg) {
    var t = $("toast");
    if (!t) return;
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
      if (!$("confirmModal")) { resolve(window.confirm(text)); return; }
      confirmResolve = resolve;
      $("confirmText").textContent = text;
      $("confirmYes").textContent = nutDongY || "Đồng ý";
      $("confirmModal").hidden = false;
      $("confirmNo").focus();
    });
  }
  function dongXacNhan(dongY) {
    if ($("confirmModal")) $("confirmModal").hidden = true;
    if (confirmResolve) { confirmResolve(dongY); confirmResolve = null; }
  }
  ganSuKien("confirmYes", "click", function () { dongXacNhan(true); });
  ganSuKien("confirmNo", "click", function () { dongXacNhan(false); });
  ganSuKien("confirmModal", "keydown", function (e) {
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
    if (!fileEl || !urlEl || !prev) return function () {};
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
    if (!selectEl) return;
    var giuLai = selectEl.value; // giữ lựa chọn đang chọn khi dựng lại option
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
    if (giuLai && Array.from(selectEl.options).some(function (o) { return o.value === giuLai; })) {
      selectEl.value = giuLai;
    }
  }

  // Khoá chính số do DB tự cấp khi thêm mới; phía client chỉ gợi ý
  // slug (máy chủ tự thêm đuôi -2, -3 nếu trùng).
  function timTheoKhoaLocal(list, khoa) {
    if (!khoa) return null;
    var i;
    for (i = 0; i < list.length; i++) if (String(list[i].id) === String(khoa)) return list[i];
    for (i = 0; i < list.length; i++) if (list[i].slug === khoa) return list[i];
    return null;
  }

  /* ---------- SẢN PHẨM ---------- */

  function renderSP() {
    if (!$("spListAdmin")) return;
    var list = D.laySP();
    dienSelectDanhMuc($("spCatFilter"), list, true);
    if ($("spDanhMuc")) dienSelectDanhMuc($("spDanhMuc"), list, false);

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
          '<a class="btn btn-small" target="_blank" rel="noopener" href="/page/chitietsp.php?id=' + encodeURIComponent(sp.slug || sp.id) + '">Xem</a>' +
          '<a class="btn btn-small" href="edit/?id=' + encodeURIComponent(sp.id) + '">Sửa</a>' +
          '<a class="btn btn-small btn-danger" href="delete/?id=' + encodeURIComponent(sp.id) + '">Xóa</a>' +
        "</div></div>";
    }).join("") : '<p class="empty">Chưa có sản phẩm nào khớp. Bấm “+ Thêm sản phẩm” để tạo.</p>';
  }

  function moFormSP(sp) {
    if (!$("spForm")) return;
    $("spFormTitle").textContent = sp ? "Sửa sản phẩm" : "Thêm sản phẩm";
    $("spId").value = sp ? sp.id : "";
    $("spTen").value = sp ? sp.ten : "";
    $("spGia").value = sp ? sp.gia : "";
    $("spGiaCu").value = sp ? (sp.giaCu || "") : "";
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

  ganSuKien("spForm", "submit", function (e) {
    e.preventDefault();
    var ten = $("spTen").value.trim();
    if (!ten) { baoLoi("spFormError", "Hãy nhập tên sản phẩm."); return; }

    var list = D.laySP();
    var cu = timTheoKhoaLocal(list, $("spId").value);

    var sp = {
      id: cu ? cu.id : "",
      slug: cu ? (cu.slug || "") : D.slugify(ten),
      ten: ten,
      gia: $("spGia").value.trim(),
      giaCu: $("spGiaCu").value.trim(),
      anh: $("spAnhUrl").value.trim() || "/assets/images/chup-hut-khoi.png",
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
      nutGui && (nutGui.disabled = false);
      chuyenKemThongBao("/admin/product/", "Đã lưu sản phẩm “" + ten + "” vào MySQL.");
    }).catch(function (err) {
      baoLoi("spFormError", err.message || "Không lưu được vào database.");
      if (nutGui) nutGui.disabled = false;
    });
  });

  ganSuKien("spSearch", "input", renderSP);
  ganSuKien("spCatFilter", "change", function () {
    // Giữ lựa chọn lọc khi render lại (renderSP đọc lại giá trị select)
    renderSP();
  });

  /* ---------- BÀI VIẾT ---------- */

  function renderBV() {
    if (!$("bvListAdmin")) return;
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
          '<a class="btn btn-small" target="_blank" rel="noopener" href="/page/chitietbaiviet.php?id=' + encodeURIComponent(bv.slug || bv.id) + '">Xem</a>' +
          '<a class="btn btn-small" href="edit/?id=' + encodeURIComponent(bv.id) + '">Sửa</a>' +
          '<a class="btn btn-small btn-danger" href="delete/?id=' + encodeURIComponent(bv.id) + '">Xóa</a>' +
        "</div></div>";
    }).join("") : '<p class="empty">Chưa có bài viết nào. Bấm “+ Viết bài mới” để tạo.</p>';
  }

  function moFormBV(bv) {
    if (!$("bvForm")) return;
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

  ganSuKien("bvForm", "submit", function (e) {
    e.preventDefault();
    var tieuDe = $("bvTieuDe").value.trim();
    if (!tieuDe) { baoLoi("bvFormError", "Hãy nhập tiêu đề bài viết."); return; }

    var list = D.layBV();
    var cu = timTheoKhoaLocal(list, $("bvId").value);

    var bv = {
      id: cu ? cu.id : "",
      slug: cu ? (cu.slug || "") : D.slugify(tieuDe),
      tieuDe: tieuDe,
      chuyenMuc: $("bvChuyenMuc").value.trim() || "Tin tức",
      ngay: $("bvNgay").value || "",
      anh: $("bvAnhUrl").value.trim() || "/assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc-chitiet.png",
      tomTat: $("bvTomTat").value.trim(),
      tags: $("bvTags").value.split(",").map(function (x) { return x.trim(); }).filter(Boolean),
      macDinh: cu ? !!cu.macDinh : false,
      noiDung: $("bvNoiDung").value.trim()
    };

    var nutGuiB = e.target.querySelector('button[type="submit"]');
    if (nutGuiB) nutGuiB.disabled = true;

    D.luuBVTrenServer(bv, !cu).then(function () {
      nutGuiB && (nutGuiB.disabled = false);
      chuyenKemThongBao("/admin/news/", "Đã lưu bài viết “" + tieuDe + "” vào MySQL.");
    }).catch(function (err) {
      baoLoi("bvFormError", err.message || "Không lưu được vào database.");
      if (nutGuiB) nutGuiB.disabled = false;
    });
  });

  ganSuKien("bvSearch", "input", renderBV);

  /* ---------- Tổng quan: thẻ chỉ số + danh sách gần đây ---------- */

  function dongMiniSP(sp, dongPhu) {
    return '<div class="mini-row">' +
      '<img class="thumb" src="' + esc(sp.anh) + '" alt="">' +
      '<div class="mini-main"><b>' + esc(sp.ten) + "</b><span>" + esc(dongPhu) + "</span></div>" +
      '<a class="btn btn-small" href="/admin/product/edit/?id=' + encodeURIComponent(sp.id) + '">Sửa</a>' +
      "</div>";
  }

  function dongMiniBV(bv) {
    return '<div class="mini-row">' +
      '<img class="thumb" src="' + esc(bv.anh) + '" alt="">' +
      '<div class="mini-main"><b>' + esc(bv.tieuDe) + "</b><span>" +
      esc(bv.chuyenMuc) + " · " + esc(D.dinhDangNgay(bv.ngay)) + "</span></div>" +
      '<a class="btn btn-small" href="/admin/news/edit/?id=' + encodeURIComponent(bv.id) + '">Sửa</a>' +
      "</div>";
  }

  /* Biểu đồ tròn / vành vẽ bằng SVG: top 5 + Khác, kèm chú thích.
     Màu lấy từ colors.css (--chart-*) để đổi màu tập trung một chỗ. */
  function layMauTuBienCss(tenBien, macDinh) {
    var v = getComputedStyle(document.documentElement).getPropertyValue(tenBien).trim();
    return v || macDinh;
  }
  function layCacMauBieuDo() {
    var mau = [];
    for (var i = 1; i <= 6; i++) mau.push(layMauTuBienCss("--chart-" + i, "#888888"));
    return mau;
  }
  function pctText(n, tong) { return tong ? (Math.round(n / tong * 1000) / 10) : 0; }
  function veBieuDoTron(elBieuDo, elChuThich, ds) {
    if (!elBieuDo) return;
    var tong = ds.reduce(function (s, x) { return s + x.n; }, 0);
    if (!tong) {
      elBieuDo.style.background = layMauTuBienCss("--surface-muted", "#ececec");
      if (elChuThich) elChuThich.innerHTML = '<p class="empty">Chưa có dữ liệu.</p>';
      return;
    }
    var cacMau = layCacMauBieuDo();
    var phanLoai = ds.slice(0, 5).map(function (x, i) {
      return { ten: x.ten, n: x.n, mau: cacMau[i % cacMau.length] };
    });
    var khac = ds.slice(5).reduce(function (s, x) { return s + x.n; }, 0);
    if (khac > 0) phanLoai.push({ ten: "Khác", n: khac, mau: layMauTuBienCss("--chart-other", "#A8ADB3") });
    // Vẽ SVG (không dùng conic-gradient CSS vì một số WebView bỏ qua cú pháp này)
    var laDonut = elBieuDo.id === "dashDonut";
    var R = laDonut ? 38 : 49;
    function diemTrenVong(gocDeg) {
      var g = gocDeg * Math.PI / 180;
      return [(50 + R * Math.cos(g)).toFixed(2), (50 + R * Math.sin(g)).toFixed(2)];
    }
    var goc = -90;
    var hinh = phanLoai.map(function (p) {
      var sweep = p.n / tong * 360;
      var gocCuoi = goc + sweep;
      var h;
      if (sweep >= 359.99) {
        h = laDonut
          ? '<circle cx="50" cy="50" r="' + R + '" fill="none" stroke="' + p.mau + '" stroke-width="17"/>'
          : '<circle cx="50" cy="50" r="' + R + '" fill="' + p.mau + '"/>';
      } else {
        var d1 = diemTrenVong(goc), d2 = diemTrenVong(gocCuoi);
        var lon = sweep > 180 ? 1 : 0;
        h = laDonut
          ? '<path d="M' + d1[0] + "," + d1[1] + " A" + R + " " + R + " 0 " + lon + " 1 " + d2[0] + "," + d2[1] +
            '" fill="none" stroke="' + p.mau + '" stroke-width="17"/>'
          : '<path d="M50,50 L' + d1[0] + "," + d1[1] + " A" + R + " " + R + " 0 " + lon + " 1 " + d2[0] + "," + d2[1] +
            " Z\" fill=\"" + p.mau + '"/>';
      }
      goc = gocCuoi;
      return h;
    }).join("");
    var svg = '<svg viewBox="0 0 100 100" class="pie-svg" aria-hidden="true">' + hinh + "</svg>";
    elBieuDo.style.background = "transparent";
    if (laDonut) {
      // Giữ nguyên lỗ giữa (.donut-hole) đang có trong HTML, chèn SVG xuống dưới nó
      elBieuDo.insertAdjacentHTML("afterbegin", svg);
    } else {
      elBieuDo.innerHTML = svg;
    }
    if (elChuThich) {
      elChuThich.innerHTML = phanLoai.map(function (p) {
        return '<div class="leg-row"><span class="leg-dot" style="background:' + p.mau + '"></span>' +
          '<span class="leg-ten">' + esc(p.ten) + "</span><b>" + p.n + " · " + pctText(p.n, tong) + "%</b></div>";
      }).join("");
    }
  }

  /* Biểu đồ đường SVG: tổng số bài viết tích luỹ theo tháng đăng (ngay) */
  function veBieuDoDuong(el, bv) {
    var demThang = {};
    bv.forEach(function (x) {
      var k = String(x.ngay || "").slice(0, 7);
      if (/^\d{4}-\d{2}$/.test(k)) demThang[k] = (demThang[k] || 0) + 1;
    });
    var cacThang = Object.keys(demThang).sort();
    if (!cacThang.length) {
      el.innerHTML = '<p class="empty">Chưa có bài viết nào có ngày đăng.</p>';
      if ($("dashLineTong")) $("dashLineTong").textContent = "Chưa có dữ liệu";
      return;
    }
    var homNay = new Date();
    var dsThang = [];
    var d = new Date(parseInt(cacThang[0].slice(0, 4), 10), parseInt(cacThang[0].slice(5, 7), 10) - 1, 1);
    var dCuoi = new Date(homNay.getFullYear(), homNay.getMonth(), 1);
    while (d <= dCuoi) {
      dsThang.push(d.getFullYear() + "-" + String(d.getMonth() + 1).padStart(2, "0"));
      d.setMonth(d.getMonth() + 1);
    }
    if (dsThang.length > 12) dsThang = dsThang.slice(-12);
    var diem = dsThang.map(function (k) {
      var tich = 0;
      Object.keys(demThang).forEach(function (k2) { if (k2 <= k) tich += demThang[k2]; });
      return { thang: k, n: tich };
    });
    var maxY = diem[diem.length - 1].n || 1;
    var W = 560, H = 210, padL = 36, padR = 14, padT = 26, padB = 30;
    function X(i) {
      return dsThang.length === 1 ? padL + (W - padL - padR) / 2
        : padL + i * (W - padL - padR) / (dsThang.length - 1);
    }
    function Y(v) { return padT + (1 - v / maxY) * (H - padT - padB); }
    var mauDuong = layMauTuBienCss("--chart-2", "#B91B21");
    var mauLuoi = layMauTuBienCss("--admin-border", "#E0E0E0");
    var mauChu = layMauTuBienCss("--admin-muted", "#6F7378");
    var mauTrang = layMauTuBienCss("--color-white", "#ffffff");
    var luoi = "";
    [0, Math.round(maxY / 2), maxY].forEach(function (v) {
      var y = Y(v);
      luoi += '<line x1="' + padL + '" y1="' + y + '" x2="' + (W - padR) + '" y2="' + y +
        '" stroke="' + mauLuoi + '" stroke-width="1"/><text x="' + (padL - 8) + '" y="' + (y + 4) +
        '" text-anchor="end" font-size="11" fill="' + mauChu + '">' + v + "</text>";
    });
    var duong = "";
    diem.forEach(function (p, i) { duong += X(i).toFixed(1) + "," + Y(p.n).toFixed(1) + " "; });
    duong = duong.trim();
    var dien = "M" + X(0).toFixed(1) + "," + (H - padB) + " L" + duong.replace(/ /g, " L") +
      " L" + X(diem.length - 1).toFixed(1) + "," + (H - padB) + " Z";
    var nhanX = "";
    diem.forEach(function (p, i) {
      if (dsThang.length <= 8 || i % 2 === 0 || i === diem.length - 1) {
        var laCuoi = i === diem.length - 1;
        nhanX += '<text x="' + (laCuoi ? (W - padR) : X(i).toFixed(1)) + '" y="' + (H - 8) +
          '" text-anchor="' + (laCuoi ? "end" : "middle") + '" font-size="11" fill="' + mauChu + '">' +
          p.thang.slice(5, 7) + "/" + p.thang.slice(0, 4) + "</text>";
      }
    });
    var cuoi = diem[diem.length - 1];
    el.innerHTML = '<svg viewBox="0 0 ' + W + " " + H + '" role="img" aria-label="Biểu đồ số bài viết tích luỹ theo tháng">' +
      luoi +
      '<path d="' + dien + '" fill="' + mauDuong + '" opacity="0.12"/>' +
      '<polyline points="' + duong + '" fill="none" stroke="' + mauDuong + '" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>' +
      nhanX +
      '<circle cx="' + X(diem.length - 1).toFixed(1) + '" cy="' + Y(cuoi.n).toFixed(1) +
      '" r="4.5" fill="' + mauDuong + '" stroke="' + mauTrang + '" stroke-width="2"/>' +
      '<text x="' + (X(diem.length - 1) - 8).toFixed(1) + '" y="' + (Y(cuoi.n) - 10).toFixed(1) +
      '" text-anchor="end" font-size="13" font-weight="700" fill="' + mauDuong + '">' + cuoi.n + "</text></svg>";
    var elTong = $("dashLineTong");
    if (elTong) {
      var kcuoi = dsThang[dsThang.length - 1];
      elTong.textContent = "Tổng " + cuoi.n + " bài viết · đến tháng " +
        kcuoi.slice(5, 7) + "/" + kcuoi.slice(0, 4);
    }
  }

  /* Đếm số tăng dần cho thẻ KPI (bỏ qua khi người dùng chọn giảm chuyển động) */
  function demSo(el, dich) {
    if (!el) return;
    dich = Number(dich) || 0;
    var giamChuyenDong = window.matchMedia &&
      window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (giamChuyenDong || typeof requestAnimationFrame !== "function") {
      el.textContent = dich;
      return;
    }
    var batDau = null;
    var thoiGian = 650;
    function buoc(ts) {
      if (batDau === null) batDau = ts;
      var tien = Math.min((ts - batDau) / thoiGian, 1);
      var mem = 1 - Math.pow(1 - tien, 3);
      el.textContent = Math.round(dich * mem);
      if (tien < 1) requestAnimationFrame(buoc);
      else el.textContent = dich;
    }
    el.textContent = "0";
    requestAnimationFrame(buoc);
  }

  function capNhatThongKe() {
    if (!$("statSP")) return; // chỉ trang Tổng quan mới có các khối này
    var sp = D.laySP();
    var bv = D.layBV();

    demSo($("statSP"), sp.length);
    demSo($("statBV"), bv.length);

    var noiBat = sp.filter(function (x) { return x.noiBat; });
    demSo($("statNoiBat"), noiBat.length);

    // Đếm theo danh mục (sắp giảm dần) cho thẻ chỉ số + biểu đồ cột
    var demTheoCat = {};
    sp.forEach(function (x) { demTheoCat[x.danhMuc] = (demTheoCat[x.danhMuc] || 0) + 1; });
    var cacCat = Object.keys(demTheoCat).sort(function (a, b) { return demTheoCat[b] - demTheoCat[a]; });
    demSo($("statDanhMuc"), cacCat.length);

    var elCat = $("dashCatList");
    if (elCat) {
      var topCat = cacCat.slice(0, 10);
      var nhieuNhat = topCat.length ? demTheoCat[topCat[0]] : 0;
      elCat.innerHTML = topCat.length ? topCat.map(function (ten) {
        var pct = nhieuNhat ? Math.round(demTheoCat[ten] / nhieuNhat * 100) : 0;
        return '<div class="cat-row"><span class="cat-ten">' + esc(ten) + "</span>" +
          '<span class="cat-bar"><i style="width:' + pct + '%"></i></span>' +
          "<b>" + demTheoCat[ten] + "</b></div>";
      }).join("") : '<p class="empty">Chưa có sản phẩm nào.</p>';
    }

    var elSPMoi = $("dashSPMoi");
    if (elSPMoi) {
      var spMoi = sp.slice().sort(function (a, b) {
        return String(b.createdAt || "").localeCompare(String(a.createdAt || ""));
      }).slice(0, 5);
      elSPMoi.innerHTML = spMoi.length ? spMoi.map(function (x) {
        return dongMiniSP(x, x.danhMuc + " · " + D.dinhDangNgay(x.createdAt));
      }).join("") : '<p class="empty">Chưa có sản phẩm nào.</p>';
    }

    var elBVMoi = $("dashBVMoi");
    if (elBVMoi) {
      var bvMoi = bv.slice().sort(function (a, b) {
        return String(b.ngay || "").localeCompare(String(a.ngay || ""));
      }).slice(0, 5);
      elBVMoi.innerHTML = bvMoi.length ? bvMoi.map(dongMiniBV).join("")
        : '<p class="empty">Chưa có bài viết nào.</p>';
    }

    var elNoiBat = $("dashSPNoiBat");
    if (elNoiBat) {
      elNoiBat.innerHTML = noiBat.length ? noiBat.slice(0, 5).map(function (x) {
        return dongMiniSP(x, x.danhMuc + (x.gia ? " · " + x.gia : ""));
      }).join("") : '<p class="empty">Chưa có sản phẩm nổi bật nào.</p>';
    }

    // Cảnh báo khi có sản phẩm chưa nhập giá
    var elWarn = $("dashCanhBao");
    if (elWarn) {
      var chuaGia = sp.filter(function (x) { return !String(x.gia || "").trim(); }).length;
      var badge = $("thongBaoBadge");
      if (badge) { badge.hidden = chuaGia === 0; badge.textContent = chuaGia; }
      if (chuaGia > 0) {
        elWarn.hidden = false;
        elWarn.innerHTML = "<strong>Lưu ý:</strong> " + chuaGia +
          ' sản phẩm chưa có giá hiển thị. <a href="/admin/product/">Xem danh sách sản phẩm</a> để bổ sung.';
      } else {
        elWarn.hidden = true;
      }
    }

    // Ngày hôm nay theo máy người dùng (để khớp updatedAt từ MySQL)
    var homNay = new Date();
    function khoaNgay(d) {
      return d.getFullYear() + "-" + String(d.getMonth() + 1).padStart(2, "0") + "-" +
        String(d.getDate()).padStart(2, "0");
    }
    var khoaHomNay = khoaNgay(homNay);

    // Pill xu hướng trên 4 thẻ KPI (số liệu thật, không phải % bịa)
    var themHomNay = sp.concat(bv).filter(function (x) {
      return String(x.createdAt || "").slice(0, 10) === khoaHomNay;
    }).length;
    var elTrendSP = $("trendSP");
    if (elTrendSP) {
      elTrendSP.textContent = "+" + themHomNay + " hôm nay";
      elTrendSP.className = "pill" + (themHomNay > 0 ? "" : " neutral");
    }
    var thangNay = khoaHomNay.slice(0, 7);
    var bvThangNay = bv.filter(function (x) {
      return String(x.ngay || "").slice(0, 7) === thangNay;
    }).length;
    var elTrendBV = $("trendBV");
    if (elTrendBV) {
      elTrendBV.textContent = "+" + bvThangNay + " tháng này";
      elTrendBV.className = "pill" + (bvThangNay > 0 ? "" : " neutral");
    }
    var elTrendNB = $("trendNoiBat");
    if (elTrendNB) {
      elTrendNB.textContent = (sp.length ? Math.round(noiBat.length / sp.length * 100) : 0) + "% tổng SP";
    }
    var elTrendDM = $("trendDanhMuc");
    if (elTrendDM) {
      var pctLonNhat = sp.length && cacCat.length
        ? Math.round(demTheoCat[cacCat[0]] / sp.length * 100) : 0;
      elTrendDM.textContent = pctLonNhat + "% nhóm lớn nhất";
    }

    // Dòng hoạt động: sản phẩm + bài viết xếp theo thời điểm sửa gần nhất
    var elHD = $("dashHoatDong");
    if (elHD) {
      var suKien = [];
      sp.forEach(function (x) {
        suKien.push({ loai: "Sản phẩm", ten: x.ten, anh: x.anh, phu: x.danhMuc, id: x.id,
          tg: x.updatedAt || x.createdAt || "", ca: x.createdAt || "", href: "/admin/product/edit/?id=" + encodeURIComponent(x.id) });
      });
      bv.forEach(function (x) {
        suKien.push({ loai: "Tin tức", ten: x.tieuDe, anh: x.anh, phu: x.chuyenMuc, id: x.id,
          tg: x.updatedAt || x.createdAt || "", ca: x.createdAt || "", href: "/admin/news/edit/?id=" + encodeURIComponent(x.id) });
      });
      suKien.forEach(function (s, idx) { s._i = idx; });
      suKien.sort(function (a, b) {
        var theoTg = String(b.tg).localeCompare(String(a.tg));
        if (theoTg !== 0) return theoTg;
        var theoTao = String(b.ca || "").localeCompare(String(a.ca || ""));
        return theoTao !== 0 ? theoTao : (a._i - b._i);
      });
      elHD.innerHTML = suKien.length ? suKien.slice(0, 6).map(function (s) {
        return '<div class="mini-row">' +
          '<img class="thumb" src="' + esc(s.anh) + '" alt="">' +
          '<div class="mini-main"><b>' + esc(s.ten) + "</b><span>" +
          '<span class="tag">' + esc(s.loai) + "</span> " + esc(s.phu) + " · " + esc(D.dinhDangNgay(s.tg)) +
          '</span></div><a class="btn btn-small" href="' + esc(s.href) + '">Sửa</a></div>';
      }).join("") : '<p class="empty">Chưa có hoạt động nào.</p>';
    }

    // Biểu đồ tròn: danh mục sản phẩm (top 5 + Khác)
    var elPie = $("dashPie");
    if (elPie) {
      veBieuDoTron(elPie, $("dashPieLegend"), cacCat.map(function (ten) {
        return { ten: ten, n: demTheoCat[ten] };
      }));
    }

    // Biểu đồ vành: chuyên mục bài viết (top 5 + Khác)
    var elDonut = $("dashDonut");
    if (elDonut) {
      var demCM = {};
      bv.forEach(function (x) { demCM[x.chuyenMuc] = (demCM[x.chuyenMuc] || 0) + 1; });
      var cacCM = Object.keys(demCM).sort(function (a, b) { return demCM[b] - demCM[a]; });
      veBieuDoTron(elDonut, $("dashDonutLegend"), cacCM.map(function (ten) {
        return { ten: ten, n: demCM[ten] };
      }));
      demSo($("dashDonutTong"), bv.length);
    }

    // Biểu đồ đường: bài viết tích luỹ theo tháng
    var elLine = $("dashLineChart");
    if (elLine) veBieuDoDuong(elLine, bv);
  }

  /* Tìm nhanh trên trang Tổng quan: gõ là lọc sản phẩm + bài viết ngay */
  function hienKetQuaTimNhanh() {
    var o = $("dashSearch"), el = $("dashSearchKq");
    if (!o || !el) return;
    var q = o.value.trim().toLowerCase();
    if (!q) {
      el.innerHTML = '<p class="empty">Gõ tên sản phẩm hoặc tiêu đề bài viết để tìm nhanh.</p>';
      return;
    }
    var kq = [];
    D.laySP().forEach(function (x) {
      if (kq.length < 8 && (x.ten + " " + x.danhMuc).toLowerCase().indexOf(q) !== -1) {
        kq.push(dongMiniSP(x, "Sản phẩm · " + x.danhMuc));
      }
    });
    if (kq.length < 8) {
      D.layBV().forEach(function (x) {
        if (kq.length < 8 && (x.tieuDe + " " + x.chuyenMuc).toLowerCase().indexOf(q) !== -1) {
          kq.push(dongMiniBV(x));
        }
      });
    }
    el.innerHTML = kq.length ? kq.join("")
      : '<p class="empty">Không tìm thấy kết quả cho “' + esc(o.value.trim()) + '”.</p>';
  }
  ganSuKien("dashSearch", "input", hienKetQuaTimNhanh);
  ganSuKien("btnReloadData", "click", function (e) {
    var nut = e.currentTarget;
    if (nut) nut.classList.add("is-loading");
    setTimeout(function () { location.reload(); }, 260);
  });

  // Topbar đổ bóng khi người dùng cuộn trang
  (function () {
    var topbar = document.querySelector(".admin-topbar");
    if (!topbar) return;
    function capNhatTopbar() {
      topbar.classList.toggle("is-scrolled", window.scrollY > 4);
    }
    window.addEventListener("scroll", capNhatTopbar, { passive: true });
    capNhatTopbar();
  })();

  /* ---------- Cài đặt: mật khẩu & dữ liệu ---------- */

  ganSuKien("passForm", "submit", function (e) {
    e.preventDefault();
    baoLoi("passError", "");
    if ($("passOk")) $("passOk").hidden = true;
    var moi = $("passNew").value, nhapLai = $("passNew2").value;
    if (moi.length < 6) { baoLoi("passError", "Mật khẩu mới cần ít nhất 6 ký tự."); return; }
    if (moi !== nhapLai) { baoLoi("passError", "Mật khẩu mới nhập lại không khớp."); return; }

    doiMatKhauAPI($("passCur").value, moi).then(function () {
      $("passForm").reset();
      if ($("passOk")) $("passOk").hidden = false;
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
  ganSuKien("btnExport", "click", xuatJSON);
  ganSuKien("btnExportTop", "click", xuatJSON);

  ganSuKien("fileImport", "change", function () {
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

  ganSuKien("btnReset", "click", function () {
    hoiXacNhan("Khôi phục toàn bộ sản phẩm & bài viết trong MySQL về dữ liệu mẫu? Dữ liệu đang sửa sẽ bị thay thế.", "Khôi phục").then(function (ok) {
      if (!ok) return;
      return D.khoiPhucMauTrenServer().then(function () {
        renderSP(); renderBV(); capNhatThongKe();
        toast("Đã khôi phục dữ liệu mẫu trong MySQL.");
      }).catch(function (err) {
        toast(err.message || "Không khôi phục được dữ liệu mẫu.");
      });
    });
  });

  /* ---------- Trang con: thêm / sửa / xoá ----------
     Mỗi trang chỉ chứa một phần giao diện; hàm này chạy sau khi
     dữ liệu đầy đủ đã tải xong để điền form hoặc thông tin xoá. */
  function khoiTaoTrangCon() {
    var duongDan = location.pathname.replace(/\/$/, "");
    var id = new URLSearchParams(location.search).get("id") || "";

    // Ô tìm kiếm trên topbar gửi ?q= sang trang danh sách: áp làm từ khoá lọc ban đầu
    var qTim = new URLSearchParams(location.search).get("q") || "";
    if (qTim && $("spSearch")) { $("spSearch").value = qTim; renderSP(); }
    if (qTim && $("bvSearch")) { $("bvSearch").value = qTim; renderBV(); }

    // Trang xoá: /admin/product/delete/ hoặc /admin/news/delete/
    var delInfo = $("delInfo");
    if (delInfo) {
      var loai = delInfo.getAttribute("data-loai");
      var laSP = loai === "product";
      var muc = laSP ? D.timSP(id) : D.timBV(id);
      if (!muc) {
        if ($("delTen")) $("delTen").textContent = "Không tìm thấy " + (laSP ? "sản phẩm" : "bài viết") + " cần xoá.";
        if ($("btnXacNhanXoa")) $("btnXacNhanXoa").disabled = true;
        return;
      }
      if ($("delTen")) $("delTen").textContent = laSP ? muc.ten : muc.tieuDe;
      if ($("delAnh")) { $("delAnh").src = muc.anh || ""; $("delAnh").alt = laSP ? muc.ten : muc.tieuDe; }
      if ($("delThongTin")) {
        $("delThongTin").textContent = laSP
          ? (muc.danhMuc + (muc.gia ? " · " + muc.gia : ""))
          : (muc.chuyenMuc + " · " + D.dinhDangNgay(muc.ngay));
      }
      ganSuKien("btnXacNhanXoa", "click", function () {
        var nut = $("btnXacNhanXoa");
        if (nut) nut.disabled = true;
        var xoa = laSP ? D.xoaSPTrenServer(id) : D.xoaBVTrenServer(id);
        xoa.then(function () {
          chuyenKemThongBao(laSP ? "/admin/product/" : "/admin/news/",
            laSP ? "Đã xóa sản phẩm khỏi MySQL." : "Đã xóa bài viết khỏi MySQL.");
        }).catch(function (err) {
          baoLoi("delError", err.message || "Không xóa được.");
          if (nut) nut.disabled = false;
        });
      });
      return;
    }

    // Trang thêm/sửa sản phẩm
    if ($("spForm")) {
      if (/\/admin\/product\/edit$/.test(duongDan)) {
        var sp = D.timSP(id);
        if (sp) moFormSP(sp);
        else { toast("Không tìm thấy sản phẩm cần sửa."); setTimeout(function () { location.href = "/admin/product/"; }, 600); }
      } else {
        moFormSP(null);
      }
      return;
    }

    // Trang thêm/sửa bài viết
    if ($("bvForm")) {
      if (/\/admin\/news\/edit$/.test(duongDan)) {
        var bv = D.timBV(id);
        if (bv) moFormBV(bv);
        else { toast("Không tìm thấy bài viết cần sửa."); setTimeout(function () { location.href = "/admin/news/"; }, 600); }
      } else {
        moFormBV(null);
      }
    }
  }

  function hienThongBaoTuPhienTruoc() {
    var msg = null;
    try { msg = sessionStorage.getItem("adminToast"); sessionStorage.removeItem("adminToast"); } catch (e) {}
    if (msg) toast(msg);
  }

  /* ---------- Đăng nhập / đăng xuất ----------
     Giao diện đăng nhập hay ứng dụng quản trị được máy chủ
     (PHP) quyết định ngay từ đầu ở admin/includes/header.php,
     nên ở đây chỉ xử lý thao tác và tải lại trang khi cần. */

  ganSuKien("loginForm", "submit", function (e) {
    e.preventDefault();
    baoLoi("loginError", "");

    var nutDangNhap = e.target.querySelector('button[type="submit"]');
    if (nutDangNhap) nutDangNhap.disabled = true;

    dangNhap($("loginUser").value, $("loginPass").value).then(function () {
      // Tải lại trang: máy chủ sẽ dựng giao diện quản trị thay cho form đăng nhập
      chuyenKemThongBao(location.pathname + location.search, "Đăng nhập thành công.");
    }).catch(function (err) {
      // Sai mật khẩu: giữ nguyên câu thông báo quen thuộc phía giao diện
      var msg = (err.message && err.message.indexOf("không đúng") !== -1)
        ? "Tên đăng nhập hoặc mật khẩu không đúng."
        : (err.message || "Tên đăng nhập hoặc mật khẩu không đúng.");
      baoLoi("loginError", msg);
      if ($("loginPass")) { $("loginPass").value = ""; $("loginPass").focus(); }
      if (nutDangNhap) nutDangNhap.disabled = false;
    });
  });

  ganSuKien("btnLogout", "click", function () {
    dangXuat().then(function () { location.href = "/admin/"; });
  });

  /* ---------- Khởi tạo: kiểm tra phiên đăng nhập phía máy chủ ---------- */

  var duLieuXong = window.InoxDataReady || Promise.resolve();
  Promise.all([layPhien(), duLieuXong]).then(function (res) {
    var me = res[0];
    if (me && me.loggedIn) {
      // Đã đăng nhập: tải bản đầy đủ (kèm nội dung dài) rồi mới điền trang
      D.taiTuServer(true).then(function () {
        renderSP(); renderBV(); capNhatThongKe();
        khoiTaoTrangCon();
        hienThongBaoTuPhienTruoc();
      }, function () {
        renderSP(); renderBV(); capNhatThongKe();
        khoiTaoTrangCon();
      });
    } else if ($("loginUser")) {
      $("loginUser").focus();
    }
  }).catch(function () {
    if ($("loginUser")) $("loginUser").focus();
  });
})();
