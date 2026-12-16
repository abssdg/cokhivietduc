/* Sản phẩm: danh sách, chọn/xoá, form thêm/sửa */
(function () {
  var A = window.Admin;
  if (!A) return;
  var D = A.D;
  var esc = D.esc;
  var $ = A.$;
  var ganSuKien = A.ganSuKien;
  var chuyenKemThongBao = A.chuyenKemThongBao;
  var toast = A.toast;
  var baoLoi = A.baoLoi;
  var hoiXacNhan = A.hoiXacNhan;

  var khoiTaoEditor = A.khoiTaoEditor;
  var datNoiDungEditor = A.datNoiDungEditor;
  var layNoiDungEditor = A.layNoiDungEditor;
  var ganAnh = A.ganAnh;
  var taiAnhLenServer = A.taiAnhLenServer;
  var timTheoKhoaLocal = A.timTheoKhoaLocal;
  var chiaTrang = A.chiaTrang;
  var vePhanTrang = A.vePhanTrang;
  var ganPhanTrang = A.ganPhanTrang;

  /* Nút ngôi sao = nhãn "Bán chạy" (mục Sản phẩm bán chạy ở trang chủ) */
  function laBanChay(sp) { return (sp.nhan || "").indexOf("Bán chạy") !== -1; }

  var spTrang = 1;

  /* ---------- Giá: tự format 100000 -> 100.000 đ ---------- */
  function dinhDangGiaVN(raw) {
    var s = String(raw || "").trim();
    if (!s) return "";
    // Nếu có chữ (ví dụ "Liên hệ") thì giữ nguyên
    if (/[a-zA-ZÀ-ỹ]/.test(s.replace(/đ/gi, "").trim())) return s;
    var digits = s.replace(/[^\d]/g, "");
    if (!digits) return s;
    return digits.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
  }

  function ganFormatGia(id) {
    var el = $(id);
    if (!el) return;
    el.inputMode = "numeric"; // điện thoại mở bàn phím số
    // Vừa gõ vừa thêm dấu chấm, chỉ nhận số; giữ con trỏ đúng sau chữ số đang gõ
    el.addEventListener("input", function () {
      var conLai = el.value.slice(0, el.selectionStart).replace(/\D/g, "").length;
      el.value = dinhDangGiaVN(el.value.replace(/\D/g, ""));
      var viTri = 0;
      while (conLai > 0 && viTri < el.value.length) {
        if (/\d/.test(el.value.charAt(viTri))) conLai--;
        viTri++;
      }
      el.setSelectionRange(viTri, viTri);
    });
  }
  ganFormatGia("spGia");
  ganFormatGia("spGiaCu");

  var quillSP = khoiTaoEditor("spNoiDung", "Nhập nội dung chi tiết sản phẩm...", "spTen");
  var capNhatPrevSP = ganAnh("spAnhFile", "spAnhUrl", "spAnhPreview", "spTen");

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

  ganPhanTrang("spPagination", function (p) {
    spTrang = p;
    renderSP();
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
        var banChayMoi = !laBanChay(spCu);
        var tenSP = star.getAttribute("data-ten") || spCu.ten || "sản phẩm";
        star.classList.toggle("is-active", banChayMoi);
        star.setAttribute("aria-pressed", banChayMoi ? "true" : "false");
        var nhanKhac = (spCu.nhan || "").split(", ").filter(function (x) { return x && x !== "Bán chạy"; });
        var nhanMoi = (banChayMoi ? ["Bán chạy"] : []).concat(nhanKhac).join(", ");
        var banSao = Object.assign({}, spCu, { nhan: nhanMoi });
        function capNhatDongSao(trangThai) {
          star.classList.toggle("is-active", trangThai);
          star.setAttribute("aria-pressed", trangThai ? "true" : "false");
          var row = star.closest ? star.closest(".row-item") : null;
          var meta = row ? row.querySelector(".row-main span") : null;
          if (meta) {
            meta.textContent = (spCu.danhMuc || "") + ((trangThai === banChayMoi ? nhanMoi : spCu.nhan) ? " · " + (trangThai === banChayMoi ? nhanMoi : spCu.nhan) : "");
          }
        }
        D.luuSPTrenServer(banSao, false).then(function () {
          // Cache đã cập nhật trong luuSPTrenServer; chỉ giữ trạng thái trên dòng này,
          // không render lại cả danh sách (tránh giật/load lại ảnh).
          capNhatDongSao(banChayMoi);
          toast(banChayMoi
            ? "Đã đưa “" + tenSP + "” vào mục Sản phẩm bán chạy."
            : "Đã bỏ “" + tenSP + "” khỏi mục Sản phẩm bán chạy.");
        }).catch(function (err) {
          capNhatDongSao(laBanChay(spCu));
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
    var uuTien = $("spSapXep") ? $("spSapXep").value : "";
    var kq = list.filter(function (sp) {
      if (cat && sp.danhMuc !== cat) return false;
      if (tuKhoa && (sp.ten + " " + sp.gia + " " + sp.danhMuc).toLowerCase().indexOf(tuKhoa) === -1) return false;
      return true;
    });
    if (uuTien === "giaTang" || uuTien === "giaGiam") {
      var soGia = function (sp) { return Number(String(sp.gia).replace(/\D/g, "")) || 0; };
      var chieu = uuTien === "giaTang" ? 1 : -1;
      kq.sort(function (a, b) { return (soGia(a) - soGia(b)) * chieu; });
    } else if (uuTien) {
      var coNhan = function (sp) { return (sp.nhan || "").indexOf(uuTien) !== -1 ? 1 : 0; };
      kq.sort(function (a, b) { return coNhan(b) - coNhan(a); });
    }
    return kq;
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
        '<span>' + esc(sp.danhMuc) + (sp.nhan ? " · " + esc(sp.nhan) : "") + "</span>" +
        '<span class="gia">' + esc(sp.gia || "Chưa có giá") + "</span>" +
      "</div>" +
      '<div class="row-actions">' +
        '<button type="button" class="btn-star sp-star' + (laBanChay(sp) ? " is-active" : "") + '" data-id="' + esc(sp.id) + '" data-ten="' + esc(sp.ten) + '" aria-pressed="' + (laBanChay(sp) ? "true" : "false") + '" title="Sản phẩm bán chạy" aria-label="Sản phẩm bán chạy">' +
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

  /* ---------- Ảnh phụ (bảng Galery) ---------- */

  var spAnhPhu = [];
  var spDangTaiAnhPhu = 0;

  function veAnhPhu() {
    var box = $("spAnhPhuList");
    if (!box) return;
    box.innerHTML = spAnhPhu.map(function (url, i) {
      var so = i + 1;
      return '<div class="gallery-item">' +
        '<img src="' + esc(url) + '" alt="Ảnh phụ ' + so + '">' +
        '<div class="gallery-btns">' +
          '<button type="button" data-viec="truoc" data-i="' + i + '" aria-label="Đưa ảnh ' + so + ' lên trước"' + (i ? "" : " disabled") + '>‹</button>' +
          '<button type="button" data-viec="xoa" data-i="' + i + '" aria-label="Bỏ ảnh ' + so + '">×</button>' +
          '<button type="button" data-viec="sau" data-i="' + i + '" aria-label="Đưa ảnh ' + so + ' ra sau"' + (i < spAnhPhu.length - 1 ? "" : " disabled") + '>›</button>' +
        "</div></div>";
    }).join("");
  }

  ganSuKien("spAnhPhuList", "click", function (e) {
    var nut = e.target.closest("button[data-viec]");
    if (!nut) return;
    var i = Number(nut.getAttribute("data-i"));
    var viec = nut.getAttribute("data-viec");
    if (viec === "xoa") spAnhPhu.splice(i, 1);
    else {
      var j = viec === "truoc" ? i - 1 : i + 1;
      if (j < 0 || j >= spAnhPhu.length) return;
      var tam = spAnhPhu[i]; spAnhPhu[i] = spAnhPhu[j]; spAnhPhu[j] = tam;
    }
    veAnhPhu();
  });

  // Tải lần lượt từng file để giữ đúng thứ tự đã chọn
  ganSuKien("spAnhPhuFile", "change", function () {
    var input = $("spAnhPhuFile");
    var files = Array.prototype.slice.call(input.files || []);
    if (!files.length) return;
    input.value = "";
    spDangTaiAnhPhu++;
    toast("Đang tải " + files.length + " ảnh lên...");
    var loi = [];
    files.reduce(function (truoc, file) {
      return truoc.then(function () {
        return taiAnhLenServer(file, $("spTen").value).then(function (d) {
          if (d.url && spAnhPhu.indexOf(d.url) === -1) { spAnhPhu.push(d.url); veAnhPhu(); }
        }).catch(function (err) {
          loi.push(file.name + ": " + (err.message || "không tải được"));
        });
      });
    }, Promise.resolve()).then(function () {
      spDangTaiAnhPhu--;
      toast(loi.length ? loi.join("; ") : "Đã tải ảnh phụ. Bấm Lưu sản phẩm để giữ lại.");
    });
  });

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
    spAnhPhu = sp ? (sp.anhPhu || []).slice() : [];
    veAnhPhu();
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
    if (spDangTaiAnhPhu) { baoLoi("spFormError", "Ảnh phụ đang tải lên, chờ một chút rồi bấm Lưu."); return; }

    var list = D.laySP();
    var cu = timTheoKhoaLocal(list, $("spId").value);

    var sp = {
      id: cu ? cu.id : "",
      slug: cu ? (cu.slug || "") : D.slugify(ten),
      ten: ten,
      gia: dinhDangGiaVN($("spGia").value.trim()),
      giaCu: dinhDangGiaVN($("spGiaCu").value.trim()),
      anh: $("spAnhUrl").value.trim() || "/assets/images/chup-hut-khoi.png",
      anhPhu: spAnhPhu.slice(),
      nhan: (function () {
        var arr = [];
        if ($("spNhanBanChay") && $("spNhanBanChay").checked) arr.push("Bán chạy");
        if ($("spNhanMoi") && $("spNhanMoi").checked) arr.push("Mới");
        return arr.join(", ");
      })(),
      danhMuc: $("spDanhMuc").value || "Sản phẩm khác",
      noiBat: cu ? !!cu.noiBat : false,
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

  ganSuKien("spSapXep", "change", function () {
    spTrang = 1;
    renderSP();
  });

  A.veLai.push(renderSP);
  A.khoiTao.push(function () {
    // Ô tìm kiếm trên topbar gửi ?q= sang trang danh sách: áp làm từ khoá lọc ban đầu
    var qTim = new URLSearchParams(location.search).get("q") || "";
    if (qTim && $("spSearch")) { $("spSearch").value = qTim; renderSP(); }


    // Trang thêm/sửa (có ?id= là sửa, không có là thêm)
    var id = new URLSearchParams(location.search).get("id") || "";
    if ($("spForm")) {
      if (id) {
        var sp = D.timSP(id);
        if (sp) moFormSP(sp);
        else { toast("Không tìm thấy sản phẩm cần sửa."); setTimeout(function () { location.href = "/admin/product/"; }, 600); }
      } else {
        moFormSP(null);
      }
    }
  });
})();
