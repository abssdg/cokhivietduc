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
     băm bằng password_hash() trong MySQL (bảng admin_users)
     — xem api/db.php. Đổi mật khẩu ở trang Cài đặt.
   - Quản lí sản phẩm & bài viết, lưu thật vào MySQL qua API
     (/api/products.php, /api/articles.php) bằng InoxData.
     Thêm/sửa xong chuyển về trang danh sách kèm thông báo;
     xoá có trang xác nhận riêng.
   - Ảnh tải lên được thu nhỏ còn tối đa 1600px, đổi sang WebP và đặt tên theo tiêu đề.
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

  /* ---------- Giá: tự format 100000 -> 100.000 đ ---------- */
  function dinhDangGiaVN(raw) {
    var s = String(raw || "").trim();
    if (!s) return "";
    // Nếu có chữ (ví dụ "Liên hệ") thì giữ nguyên
    if (/[a-zA-ZÀ-ỹ]/.test(s.replace(/đ/gi, "").trim())) return s;
    var digits = s.replace(/[^\d]/g, "");
    if (!digits) return s;
    return digits.replace(/\B(?=(\d{3})+(?!\d))/g, ".") + " đ";
  }

  function ganFormatGia(id) {
    var el = $(id);
    if (!el) return;
    el.addEventListener("blur", function () { el.value = dinhDangGiaVN(el.value); });
    el.addEventListener("change", function () { el.value = dinhDangGiaVN(el.value); });
  }
  ganFormatGia("spGia");
  ganFormatGia("spGiaCu");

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

  var quillSP = khoiTaoEditor("spNoiDung", "Nhập nội dung chi tiết sản phẩm...", "spTen");
  var quillBV = khoiTaoEditor("bvNoiDung", "Nhập nội dung bài viết...", "bvTieuDe");

  /* ---------- Ảnh: chọn file -> upload lên /uploads/ ---------- */

  // goiY: tiêu đề đang nhập, máy chủ dùng làm tên file (vd ban-inox-304-ab12cd34ef.webp)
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

  var capNhatPrevSP = ganAnh("spAnhFile", "spAnhUrl", "spAnhPreview", "spTen");
  var capNhatPrevBV = ganAnh("bvAnhFile", "bvAnhUrl", "bvAnhPreview", "bvTieuDe");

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

  /* ---------- Phân trang danh sách: 20 dòng mỗi trang ---------- */

  var SO_DONG_MOI_TRANG = 20;
  var spTrang = 1;
  var bvTrang = 1;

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

  ganPhanTrang("spPagination", function (p) {
    spTrang = p;
    renderSP();
    window.scrollTo({ top: 0, behavior: "smooth" });
  });
  ganPhanTrang("bvPagination", function (p) {
    bvTrang = p;
    renderBV();
    window.scrollTo({ top: 0, behavior: "smooth" });
  });

  // Sản phẩm: chọn/xóa
  (function () {
    var listEl = $("spListAdmin");
    if (!listEl) return;

    listEl.addEventListener("change", function (e) {
      var cb = e.target.closest ? e.target.closest(".sp-check") : null;
      if (!cb) return;
      var id = cb.getAttribute("data-id");
      if (!id) return;
      spDaChon[id] = cb.checked;
      capNhatBulkSP();
    });

    listEl.addEventListener("click", function (e) {
      var star = e.target.closest ? e.target.closest(".sp-star") : null;
      if (star) {
        var spId = star.getAttribute("data-id");
        var spCu = spId ? D.timSP(spId) : null;
        if (!spCu) { toast("Không tìm thấy sản phẩm."); return; }
        var noiBatMoi = !spCu.noiBat;
        var tenSP = star.getAttribute("data-ten") || spCu.ten || "sản phẩm";
        star.classList.toggle("is-active", noiBatMoi);
        star.setAttribute("aria-pressed", noiBatMoi ? "true" : "false");
        var banSao = Object.assign({}, spCu, { noiBat: noiBatMoi });
        function capNhatDongSao(trangThai) {
          star.classList.toggle("is-active", trangThai);
          star.setAttribute("aria-pressed", trangThai ? "true" : "false");
          var row = star.closest ? star.closest(".row-item") : null;
          var meta = row ? row.querySelector(".row-main span") : null;
          if (meta) {
            meta.textContent = (spCu.danhMuc || "") + (spCu.nhan ? " · " + spCu.nhan : "") + (trangThai ? " · nổi bật trang chủ" : "");
          }
        }
        D.luuSPTrenServer(banSao, false).then(function () {
          // Cache đã cập nhật trong luuSPTrenServer; chỉ giữ trạng thái trên dòng này,
          // không render lại cả danh sách (tránh giật/load lại ảnh).
          capNhatDongSao(noiBatMoi);
          toast(noiBatMoi
            ? "Đã đưa “" + tenSP + "” vào mục Sản phẩm bán chạy."
            : "Đã bỏ “" + tenSP + "” khỏi mục Sản phẩm bán chạy.");
        }).catch(function (err) {
          capNhatDongSao(!!spCu.noiBat);
          toast(err.message || "Không lưu được trạng thái ngôi sao.");
        });
        return;
      }
      var btn = e.target.closest ? e.target.closest(".sp-del-one") : null;
      if (!btn) return;
      var id = btn.getAttribute("data-id");
      var ten = btn.getAttribute("data-ten") || "sản phẩm này";
      hoiXacNhan('Xóa sản phẩm "' + ten + '"? Hành động này không thể hoàn tác.', "Xóa").then(function (ok) {
        if (!ok) return;
        D.xoaSPTrenServer(id).then(function () {
          sauKhiXoaSP([id]);
          toast("Đã xóa sản phẩm.");
        }).catch(function (err) {
          toast(err.message || "Không xóa được sản phẩm.");
        });
      });
    });

    ganSuKien("spBulkToggle", "click", function () { datCheDoChonSP(true); });
    ganSuKien("spHuyChon", "click", function () { datCheDoChonSP(false); });

    ganSuKien("spChonTatCa", "change", function () {
      var checked = !!$("spChonTatCa").checked;
      document.querySelectorAll("#spListAdmin .sp-check").forEach(function (cb) {
        cb.checked = checked;
        var id = cb.getAttribute("data-id");
        if (id) spDaChon[id] = checked;
      });
      capNhatBulkSP();
    });

    ganSuKien("spXoaNhieu", "click", function () {
      var ids = Object.keys(spDaChon).filter(function (k) { return spDaChon[k]; });
      if (!ids.length) return;
      hoiXacNhan("Xóa " + ids.length + " sản phẩm đã chọn? Hành động này không thể hoàn tác.", "Xóa " + ids.length + " sản phẩm").then(function (ok) {
        if (!ok) return;
        Promise.all(ids.map(function (id) {
          return D.xoaSPTrenServer(id).then(function () { delete spDaChon[id]; });
        })).then(function () {
          sauKhiXoaSP(ids);
          toast("Đã xóa " + ids.length + " sản phẩm.");
          datCheDoChonSP(false);
        }).catch(function (err) {
          var thanhCongSP = ids.filter(function (x) { return !spDaChon[x]; });
          if (thanhCongSP.length) sauKhiXoaSP(thanhCongSP);
          toast(err.message || "Có lỗi khi xóa một số sản phẩm.");
        });
      });
    });
  })();

  // Tin tức: chọn/xóa
  (function () {
    var listEl = $("bvListAdmin");
    if (!listEl) return;

    listEl.addEventListener("change", function (e) {
      var cb = e.target.closest ? e.target.closest(".bv-check") : null;
      if (!cb) return;
      var id = cb.getAttribute("data-id");
      if (!id) return;
      bvDaChon[id] = cb.checked;
      capNhatBulkBV();
    });

    listEl.addEventListener("click", function (e) {
      var star = e.target.closest ? e.target.closest(".bv-star") : null;
      if (star) {
        var bvId = star.getAttribute("data-id");
        var bvCu = bvId ? D.timBV(bvId) : null;
        if (!bvCu) { toast("Không tìm thấy bài viết."); return; }
        var noiBatMoi = !bvCu.noiBat;
        var tenBV = star.getAttribute("data-ten") || bvCu.tieuDe || "bài viết";
        function capNhatDongSaoBV(trangThai) {
          star.classList.toggle("is-active", trangThai);
          star.setAttribute("aria-pressed", trangThai ? "true" : "false");
          var row = star.closest ? star.closest(".row-item") : null;
          var meta = row ? row.querySelector(".row-main span") : null;
          if (meta) {
            meta.textContent = (bvCu.chuyenMuc || "") + " · " + D.dinhDangNgay(bvCu.ngay) + (trangThai ? " · nổi bật" : "");
          }
        }
        capNhatDongSaoBV(noiBatMoi);
        D.luuBVTrenServer(Object.assign({}, bvCu, { noiBat: noiBatMoi }), false).then(function () {
          capNhatDongSaoBV(noiBatMoi);
          toast(noiBatMoi
            ? "Đã đưa “" + tenBV + "” vào mục nổi bật."
            : "Đã bỏ “" + tenBV + "” khỏi mục nổi bật.");
        }).catch(function (err) {
          capNhatDongSaoBV(!!bvCu.noiBat);
          toast(err.message || "Không lưu được trạng thái ngôi sao.");
        });
        return;
      }
      var btn = e.target.closest ? e.target.closest(".bv-del-one") : null;
      if (!btn) return;
      var id = btn.getAttribute("data-id");
      var ten = btn.getAttribute("data-ten") || "bài viết này";
      hoiXacNhan('Xóa bài viết "' + ten + '"? Hành động này không thể hoàn tác.', "Xóa").then(function (ok) {
        if (!ok) return;
        D.xoaBVTrenServer(id).then(function () {
          sauKhiXoaBV([id]);
          toast("Đã xóa bài viết.");
        }).catch(function (err) {
          toast(err.message || "Không xóa được bài viết.");
        });
      });
    });

    ganSuKien("bvBulkToggle", "click", function () { datCheDoChonBV(true); });
    ganSuKien("bvHuyChon", "click", function () { datCheDoChonBV(false); });

    ganSuKien("bvChonTatCa", "change", function () {
      var checked = !!$("bvChonTatCa").checked;
      document.querySelectorAll("#bvListAdmin .bv-check").forEach(function (cb) {
        cb.checked = checked;
        var id = cb.getAttribute("data-id");
        if (id) bvDaChon[id] = checked;
      });
      capNhatBulkBV();
    });

    ganSuKien("bvXoaNhieu", "click", function () {
      var ids = Object.keys(bvDaChon).filter(function (k) { return bvDaChon[k]; });
      if (!ids.length) return;
      hoiXacNhan("Xóa " + ids.length + " bài viết đã chọn? Hành động này không thể hoàn tác.", "Xóa " + ids.length + " bài viết").then(function (ok) {
        if (!ok) return;
        Promise.all(ids.map(function (id) {
          return D.xoaBVTrenServer(id).then(function () { delete bvDaChon[id]; });
        })).then(function () {
          sauKhiXoaBV(ids);
          toast("Đã xóa " + ids.length + " bài viết.");
          datCheDoChonBV(false);
        }).catch(function (err) {
          var thanhCongBV = ids.filter(function (x) { return !bvDaChon[x]; });
          if (thanhCongBV.length) sauKhiXoaBV(thanhCongBV);
          toast(err.message || "Có lỗi khi xóa một số bài viết.");
        });
      });
    });
  })();

  /* ---------- SẢN PHẨM ---------- */

  var spDaChon = {};
  var spDangChonNhieu = false;

  function datCheDoChonSP(bat) {
    spDangChonNhieu = !!bat;
    var listEl = $("spListAdmin");
    var actions = $("spBulkActions");
    var toggle = $("spBulkToggle");
    if (listEl) listEl.classList.toggle("is-selecting", spDangChonNhieu);
    if (actions) actions.hidden = !spDangChonNhieu;
    if (toggle) toggle.hidden = spDangChonNhieu;
    if (!spDangChonNhieu) {
      spDaChon = {};
      var all = $("spChonTatCa");
      if (all) { all.checked = false; all.indeterminate = false; }
      document.querySelectorAll("#spListAdmin .sp-check").forEach(function (cb) { cb.checked = false; });
    }
    capNhatBulkSP();
  }

  function capNhatBulkSP() {
    var ids = Object.keys(spDaChon).filter(function (k) { return spDaChon[k]; });
    var n = ids.length;
    var bar = $("spBulkBar");
    var count = $("spBulkCount");
    var btn = $("spXoaNhieu");
    var all = $("spChonTatCa");
    if (count) count.textContent = "Đã chọn " + n;
    if (btn) btn.disabled = n === 0;
    if (bar) bar.hidden = !$("spListAdmin") || !$("spListAdmin").querySelector(".row-item");
    var toggle = $("spBulkToggle");
    var actions = $("spBulkActions");
    if (toggle) toggle.hidden = spDangChonNhieu || (bar && bar.hidden);
    if (actions) actions.hidden = !spDangChonNhieu || (bar && bar.hidden);
    if (all) {
      var boxes = document.querySelectorAll("#spListAdmin .row-check");
      var checked = document.querySelectorAll("#spListAdmin .row-check:checked");
      all.checked = boxes.length > 0 && checked.length === boxes.length;
      all.indeterminate = checked.length > 0 && checked.length < boxes.length;
    }
  }

  function locSP() {
    var list = D.laySP();
    var tuKhoa = $("spSearch") ? $("spSearch").value.trim().toLowerCase() : "";
    var cat = $("spCatFilter") ? $("spCatFilter").value : "";
    return list.filter(function (sp) {
      if (cat && sp.danhMuc !== cat) return false;
      if (tuKhoa && (sp.ten + " " + sp.gia + " " + sp.danhMuc).toLowerCase().indexOf(tuKhoa) === -1) return false;
      return true;
    });
  }

  // Xóa xong: bỏ đúng các dòng đã xóa khỏi DOM, không dựng lại cả danh sách (tránh giật/load lại ảnh)
  function sauKhiXoaSP(ids) {
    var listEl = $("spListAdmin");
    if (!listEl) return;
    ids.forEach(function (id) { delete spDaChon[id]; });
    listEl.querySelectorAll(".row-item").forEach(function (row) {
      var rid = row.getAttribute("data-id");
      if (ids.some(function (id) { return String(id) === String(rid); })) row.remove();
    });
    if (!listEl.querySelector(".row-item")) {
      // Trang hiện tại trống: quay về trang có dữ liệu gần nhất bằng render đầy đủ (trường hợp hiếm)
      var pg0 = chiaTrang(locSP(), spTrang);
      spTrang = pg0.trang;
      renderSP();
      return;
    }
    var pg = chiaTrang(locSP(), spTrang);
    spTrang = pg.trang;
    // Kéo các dòng đầu trang sau lên lấp chỗ trống (chỉ thêm dòng mới, không dựng lại các dòng cũ)
    var soDongHienTai = listEl.querySelectorAll(".row-item").length;
    if (pg.ds.length > soDongHienTai) {
      var htmlThem = pg.ds.slice(soDongHienTai).map(veDongSP).join("");
      if (htmlThem) listEl.insertAdjacentHTML("beforeend", htmlThem);
    }
    vePhanTrang("spPagination", pg, "sản phẩm");
    capNhatBulkSP();
  }

  function veDongSP(sp) {
    var checked = spDaChon[sp.id] ? " checked" : "";
    return '<div class="row-item" data-id="' + esc(sp.id) + '">' +
      '<label class="row-check-wrap"><input type="checkbox" class="row-check sp-check" data-id="' + esc(sp.id) + '"' + checked + '></label>' +
      '<img class="thumb" src="' + esc(sp.anh) + '" alt="">' +
      '<div class="row-main">' +
        "<b>" + esc(sp.ten) + "</b>" +
        '<span>' + esc(sp.danhMuc) + (sp.nhan ? " · " + esc(sp.nhan) : "") +
        (sp.noiBat ? " · nổi bật trang chủ" : "") + "</span>" +
        '<span class="gia">' + esc(sp.gia || "Chưa có giá") + "</span>" +
      "</div>" +
      '<div class="row-actions">' +
        '<button type="button" class="btn-star sp-star' + (sp.noiBat ? " is-active" : "") + '" data-id="' + esc(sp.id) + '" data-ten="' + esc(sp.ten) + '" aria-pressed="' + (sp.noiBat ? "true" : "false") + '" title="Sản phẩm bán chạy" aria-label="Sản phẩm bán chạy">' +
          '<svg viewBox="0 0 24 24" stroke-width="1.8" stroke-linejoin="round"><path d="M12 17.27 18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>' +
        '</button>' +
        '<a class="btn btn-small" target="_blank" rel="noopener" href="/san-pham/' + encodeURIComponent(sp.slug || sp.id) + '">Xem</a>' +
        '<a class="btn btn-small" href="edit.php?id=' + encodeURIComponent(sp.id) + '">Sửa</a>' +
        '<button type="button" class="btn-icon-danger sp-del-one" data-id="' + esc(sp.id) + '" data-ten="' + esc(sp.ten) + '" title="Xóa" aria-label="Xóa">' +
          '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16"/><path d="M9 7V5h6v2"/><path d="M7 7l1 12h8l1-12"/></svg>' +
        '</button>' +
      "</div></div>";
  }

  function renderSP() {
    if (!$("spListAdmin")) return;
    var list = D.laySP();
    dienSelectDanhMuc($("spCatFilter"), list, true);
    if ($("spDanhMuc")) dienSelectDanhMuc($("spDanhMuc"), list, false);

    var loc = locSP();

    var pg = chiaTrang(loc, spTrang);
    spTrang = pg.trang;

    $("spListAdmin").innerHTML = pg.ds.length ? pg.ds.map(veDongSP).join("")
      : '<p class="empty">Chưa có sản phẩm nào khớp. Bấm “+ Thêm sản phẩm” để tạo.</p>';
    vePhanTrang("spPagination", pg, "sản phẩm");
    var bar = $("spBulkBar");
    if (bar) bar.hidden = pg.ds.length === 0;
    var listEl = $("spListAdmin");
    if (listEl) listEl.classList.toggle("is-selecting", spDangChonNhieu);
    capNhatBulkSP();
  }

  function moFormSP(sp) {
    if (!$("spForm")) return;
    $("spFormTitle").textContent = sp ? "Sửa sản phẩm" : "Thêm sản phẩm";
    $("spId").value = sp ? sp.id : "";
    $("spTen").value = sp ? sp.ten : "";
    $("spGia").value = sp ? dinhDangGiaVN(sp.gia) : "";
    $("spGiaCu").value = sp ? dinhDangGiaVN(sp.giaCu || "") : "";
    dienSelectDanhMuc($("spDanhMuc"), D.laySP(), false);
    if (sp) {
      $("spDanhMuc").value = sp.danhMuc;
      if ($("spDanhMuc").value !== sp.danhMuc) {
        var o = document.createElement("option");
        o.value = sp.danhMuc; o.textContent = sp.danhMuc;
        $("spDanhMuc").appendChild(o); $("spDanhMuc").value = sp.danhMuc;
      }
    }
    var nhan = sp ? (sp.nhan || "") : "";
    if ($("spNhanBanChay")) $("spNhanBanChay").checked = nhan.indexOf("Bán chạy") !== -1;
    if ($("spNhanMoi")) $("spNhanMoi").checked = nhan.indexOf("Mới") !== -1;
    $("spAnhUrl").value = sp ? sp.anh : "";
    $("spAnhFile").value = "";
    capNhatPrevSP();
    $("spMoTa").value = sp ? sp.moTa : "";
    $("spThongSo").value = sp ? (sp.thongSo || []).join("\n") : "";
    datNoiDungEditor(quillSP, "spNoiDung", sp ? sp.noiDung : "");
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
      gia: dinhDangGiaVN($("spGia").value.trim()),
      giaCu: dinhDangGiaVN($("spGiaCu").value.trim()),
      anh: $("spAnhUrl").value.trim() || "/assets/images/chup-hut-khoi.png",
      anhPhu: cu ? (cu.anhPhu || []) : [],
      nhan: (function () {
        var arr = [];
        if ($("spNhanBanChay") && $("spNhanBanChay").checked) arr.push("Bán chạy");
        if ($("spNhanMoi") && $("spNhanMoi").checked) arr.push("Mới");
        return arr.join(", ");
      })(),
      danhMuc: $("spDanhMuc").value || "Sản phẩm khác",
      noiBat: cu ? !!cu.noiBat : false,
      macDinh: cu ? !!cu.macDinh : false,
      moTa: $("spMoTa").value.trim(),
      thongSo: $("spThongSo").value.split("\n").map(function (x) { return x.trim(); }).filter(Boolean),
      noiDung: layNoiDungEditor(quillSP, "spNoiDung")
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

  ganSuKien("spSearch", "input", function () {
    spTrang = 1;
    renderSP();
  });
  ganSuKien("spCatFilter", "change", function () {
    // Giữ lựa chọn lọc khi render lại (renderSP đọc lại giá trị select)
    spTrang = 1;
    renderSP();
  });

  /* ---------- BÀI VIẾT ---------- */

  var bvDaChon = {};
  var bvDangChonNhieu = false;

  function datCheDoChonBV(bat) {
    bvDangChonNhieu = !!bat;
    var listEl = $("bvListAdmin");
    var actions = $("bvBulkActions");
    var toggle = $("bvBulkToggle");
    if (listEl) listEl.classList.toggle("is-selecting", bvDangChonNhieu);
    if (actions) actions.hidden = !bvDangChonNhieu;
    if (toggle) toggle.hidden = bvDangChonNhieu;
    if (!bvDangChonNhieu) {
      bvDaChon = {};
      var all = $("bvChonTatCa");
      if (all) { all.checked = false; all.indeterminate = false; }
      document.querySelectorAll("#bvListAdmin .bv-check").forEach(function (cb) { cb.checked = false; });
    }
    capNhatBulkBV();
  }

  function capNhatBulkBV() {
    var ids = Object.keys(bvDaChon).filter(function (k) { return bvDaChon[k]; });
    var n = ids.length;
    var bar = $("bvBulkBar");
    var count = $("bvBulkCount");
    var btn = $("bvXoaNhieu");
    var all = $("bvChonTatCa");
    if (count) count.textContent = "Đã chọn " + n;
    if (btn) btn.disabled = n === 0;
    if (bar) bar.hidden = !$("bvListAdmin") || !$("bvListAdmin").querySelector(".row-item");
    var toggle = $("bvBulkToggle");
    var actions = $("bvBulkActions");
    if (toggle) toggle.hidden = bvDangChonNhieu || (bar && bar.hidden);
    if (actions) actions.hidden = !bvDangChonNhieu || (bar && bar.hidden);
    if (all) {
      var boxes = document.querySelectorAll("#bvListAdmin .row-check");
      var checked = document.querySelectorAll("#bvListAdmin .row-check:checked");
      all.checked = boxes.length > 0 && checked.length === boxes.length;
      all.indeterminate = checked.length > 0 && checked.length < boxes.length;
    }
  }

  function locBV() {
    var list = D.layBV();
    var tuKhoa = $("bvSearch") ? $("bvSearch").value.trim().toLowerCase() : "";
    return list.filter(function (bv) {
      return !tuKhoa || (bv.tieuDe + " " + bv.chuyenMuc).toLowerCase().indexOf(tuKhoa) !== -1;
    });
  }

  // Xóa xong: bỏ đúng các dòng đã xóa khỏi DOM, không dựng lại cả danh sách (tránh giật/load lại ảnh)
  function sauKhiXoaBV(ids) {
    var listEl = $("bvListAdmin");
    if (!listEl) return;
    ids.forEach(function (id) { delete bvDaChon[id]; });
    listEl.querySelectorAll(".row-item").forEach(function (row) {
      var rid = row.getAttribute("data-id");
      if (ids.some(function (id) { return String(id) === String(rid); })) row.remove();
    });
    if (!listEl.querySelector(".row-item")) {
      var pg0 = chiaTrang(locBV(), bvTrang);
      bvTrang = pg0.trang;
      renderBV();
      return;
    }
    var pg = chiaTrang(locBV(), bvTrang);
    bvTrang = pg.trang;
    // Kéo các dòng đầu trang sau lên lấp chỗ trống (chỉ thêm dòng mới, không dựng lại các dòng cũ)
    var soDongHienTai = listEl.querySelectorAll(".row-item").length;
    if (pg.ds.length > soDongHienTai) {
      var htmlThem = pg.ds.slice(soDongHienTai).map(veDongBV).join("");
      if (htmlThem) listEl.insertAdjacentHTML("beforeend", htmlThem);
    }
    vePhanTrang("bvPagination", pg, "bài viết");
    capNhatBulkBV();
  }

  function veDongBV(bv) {
    var checked = bvDaChon[bv.id] ? " checked" : "";
    return '<div class="row-item" data-id="' + esc(bv.id) + '">' +
      '<label class="row-check-wrap"><input type="checkbox" class="row-check bv-check" data-id="' + esc(bv.id) + '"' + checked + '></label>' +
      '<img class="thumb" src="' + esc(bv.anh) + '" alt="">' +
      '<div class="row-main">' +
        "<b>" + esc(bv.tieuDe) + "</b>" +
        '<span>' + esc(bv.chuyenMuc) + " · " + esc(D.dinhDangNgay(bv.ngay)) + (bv.noiBat ? " · nổi bật" : "") + "</span>" +
      "</div>" +
      '<div class="row-actions">' +
        '<button type="button" class="btn-star bv-star' + (bv.noiBat ? " is-active" : "") + '" data-id="' + esc(bv.id) + '" data-ten="' + esc(bv.tieuDe) + '" aria-pressed="' + (bv.noiBat ? "true" : "false") + '" title="Bài viết nổi bật" aria-label="Bài viết nổi bật">' +
          '<svg viewBox="0 0 24 24" stroke-width="1.8" stroke-linejoin="round"><path d="M12 17.27 18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>' +
        '</button>' +
        '<a class="btn btn-small" target="_blank" rel="noopener" href="/tin-tuc/' + encodeURIComponent(bv.slug || bv.id) + '">Xem</a>' +
        '<a class="btn btn-small" href="edit.php?id=' + encodeURIComponent(bv.id) + '">Sửa</a>' +
        '<button type="button" class="btn-icon-danger bv-del-one" data-id="' + esc(bv.id) + '" data-ten="' + esc(bv.tieuDe) + '" title="Xóa" aria-label="Xóa">' +
          '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16"/><path d="M9 7V5h6v2"/><path d="M7 7l1 12h8l1-12"/></svg>' +
        '</button>' +
      "</div></div>";
  }

  function renderBV() {
    if (!$("bvListAdmin")) return;
    var loc = locBV();

    var pg = chiaTrang(loc, bvTrang);
    bvTrang = pg.trang;

    $("bvListAdmin").innerHTML = pg.ds.length ? pg.ds.map(veDongBV).join("")
      : '<p class="empty">Chưa có bài viết nào. Bấm “+ Viết bài mới” để tạo.</p>';
    vePhanTrang("bvPagination", pg, "bài viết");
    var bar = $("bvBulkBar");
    if (bar) bar.hidden = pg.ds.length === 0;
    var listEl = $("bvListAdmin");
    if (listEl) listEl.classList.toggle("is-selecting", bvDangChonNhieu);
    capNhatBulkBV();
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
    datNoiDungEditor(quillBV, "bvNoiDung", bv ? bv.noiDung : "");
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
      noiBat: cu ? !!cu.noiBat : false,
      noiDung: layNoiDungEditor(quillBV, "bvNoiDung")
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

  ganSuKien("bvSearch", "input", function () {
    bvTrang = 1;
    renderBV();
  });

  /* ---------- Tổng quan: thẻ chỉ số + danh sách gần đây ---------- */

  function dongMiniSP(sp, dongPhu) {
    return '<div class="mini-row">' +
      '<img class="thumb" src="' + esc(sp.anh) + '" alt="">' +
      '<div class="mini-main"><b>' + esc(sp.ten) + "</b><span>" + esc(dongPhu) + "</span></div>" +
      '<a class="btn btn-small" href="/admin/product/edit.php?id=' + encodeURIComponent(sp.id) + '">Sửa</a>' +
      "</div>";
  }

  function dongMiniBV(bv) {
    return '<div class="mini-row">' +
      '<img class="thumb" src="' + esc(bv.anh) + '" alt="">' +
      '<div class="mini-main"><b>' + esc(bv.tieuDe) + "</b><span>" +
      esc(bv.chuyenMuc) + " · " + esc(D.dinhDangNgay(bv.ngay)) + "</span></div>" +
      '<a class="btn btn-small" href="/admin/news/edit.php?id=' + encodeURIComponent(bv.id) + '">Sửa</a>' +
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
          tg: x.updatedAt || x.createdAt || "", ca: x.createdAt || "", href: "/admin/product/edit.php?id=" + encodeURIComponent(x.id) });
      });
      bv.forEach(function (x) {
        suKien.push({ loai: "Tin tức", ten: x.tieuDe, anh: x.anh, phu: x.chuyenMuc, id: x.id,
          tg: x.updatedAt || x.createdAt || "", ca: x.createdAt || "", href: "/admin/news/edit.php?id=" + encodeURIComponent(x.id) });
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

    // Trang thêm/sửa sản phẩm (form.php?id=... là sửa, không có id là thêm)
    if ($("spForm")) {
      if (id) {
        var sp = D.timSP(id);
        if (sp) moFormSP(sp);
        else { toast("Không tìm thấy sản phẩm cần sửa."); setTimeout(function () { location.href = "/admin/product/"; }, 600); }
      } else {
        moFormSP(null);
      }
      return;
    }

    // Trang thêm/sửa bài viết (form.php?id=... là sửa, không có id là thêm)
    if ($("bvForm")) {
      if (id) {
        var bv = D.timBV(id);
        if (bv) moFormBV(bv);
        else { toast("Không tìm thấy bài viết cần sửa."); setTimeout(function () { location.href = "/admin/news/"; }, 600); }
      } else {
        moFormBV(null);
      }
    }
  }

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
      fetch("/api/khachhang.php", { credentials: "same-origin" })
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

  /* ---------- Khởi tạo: kiểm tra phiên đăng nhập phía máy chủ ---------- */

  var duLieuXong = window.InoxDataReady || Promise.resolve();
  Promise.all([layPhien(), duLieuXong]).then(function (res) {
    var me = res[0];
    if (me && me.loggedIn) {
      khoiTaoThongBao();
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
