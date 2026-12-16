/* =========================================================
   RENDER TRANG CÔNG KHAI TỪ DỮ LIỆU (xem site-data.js)
   ---------------------------------------------------------
   - #spBanChay (trang chủ): sản phẩm "nổi bật"
   - #spList (trang sản phẩm): tất cả, lọc theo ?cat=, nút Xem thêm
   - #tinTrangChu / #tinList: bài viết mới nhất
   - /san-pham/{slug}     : chi tiết sản phẩm theo dữ liệu
   - /tin-tuc/{slug}      : chi tiết bài viết theo dữ liệu
   Không có ?id= thì dùng sản phẩm/bài viết mặc định trong dữ liệu mẫu.
   ========================================================= */
(function () {
  if (!window.InoxData) return;

  var D = window.InoxData;
  var esc = D.esc;
  /* Mục lục tự động từ heading H2/H3 trong nội dung bài viết */
  function slugMucLuc(text) {
    return String(text || "").toLowerCase().normalize("NFD")
      .replace(/[\u0300-\u036f]/g, "").replace(/đ/g, "d")
      .replace(/[^a-z0-9]+/g, "-").replace(/^-+|-+$/g, "") || "muc";
  }

  function taoMucLuc(body) {
    if (!body || body.querySelector(".ar-toc")) return;
    var headings = body.querySelectorAll("h2, h3");
    if (headings.length < 2) return;

    var used = {};
    var soH2 = 0, soH3 = 0, items = "";
    headings.forEach(function (h) {
      // Một số bài cũ có <p> nằm trong heading: bỏ các khối con, chỉ lấy chữ tiêu đề
      var banSao = h.cloneNode(true);
      banSao.querySelectorAll("p, ul, ol, blockquote, pre, img").forEach(function (el) { el.remove(); });
      var text = (banSao.textContent || "").trim().replace(/\s+/g, " ");
      if (!text) return;
      var nhan = text.replace(/^\d+(\.\d+)*\.?\s+/, "");
      var base = slugMucLuc(text);
      var id = base, n = 2;
      while (used[id]) { id = base + "-" + n; n++; }
      used[id] = true;
      if (!h.id) h.id = id; else id = h.id;

      var cap;
      if (h.tagName === "H2") { soH2++; soH3 = 0; cap = soH2 + "."; }
      else { if (soH2 === 0) soH2 = 1; soH3++; cap = soH2 + "." + soH3 + "."; }
      items += '<li class="ar-toc-lvl' + (h.tagName === "H3" ? "3" : "2") + '">' +
        '<a href="#' + esc(id) + '"><span class="ar-toc-num">' + cap + "</span> " + esc(nhan) + "</a></li>";
    });
    if (!items) return;

    var toc = document.createElement("nav");
    toc.className = "ar-toc";
    toc.setAttribute("aria-label", "Mục lục bài viết");
    toc.innerHTML = '<button type="button" class="ar-toc-head" aria-expanded="true">' +
      "<span>Mục lục</span><span class=\"ar-toc-chevron\" aria-hidden=\"true\">" +
      '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 5.5 7 10 11.5 5.5"/></svg>' +
      "</span></button>" +
      '<ol class="ar-toc-list">' + items + "</ol>";

    var btn = toc.querySelector(".ar-toc-head");
    var list = toc.querySelector(".ar-toc-list");
    btn.addEventListener("click", function () {
      var dangMo = !list.hidden;
      list.hidden = dangMo;
      btn.setAttribute("aria-expanded", dangMo ? "false" : "true");
      toc.classList.toggle("is-collapsed", dangMo);
    });
    toc.querySelectorAll("a").forEach(function (a) {
      a.addEventListener("click", function (e) {
        var t = document.getElementById(a.getAttribute("href").slice(1));
        if (t) {
          e.preventDefault();
          t.scrollIntoView({ behavior: "smooth", block: "start" });
          history.replaceState(null, "", "#" + t.id);
        }
      });
    });

    body.insertBefore(toc, body.firstChild);
  }

  // Mỗi lần tải thêm đúng 2 hàng đầy theo số cột của màn hình hiện tại
  // (PC 5 cột -> 10, màn hình vừa 4 cột -> 8, tablet 3 cột -> 6, mobile 2 cột -> 4)
  // để hàng cuối luôn đầy, không hở khoảng trắng.
  function soMotLan() {
    var w = window.innerWidth || 1280;
    var cot = w > 1240 ? 5 : (w > 992 ? 4 : (w > 600 ? 3 : 2));
    return cot * 2;
  }

  function theSP(sp) {
    // Admin lưu nhiều nhãn chung một chuỗi ("Bán chạy, Mới"): tách ra mỗi nhãn một khung
    var dsNhan = String(sp.nhan || "").split(",").map(function (x) { return x.trim(); }).filter(Boolean);
    var nhan = dsNhan.length > 1
      ? '<span class="nhan-ds">' + dsNhan.map(function (x) { return '<span class="nhan">' + esc(x) + "</span>"; }).join("") + "</span>"
      : (dsNhan.length ? '<span class="nhan">' + esc(dsNhan[0]) + "</span>" : "");
    return '<a href="' + InoxUrl.sanPham(sp) + '" class="the">' +
      '<div class="anh">' + nhan +
      '<img loading="lazy" decoding="async" src="' + esc(sp.anh) + '" alt="' + esc(sp.ten) + '">' +
      '<span class="the-cta">Xem &amp; chọn mua</span>' +
      "</div>" +
      '<div class="nd"><h3>' + esc(sp.ten) + '</h3><div class="gia">' + esc(sp.gia || "Liên hệ") + (sp.giaCu ? ' <span class="gia-cu">' + esc(sp.giaCu) + "</span>" : "") + "</div></div>" +
      "</a>";
  }

  function theBV(bv) {
    var nhan = bv.noiBat ? '<span class="nhan">Nổi bật</span>' : "";
    return '<article><a href="' + InoxUrl.baiViet(bv) + '">' +
      '<div class="anh">' + nhan + '<img loading="lazy" decoding="async" src="' + esc(bv.anh) + '" alt="' + esc(bv.tieuDe) + '"></div>' +
      '<div class="nd"><time>' + esc(D.dinhDangNgay(bv.ngay)) + "</time>" +
      "<h3>" + esc(bv.tieuDe) + "</h3><p>" + esc(bv.tomTat) + "</p></div>" +
      "</a></article>";
  }

  function param(name) {
    try { return InoxUrl.tham(name); }
    catch (e) { return null; }
  }

  /* ---------- Trang chủ: sản phẩm có nhãn "Bán chạy" ---------- */
  function renderBanChay() {
    var box = document.getElementById("spBanChay");
    if (!box) return;
    var list = D.laySP();
    var nb = list.filter(function (sp) { return (sp.nhan || "").indexOf("Bán chạy") !== -1; });
    if (!nb.length) nb = list;
    box.innerHTML = nb.length
      ? nb.slice(0, 10).map(theSP).join("")
      : "<p>" + (window.__inoxDataLoiKetNoi
          ? "Không kết nối được dữ liệu. Hãy bật MySQL (XAMPP) rồi tải lại trang."
          : "Chưa có sản phẩm nào.") + "</p>";
  }

  /* ---------- Trang chủ + trang tin tức ---------- */
  function renderTin(boxId, soLuong) {
    var box = document.getElementById(boxId);
    if (!box) return;
    var list = D.layBV();
    if (soLuong) {
      // Trang chủ: tin nổi bật lên đầu, các tin còn lại theo thứ tự hiện tại
      list = list.slice().sort(function (a, b) {
        return (b.noiBat ? 1 : 0) - (a.noiBat ? 1 : 0);
      }).slice(0, soLuong);
    }
    box.innerHTML = list.length
      ? list.map(theBV).join("")
      : "<p>" + (window.__inoxDataLoiKetNoi
          ? "Không kết nối được dữ liệu. Hãy bật MySQL (XAMPP) rồi tải lại trang."
          : "Chưa có bài viết nào.") + "</p>";
  }

  /* ---------- Trang sản phẩm: danh sách + lọc + xem thêm ---------- */
  function renderSanPham() {
    var listEl = document.getElementById("spList");
    if (!listEl) return;

    var cat = listEl.getAttribute("data-cat") || param("cat") || param("danhMuc") || "";
    var tenHienThi = param("ten") || cat;
    var q = (param("q") || param("tim") || "").trim();
    var list = D.laySP();
    if (cat) {
      // Hỗ trợ lọc nhiều danh mục cùng lúc: ?cat=Danh mục A,Danh mục B
      var cacCat = cat.split(",").map(function (c) { return c.trim(); }).filter(Boolean);
      list = list.filter(function (sp) { return cacCat.indexOf(sp.danhMuc) !== -1; });
    }
    if (q) {
      // Tìm theo từng từ khóa (mọi từ phải có mặt trong tên sản phẩm)
      // để cụm như "Bể tách mỡ nhà hàng" khớp cả "Bể tách mỡ inox nhà hàng 80L"
      var cacTu = q.toLowerCase().split(/\s+/).filter(Boolean);
      list = list.filter(function (sp) {
        var tenThuong = sp.ten.toLowerCase();
        return cacTu.every(function (tu) { return tenThuong.indexOf(tu) !== -1; });
      });
    }

    // Sản phẩm bán chạy (đang sáng sao) lên đầu, còn lại giữ thứ tự cũ
    list = list.slice().sort(function (a, b) {
      var sa = (a.nhan || "").indexOf("Bán chạy") !== -1 ? 1 : 0;
      var sb = (b.nhan || "").indexOf("Bán chạy") !== -1 ? 1 : 0;
      return sb - sa;
    });
    
    // ?moi=1 (mục "Sản phẩm mới" trên thanh menu): sản phẩm có nhãn "Mới",
    // thêm sau đứng trước; chưa có nhãn nào thì lấy 12 sản phẩm thêm gần nhất
    var moi = param("moi");
    if (moi) {
      list = list.slice().sort(function (a, b) {
        return String(b.createdAt || "").localeCompare(String(a.createdAt || "")) || Number(b.id) - Number(a.id);
      });
      var coNhanMoi = list.filter(function (sp) { return (sp.nhan || "").indexOf("Mới") !== -1; });
      list = coNhanMoi.length ? coNhanMoi : list.slice(0, 12);
    }
    if (cat || q || moi) {
      var title = document.querySelector(".page-title");
      if (title) title.textContent = q ? ('Kết quả: “' + q + '”') : (moi ? "Sản phẩm mới" : tenHienThi);
    }

    var nut = document.getElementById("btnXemThem");
    var daHien = 0;

    function ve() {
      var them = list.slice(daHien, daHien + soMotLan());
      listEl.insertAdjacentHTML("beforeend", them.map(theSP).join(""));
      daHien += them.length;
      if (nut) {
        var con = list.length - daHien;
        if (con <= 0) {
          nut.style.display = "none";
        } else {
          nut.style.display = "";
          nut.firstChild.textContent = "Xem thêm " + con + " sản phẩm ";
        }
      }
    }

    listEl.innerHTML = list.length ? "" :
      "<p>" + (window.__inoxDataLoiKetNoi
        ? "Không kết nối được dữ liệu. Hãy bật MySQL (XAMPP) rồi tải lại trang."
        : (q
          ? "Không có sản phẩm nào khớp với từ khóa “" + esc(q) + "”."
          : "Chưa có sản phẩm nào trong danh mục này.")) + "</p>";
    ve();

    if (nut) {
      nut.addEventListener("click", function (e) {
        e.preventDefault();
        ve();
      });
    }
  }

  /* ---------- Chi tiết sản phẩm ---------- */
  function renderChiTietSP() {
    var info = document.querySelector(".product-info");
    if (!info || !info.querySelector("h1")) return;

    var id = param("id") || param("sp") || "";
    var list = D.laySP();
    var coSan = (id && D.timSP(id)) ||
      list[0];
    if (!coSan) {
      if (window.__inoxDataLoiKetNoi) {
        info.querySelector("h1").textContent = "Không kết nối được dữ liệu";
        var giaLoi = info.querySelector(".product-price");
        if (giaLoi) giaLoi.textContent = "Hãy bật MySQL (XAMPP) rồi tải lại trang";
      }
      return;
    }

    // Nội dung dài chỉ nằm ở bản đầy đủ: tải theo id khi mở trang chi tiết
    var dienTrang = function (sp) {
    document.title = sp.ten + " - Inox Việt Đức";
    info.querySelector("h1").textContent = sp.ten;

    var moTa = info.querySelector(".product-description");
    if (moTa) moTa.textContent = sp.moTa || sp.ten;

    var gia = info.querySelector(".product-price");
    if (gia) gia.innerHTML = esc(sp.gia || "Liên hệ đặt hàng") + (sp.giaCu ? ' <span class="gia-cu">' + esc(sp.giaCu) + "</span>" : "");

    var mainImg = document.querySelector(".main-image img");
    if (mainImg) { mainImg.src = sp.anh; mainImg.alt = sp.ten; }

    var thumbs = document.querySelector(".thumbnail-list");
    if (thumbs) {
      var dsAnh = [sp.anh].concat(sp.anhPhu || []).filter(function (src, i, a) { return a.indexOf(src) === i; });
      thumbs.innerHTML = dsAnh.map(function (src, i) {
        return '<img' + (i ? "" : ' class="active"') + ' loading="lazy" decoding="async" src="' + esc(src) + '" alt="' + esc(sp.ten) + '">';
      }).join("");
    }

    var intro = document.querySelector(".intro-text");
    if (intro) intro.textContent = sp.moTa || sp.ten;

    var ul = document.querySelector(".detail-content ul");
    if (ul) {
      var ts = (sp.thongSo && sp.thongSo.length)
        ? sp.thongSo
        : ["Liên hệ để biết thông số chi tiết của sản phẩm này."];
      ul.innerHTML = ts.map(function (dong) { return "<li>" + esc(dong) + "</li>"; }).join("");
    }

    var more = document.querySelector(".product-more");
    if (more) more.innerHTML = D.textSangHTML(sp.noiDung || sp.moTa || "");

    // Sidebar: tin tức mới nhất
    var side = document.querySelector(".related-news");
    if (side) {
      var bv = D.layBV().slice(0, 2);
      side.innerHTML = "<h2>Tin tức nổi bật</h2>" + bv.map(function (b) {
        return '<article class="news-card"><a href="' + InoxUrl.baiViet(b) + '">' +
          '<img loading="lazy" decoding="async" src="' + esc(b.anh) + '" alt="' + esc(b.tieuDe) + '">' +
          '<span class="news-date">' + esc(D.dinhDangNgay(b.ngay)) + "</span>" +
          "<h3>" + esc(b.tieuDe) + "</h3></a></article>";
      }).join("");
    }
    };

    if (D.laySPChiTiet) {
      D.laySPChiTiet(coSan.id).then(function (spDayDu) {
        dienTrang(spDayDu || coSan);
      }, function () { dienTrang(coSan); });
    } else {
      dienTrang(coSan);
    }
  }

  /* ---------- Chi tiết bài viết ---------- */
  function renderChiTietBV() {
    var main = document.querySelector(".ar-main");
    if (!main) return;

    var id = param("id") || param("bai") || "";
    var list = D.layBV();
    var coSan = (id && D.timBV(id)) ||
      list[0];
    if (!coSan) {
      if (window.__inoxDataLoiKetNoi) {
        var h1Loi = main.querySelector("h1");
        if (h1Loi) h1Loi.textContent = "Không kết nối được dữ liệu";
        var bodyLoi = main.querySelector(".ar-body");
        if (bodyLoi) bodyLoi.innerHTML = "<p>Hãy bật MySQL (XAMPP) rồi tải lại trang.</p>";
      }
      return;
    }

    // Nội dung dài chỉ nằm ở bản đầy đủ: tải theo id khi mở trang chi tiết
    var dienTrang = function (bv) {
    var idx = list.findIndex(function (x) { return x.id === bv.id; });

    document.title = bv.tieuDe + " - Inox Việt Đức";

    var crumb = document.querySelector(".ar-breadcrumb span:last-child");
    if (crumb) crumb.textContent = bv.tieuDe;

    var h1 = main.querySelector("h1");
    if (h1) h1.textContent = bv.tieuDe;

    var time = main.querySelector(".ar-meta time");
    if (time) {
      time.textContent = D.dinhDangNgay(bv.ngay);
      if (bv.ngay) time.setAttribute("datetime", bv.ngay);
    }
    var metaSpans = main.querySelectorAll(".ar-meta span");
    if (metaSpans.length >= 2 && bv.noiDung) {
      var soTu = bv.noiDung.trim().split(/\s+/).length;
      metaSpans[metaSpans.length - 1].textContent =
        Math.max(1, Math.round(soTu / 200)) + " phút đọc";
    }

    var hero = main.querySelector(".ar-hero img");
    if (hero) { hero.src = bv.anh; hero.alt = bv.tieuDe; }

    var body = main.querySelector(".ar-body");
    if (body) {
      body.innerHTML = D.textSangHTML(bv.noiDung) ||
        ("<p>" + esc(bv.tomTat) + "</p>");
      taoMucLuc(body);
    }

    // Bài trước (cũ hơn) / bài sau (mới hơn) theo thứ tự danh sách
    var cuHon = list[idx + 1], moiHon = list[idx - 1];
    var prev = main.querySelector(".ar-prev");
    var next = main.querySelector(".ar-next");
    function ganThe(el, bai, nhan) {
      if (!el) return;
      if (!bai) { el.style.display = "none"; return; }
      el.style.display = "";
      el.href = InoxUrl.baiViet(bai);
      var nhanEl = el.querySelector("strong");
      if (nhanEl) nhanEl.textContent = bai.tieuDe;
      el.setAttribute("aria-label", nhan + ": " + bai.tieuDe);
    }
    ganThe(prev, cuHon, "Bài trước");
    ganThe(next, moiHon, "Bài sau");

    // Sidebar: bài khác nổi bật
    var box = document.querySelector(".ar-box");
    if (box) {
      var khac = list.filter(function (x) { return x.id !== bv.id; })
        .sort(function (a, b) { return (b.noiBat ? 1 : 0) - (a.noiBat ? 1 : 0); })
        .slice(0, 2);
      box.innerHTML = "<h2>Tin tức nổi bật</h2>" + khac.map(function (b) {
        return '<a href="' + InoxUrl.baiViet(b) + '" class="ar-related">' +
          '<img loading="lazy" decoding="async" src="' + esc(b.anh) + '" alt="">' +
          "<div><time" + (b.ngay ? ' datetime="' + esc(b.ngay) + '"' : "") + ">" +
          esc(D.dinhDangNgay(b.ngay)) + "</time><h3>" + esc(b.tieuDe) + "</h3></div></a>";
      }).join("");
    }
    };

    if (D.layBVChiTiet) {
      D.layBVChiTiet(coSan.id).then(function (bvDayDu) {
        dienTrang(bvDayDu || coSan);
      }, function () { dienTrang(coSan); });
    } else {
      dienTrang(coSan);
    }
  }

  // Danh mục sản phẩm từ DB (site-data): dải icon .dm + cột Sản phẩm ở footer
  function veDanhMucSite() {
    var cats = (D.layDanhMucChiTiet && D.layDanhMucChiTiet()) || [];
    if (!cats.length && D.DANH_MUC && D.DANH_MUC.length) {
      cats = D.DANH_MUC.map(function (ten) { return { ten: ten, anh: "" }; });
    }
    if (!cats.length) return;

    // Danh mục chưa có ảnh đại diện: lấy ảnh sản phẩm đầu tiên của danh mục đó làm ảnh hiển thị
    var anhTheoMuc = {};
    (D.laySP ? D.laySP() : []).forEach(function (sp) {
      if (sp.danhMuc && sp.anh && !anhTheoMuc[sp.danhMuc]) anhTheoMuc[sp.danhMuc] = sp.anh;
    });

    document.querySelectorAll(".dm").forEach(function (el) {
      el.innerHTML = cats.map(function (c) {
        var anh = InoxUrl.anh(c.anh || anhTheoMuc[c.ten] || "/assets/images/chup-hut-khoi.png");
        return '<a href="' + InoxUrl.danhMuc(c.ten) + '">' +
          '<div class="anh icon"><img loading="lazy" decoding="async" src="' + esc(anh) + '" alt=""></div>' +
          esc(c.ten) + "</a>";
      }).join("");
    });

    var foot = document.getElementById("footerDanhMuc");
    if (foot) {
      foot.innerHTML = cats.map(function (c) {
        return '<li><a href="' + InoxUrl.danhMuc(c.ten) + '">' + esc(c.ten) + "</a></li>";
      }).join("");
    }

    // Render lại một lần khi dữ liệu đã sẵn sàng (tránh lúc sản phẩm chưa kịp tải)
    if (!window.__dmDaChoDuLieu) {
      window.__dmDaChoDuLieu = true;
      if (window.InoxDataReady && typeof window.InoxDataReady.then === "function") {
        window.InoxDataReady.then(function () { veDanhMucSite(); });
      }
    }
  }

  function chay() {
    veDanhMucSite();
    renderBanChay();
    renderSanPham();
    renderTin("tinTrangChu", 3);
    renderTin("tinList", 0);
    renderChiTietSP();
    renderChiTietBV();
  }

  function chayKhiDuLieuXong() {
    // Lần tải đầu: chờ InoxDataReady. Các lần chuyển trang bằng router
    // sau đó: tải lại từ MySQL để thấy dữ liệu mới nhất (kể cả sản phẩm
    // vừa thêm ở tab/trình duyệt khác), thay vì dùng cache cũ trong bộ nhớ.
    var doi;
    if (window.__inoxDataLoaded && window.InoxData && window.InoxData.taiTuServer) {
      doi = window.InoxData.taiTuServer();
    } else {
      doi = window.InoxDataReady;
    }
    if (doi) {
      doi.then(function () { chay(); }, function () { chay(); });
    } else {
      chay();
    }
  }

  /* Vệt sáng thẻ sản phẩm: rê vào chạy 0,3s sang phải;
     rời chuột không tắt vụt — chờ vệt chạy hết rồi mới mờ dần. */
  function onMouseOverShine(e) {
    var card = e.target.closest ? e.target.closest(".the") : null;
    if (!card) return;
    clearTimeout(card._shineTimer);
    card.classList.remove("is-shine-out");
    card.classList.add("is-shining");
  }
  function onMouseOutShine(e) {
    var card = e.target.closest ? e.target.closest(".the") : null;
    if (!card || card.contains(e.relatedTarget)) return;
    clearTimeout(card._shineTimer);
    card._shineTimer = setTimeout(function () {
      card.classList.add("is-shine-out");
      card._shineTimer = setTimeout(function () {
        card.classList.remove("is-shining", "is-shine-out");
      }, 320);
    }, 300);
  }
  document.addEventListener("mouseover", onMouseOverShine);
  document.addEventListener("mouseout", onMouseOutShine);
  (window.__routerCleanups = window.__routerCleanups || []).push(function () {
    document.removeEventListener("mouseover", onMouseOverShine);
    document.removeEventListener("mouseout", onMouseOutShine);
  });

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", chayKhiDuLieuXong);
    (window.__routerCleanups = window.__routerCleanups || []).push(function () {
      document.removeEventListener("DOMContentLoaded", chayKhiDuLieuXong);
    });
  } else {
    chayKhiDuLieuXong();
  }

  /* Bấm ảnh nhỏ -> đổi ảnh lớn */
  document.addEventListener("click", function (e) {
    var nho = e.target.closest(".thumbnail-list img");
    var lon = document.querySelector(".main-image img");
    if (!nho || !lon) return;
    lon.src = nho.getAttribute("src");
    nho.parentNode.querySelectorAll("img").forEach(function (x) { x.classList.toggle("active", x === nho); });
  });
})();
