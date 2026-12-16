/* Tổng quan: thẻ chỉ số, biểu đồ, tìm nhanh */
(function () {
  var A = window.Admin;
  if (!A) return;
  var D = A.D;
  var esc = D.esc;
  var $ = A.$;
  var ganSuKien = A.ganSuKien;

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

  A.veLai.push(capNhatThongKe);
})();
