/* =========================================================
   TRANG QUẢN TRỊ — thư mục /admin/ (mỗi chức năng một trang):
     /admin/                  Tổng quan
     /admin/product/          Danh sách sản phẩm
     /admin/product/add.php   Thêm sản phẩm
     /admin/product/edit.php?id=...  Sửa sản phẩm
     /admin/news/...          Tin tức (tương tự)
     /admin/settings/         Cài đặt & dữ liệu
   ---------------------------------------------------------
   - Đăng nhập bằng phiên phía máy chủ (PHP session), mật khẩu
     băm bằng password_hash() trong MySQL (bảng User)
     — xem lib/db.php. Đổi mật khẩu ở trang Cài đặt.
   - Quản lí sản phẩm & bài viết, lưu thật vào MySQL qua API
     (/api/products.php, /api/articles.php) bằng InoxData.
     Thêm/sửa xong chuyển về trang danh sách kèm thông báo;
     xoá có trang xác nhận riêng.
   - Ảnh tải lên được giữ nguyên định dạng và kích thước, đặt tên theo tiêu đề.
   =========================================================
   - Mã chia theo mục: common.js (dùng chung, nạp trước) +
     <mục>.js (product, news, overview...) chỉ nạp ở trang của mục đó.
   =========================================================  */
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

  /* ---------- Soạn thảo nội dung (Quill) ---------- */
  var daDangKyFontQuill = false;
  function dangKyFontQuill() {
    if (daDangKyFontQuill || typeof Quill === "undefined") return;
    try {
      var Font = Quill.import("formats/font");
      Font.whitelist = ["arial", "times", "georgia", "verdana", "courier"];
      Quill.register(Font, true);

      // Cỡ chữ bằng số px từ 10 đến 50 (lưu dạng inline style font-size)
      var Size = Quill.import("attributors/style/size");
      var cacCo = [];
      for (var i = 10; i <= 50; i++) cacCo.push(i + "px");
      Size.whitelist = cacCo;
      Quill.register(Size, true);
    } catch (e) {}
    daDangKyFontQuill = true;
  }

  function khoiTaoEditor(textareaId, placeholder, oTieuDe) {
    var ta = $(textareaId);
    if (!ta || typeof Quill === "undefined") return null;
    var wrap = document.createElement("div");
    wrap.className = "quill-wrap";
    var editor = document.createElement("div");
    wrap.appendChild(editor);
    ta.style.display = "none";
    // Đưa editor ra ngoài <label> (nếu còn): bấm toolbar trong label khiến
    // trình duyệt chuyển focus về textarea và đóng dropdown ngay.
    var labelEl = ta.closest ? ta.closest("label") : null;
    if (labelEl && labelEl.parentNode) {
      labelEl.parentNode.insertBefore(wrap, labelEl.nextSibling);
    } else {
      ta.parentNode.insertBefore(wrap, ta.nextSibling);
    }
    dangKyFontQuill();
    var cacCoChu = [];
    for (var coChu = 10; coChu <= 50; coChu++) cacCoChu.push(coChu + "px");
    var q = new Quill(editor, {
      theme: "snow",
      placeholder: placeholder || "Nhập nội dung...",
      modules: {
        toolbar: [
          [{ font: ["arial", "times", "georgia", "verdana", "courier"] }, { size: cacCoChu }],
          [{ header: [1, 2, 3, false] }],
          ["bold", "italic", "underline", "strike"],
          [{ script: "sub" }, { script: "super" }],
          [{ color: [] }, { background: [] }],
          [{ list: "ordered" }, { list: "bullet" }, { list: "check" }],
          [{ indent: "-1" }, { indent: "+1" }],
          [{ align: [] }],
          ["blockquote", "code-block"],
          ["link", "image", "video"],
          ["clean"]
        ]
      }
    });

    // Upload ảnh trong editor lên /uploads/ (thay vì base64)
    var toolbar = q.getModule("toolbar");
    if (toolbar) {
      toolbar.addHandler("image", function () {
        var input = document.createElement("input");
        input.type = "file";
        input.accept = "image/*";
        input.onchange = function () {
          if (!input.files || !input.files[0]) return;
          toast("Đang tải ảnh lên...");
          taiAnhLenServer(input.files[0], $(oTieuDe) ? $(oTieuDe).value : "").then(function (d) {
            var range = q.getSelection(true);
            q.insertEmbed(range ? range.index : 0, "image", d.url, "user");
            q.setSelection((range ? range.index : 0) + 1);
            toast("Đã chèn ảnh.");
          }).catch(function (err) {
            toast(err.message || "Không tải được ảnh.");
          });
        };
        input.click();
      });
    }
    return q;
  }

  function datNoiDungEditor(quill, textareaId, value) {
    var html = String(value || "").trim();
    if (quill) {
      if (!html) {
        quill.setContents([]);
      } else if (/<\/?[a-z][\s\S]*>/i.test(html)) {
        quill.clipboard.dangerouslyPasteHTML(html);
      } else {
        // Chuyển plain-text cũ sang HTML đơn giản để editor hiển thị đúng
        var safe = esc(html).replace(/\n/g, "<br>");
        quill.clipboard.dangerouslyPasteHTML("<p>" + safe + "</p>");
      }
      return;
    }
    var ta = $(textareaId);
    if (ta) ta.value = html;
  }

  function layNoiDungEditor(quill, textareaId) {
    if (quill) {
      var html = quill.root.innerHTML.trim();
      // Quill trả <p><br></p> khi rỗng
      if (html === "<p><br></p>" || html === "<p></p>") return "";
      return html;
    }
    var ta = $(textareaId);
    return ta ? ta.value.trim() : "";
  }

  /* ---------- Ảnh: chọn file -> upload lên /uploads/ ---------- */

  // goiY: tiêu đề đang nhập, máy chủ dùng làm tên file (vd ban-inox-304-ab12cd34ef.jpg)
  function taiAnhLenServer(file, goiY) {
    var fd = new FormData();
    fd.append("file", file);
    if (goiY) fd.append("ten", String(goiY).trim());
    return fetch("/api/upload.php", {
      method: "POST",
      credentials: "same-origin",
      body: fd
    }).then(function (res) {
      return res.json().catch(function () { return {}; }).then(function (d) {
        if (!res.ok) throw new Error(d.error || "Tải ảnh lên thất bại.");
        return d;
      });
    });
  }

  function ganAnh(fileId, urlId, previewId, oTieuDe) {
    var fileEl = $(fileId), urlEl = $(urlId), prev = $(previewId);
    if (!fileEl || !urlEl || !prev) return function () {};
    function capNhatPrev() {
      var v = urlEl.value.trim();
      if (v) { prev.src = v; prev.hidden = false; }
      else prev.hidden = true;
    }
    fileEl.addEventListener("change", function () {
      if (!fileEl.files || !fileEl.files[0]) return;
      var file = fileEl.files[0];
      toast("Đang tải ảnh lên...");
      taiAnhLenServer(file, $(oTieuDe) ? $(oTieuDe).value : "").then(function (d) {
        urlEl.value = d.url || "";
        capNhatPrev();
        toast("Đã tải ảnh lên thư mục uploads.");
      }).catch(function (err) {
        toast(err.message || "Không tải được ảnh lên.");
      });
    });
    urlEl.addEventListener("input", capNhatPrev);
    return capNhatPrev;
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

  /* ---------- Phân trang danh sách: 20 dòng mỗi trang ---------- */

  var SO_DONG_MOI_TRANG = 20;

  function chiaTrang(ds, trang) {
    var tong = ds.length;
    var soTrang = Math.max(1, Math.ceil(tong / SO_DONG_MOI_TRANG));
    var hienTai = Math.min(Math.max(1, trang), soTrang);
    var batDau = (hienTai - 1) * SO_DONG_MOI_TRANG;
    return {
      ds: ds.slice(batDau, batDau + SO_DONG_MOI_TRANG),
      trang: hienTai,
      soTrang: soTrang,
      tong: tong,
      tu: tong ? batDau + 1 : 0,
      den: Math.min(batDau + SO_DONG_MOI_TRANG, tong)
    };
  }

  function vePhanTrang(elId, pg, nhanDonVi) {
    var el = $(elId);
    if (!el) return;
    if (!pg.tong) {
      el.hidden = true;
      el.innerHTML = "";
      return;
    }
    el.hidden = false;
    var batDau = 1;
    var ketThuc = pg.soTrang;
    if (pg.soTrang > 7) {
      batDau = Math.max(1, pg.trang - 2);
      ketThuc = Math.min(pg.soTrang, batDau + 4);
      batDau = Math.max(1, ketThuc - 4);
    }
    var soTrangHtml = "";
    for (var i = batDau; i <= ketThuc; i++) {
      soTrangHtml += '<button type="button" class="pg-btn' + (i === pg.trang ? " is-active" : "") +
        '" data-page="' + i + '"' + (i === pg.trang ? ' aria-current="page"' : "") + ">" + i + "</button>";
    }
    el.innerHTML = '<span class="pg-info">Hiển thị ' + pg.tu + "–" + pg.den + " / " +
      pg.tong + " " + nhanDonVi + "</span>" +
      '<div class="pg-buttons">' +
      '<button type="button" class="pg-btn pg-prev" data-page="' + (pg.trang - 1) + '"' +
      (pg.trang <= 1 ? " disabled" : "") + ' aria-label="Trang trước">‹</button>' +
      soTrangHtml +
      '<button type="button" class="pg-btn pg-next" data-page="' + (pg.trang + 1) + '"' +
      (pg.trang >= pg.soTrang ? " disabled" : "") + ' aria-label="Trang sau">›</button>' +
      "</div>";
  }

  function ganPhanTrang(elId, khiDoiTrang) {
    var el = $(elId);
    if (!el) return;
    el.addEventListener("click", function (e) {
      var nut = e.target.closest ? e.target.closest("button[data-page]") : null;
      if (!nut || nut.disabled) return;
      var p = parseInt(nut.getAttribute("data-page"), 10);
      if (!p) return;
      khiDoiTrang(p);
    });
  }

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

  // Điện thoại / máy tính bảng (≤ 900px): sidebar thành ngăn kéo trượt từ trái
  (function () {
    var nutMo = $("btnMoMenu"), nutDong = $("btnDongMenu");
    var nen = $("sidebarBackdrop"), side = $("adminSidebar");
    if (!nutMo || !side) return;
    var mq = window.matchMedia("(max-width: 900px)");

    function datMo(mo) {
      document.body.classList.toggle("nav-open", mo);
      nutMo.setAttribute("aria-expanded", mo ? "true" : "false");
      capNhatInert(); // bỏ inert trước khi đưa focus vào menu
      if (mo) {
        var dangChon = side.querySelector(".side-link.is-active") || side.querySelector(".side-link");
        if (dangChon) dangChon.focus();
      } else if (side.contains(document.activeElement)) {
        nutMo.focus();
      }
    }
    // Trên màn hình nhỏ, menu đóng thì không cho Tab vào các link bên trong
    function capNhatInert() {
      if (mq.matches && !document.body.classList.contains("nav-open")) side.setAttribute("inert", "");
      else side.removeAttribute("inert");
    }
    nutMo.addEventListener("click", function () { datMo(true); });
    if (nutDong) nutDong.addEventListener("click", function () { datMo(false); });
    if (nen) nen.addEventListener("click", function () { datMo(false); });
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && document.body.classList.contains("nav-open")) { datMo(false); }
    });
    // Xoay ngang / phóng to sang khổ máy tính: bỏ trạng thái ngăn kéo
    mq.addEventListener("change", function () {
      if (!mq.matches) document.body.classList.remove("nav-open");
      capNhatInert();
    });
    capNhatInert();
  })();

  // Điện thoại (≤ 640px): ô tìm kiếm trên topbar thu thành nút kính lúp
  (function () {
    var nut = $("btnMoTimKiem"), form = $("topSearch");
    var topbar = document.querySelector(".admin-topbar");
    if (!nut || !form || !topbar) return;
    nut.addEventListener("click", function () {
      var mo = !topbar.classList.contains("is-searching");
      topbar.classList.toggle("is-searching", mo);
      nut.setAttribute("aria-expanded", mo ? "true" : "false");
      if (mo) { var o = form.querySelector("input"); if (o) o.focus(); }
    });
  })();

  // Bảng (Khách hàng, Danh mục): gắn tên cột cho từng ô để CSS hiển thị dạng thẻ trên điện thoại
  document.querySelectorAll("table.contact-table").forEach(function (bang) {
    var tenCot = Array.prototype.map.call(bang.querySelectorAll("thead th"), function (th) {
      return th.textContent.replace(/\s+/g, " ").trim();
    });
    bang.querySelectorAll("tbody tr").forEach(function (tr) {
      Array.prototype.forEach.call(tr.children, function (td, i) {
        if (tenCot[i]) td.setAttribute("data-label", tenCot[i]);
      });
    });
  });

  /* ---------- Chuông thông báo khách hàng mới ---------- */
  function dinhDangThoiGian(s) {
    var m = String(s || "").match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/);
    if (!m) return "";
    return m[3] + "/" + m[2] + "/" + m[1] + " " + m[4] + ":" + m[5];
  }

  function khoiTaoThongBao() {
    var nut = $("btnThongBao");
    var panel = $("bellPanel");
    if (!nut || !panel) return;

    var wrap = $("bellWrap");
    var badge = $("thongBaoBadge");
    var list = $("bellList");
    var dem = $("bellCount");
    var dangMo = false;

    function dongPanel() {
      panel.hidden = true;
      dangMo = false;
      nut.setAttribute("aria-expanded", "false");
    }

    function moPanel() {
      panel.hidden = false;
      dangMo = true;
      nut.setAttribute("aria-expanded", "true");
    }

    nut.addEventListener("click", function (e) {
      // Khi JS tắt, thẻ <a> vẫn mở thẳng trang khách hàng
      e.preventDefault();
      if (dangMo) { dongPanel(); return; }
      moPanel();
      taiThongBao();
    });

    document.addEventListener("click", function (e) {
      if (dangMo && wrap && !wrap.contains(e.target)) dongPanel();
    });

    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && dangMo) dongPanel();
    });

    function veDanhSach(d) {
      var n = Number(d.soMoi) || 0;
      if (badge) {
        badge.hidden = n === 0;
        badge.textContent = n > 99 ? "99+" : String(n);
      }
      if (dem) dem.textContent = n + " chưa liên hệ";
      if (!list) return;

      var items = d.items || [];
      list.innerHTML = items.length ? items.map(function (x) {
        var chu = String(x.ten || "?").trim().charAt(0).toUpperCase();
        return '<a class="bell-item" href="/admin/contact/?sapXep=trangThai&huong=asc">' +
          '<span class="bell-ava">' + esc(chu) + "</span>" +
          '<span class="bell-body">' +
            '<span class="bell-ten">' + esc(x.ten) + "</span>" +
            '<span class="bell-noidung">' + esc(x.noi_dung) + "</span>" +
            '<span class="bell-time">' + esc(dinhDangThoiGian(x.created_at)) + "</span>" +
          "</span></a>";
      }).join("") : '<p class="bell-empty">Chưa có khách hàng mới.</p>';
    }

    var soCu = badge ? (parseInt(badge.textContent, 10) || 0) : 0;
    var daChayLanDau = false;

    function taiThongBao() {
      fetch("/api/notifications.php", { credentials: "same-origin" })
        .then(function (res) { return res.ok ? res.json() : null; })
        .then(function (d) {
          if (!d || typeof d.soMoi === "undefined") return;
          if (daChayLanDau && d.soMoi > soCu) {
            toast("Có " + (d.soMoi - soCu) + " khách hàng mới gửi thông tin.");
            if (badge) {
              badge.classList.remove("is-pulse");
              void badge.offsetWidth;
              badge.classList.add("is-pulse");
            }
          }
          soCu = d.soMoi;
          daChayLanDau = true;
          veDanhSach(d);
        })
        .catch(function () {});
    }

    taiThongBao();
    setInterval(taiThongBao, 45000);
    // Đổi trạng thái khách ở trang Khách hàng: cập nhật số trên chuông ngay
    document.addEventListener("admin:khach-doi-trang-thai", function (e) {
      if (e.detail && typeof e.detail.soMoi === "number") soCu = e.detail.soMoi;
      taiThongBao();
    });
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

  /* ---------- Phần dùng chung cho các file trang (assets/js/admin/<mục>.js) ----------
     veLai:   hàm vẽ lại danh sách/số liệu sau khi tải xong dữ liệu
     khoiTao: hàm điền form, gắn sự kiện — chạy sau veLai */
  var A = window.Admin = {
    D: D, veLai: [], khoiTao: [],
    $: $,
    ganSuKien: ganSuKien,
    chuyenKemThongBao: chuyenKemThongBao,
    toast: toast,
    baoLoi: baoLoi,
    hoiXacNhan: hoiXacNhan,
    khoiTaoEditor: khoiTaoEditor,
    datNoiDungEditor: datNoiDungEditor,
    layNoiDungEditor: layNoiDungEditor,
    taiAnhLenServer: taiAnhLenServer,
    ganAnh: ganAnh,
    timTheoKhoaLocal: timTheoKhoaLocal,
    chiaTrang: chiaTrang,
    vePhanTrang: vePhanTrang,
    ganPhanTrang: ganPhanTrang,
    apiAuth: apiAuth,
    doiMatKhauAPI: doiMatKhauAPI
  };

  /* ---------- Khởi tạo: kiểm tra phiên đăng nhập phía máy chủ ----------
     Chờ DOMContentLoaded để file của trang (nạp sau file này) đăng ký xong. */
  function chay(ds) { ds.forEach(function (fn) { fn(); }); }

  document.addEventListener("DOMContentLoaded", function () {
    var duLieuXong = window.InoxDataReady || Promise.resolve();
    Promise.all([layPhien(), duLieuXong]).then(function (res) {
      var me = res[0];
      if (me && me.loggedIn) {
        khoiTaoThongBao();
        // Đã đăng nhập: tải bản đầy đủ (kèm nội dung dài) rồi mới điền trang
        D.taiTuServer(true).then(function () {
          chay(A.veLai);
          chay(A.khoiTao);
          hienThongBaoTuPhienTruoc();
        }, function () {
          chay(A.veLai);
          chay(A.khoiTao);
        });
      } else if ($("loginUser")) {
        $("loginUser").focus();
      }
    }).catch(function () {
      if ($("loginUser")) $("loginUser").focus();
    });
  });
})();
