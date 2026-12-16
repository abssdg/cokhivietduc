/* Tin tức: danh sách, chọn/xoá, form thêm/sửa */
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
  var timTheoKhoaLocal = A.timTheoKhoaLocal;
  var chiaTrang = A.chiaTrang;
  var vePhanTrang = A.vePhanTrang;
  var ganPhanTrang = A.ganPhanTrang;

  var bvTrang = 1;

  var quillBV = khoiTaoEditor("bvNoiDung", "Nhập nội dung bài viết...", "bvTieuDe");
  var capNhatPrevBV = ganAnh("bvAnhFile", "bvAnhUrl", "bvAnhPreview", "bvTieuDe");

  ganPhanTrang("bvPagination", function (p) {
    bvTrang = p;
    renderBV();
    window.scrollTo({ top: 0, behavior: "smooth" });
  });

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

  A.veLai.push(renderBV);
  A.khoiTao.push(function () {
    // Ô tìm kiếm trên topbar gửi ?q= sang trang danh sách: áp làm từ khoá lọc ban đầu
    var qTim = new URLSearchParams(location.search).get("q") || "";
    if (qTim && $("bvSearch")) { $("bvSearch").value = qTim; renderBV(); }


    // Trang thêm/sửa (có ?id= là sửa, không có là thêm)
    var id = new URLSearchParams(location.search).get("id") || "";
    if ($("bvForm")) {
      if (id) {
        var bv = D.timBV(id);
        if (bv) moFormBV(bv);
        else { toast("Không tìm thấy bài viết cần sửa."); setTimeout(function () { location.href = "/admin/news/"; }, 600); }
      } else {
        moFormBV(null);
      }
    }
  });
})();
