/* =========================================================
   DỮ LIỆU SITE — dùng chung cho trang công khai + trang admin
   ---------------------------------------------------------
   - Nguồn duy nhất: MySQL qua API PHP (/api/products.php,
     /api/articles.php, /api/categories.php — xem api/db.php).
     Danh mục sản phẩm lưu ở DB (bảng product_categories),
     chỉnh sửa ở trang quản trị /admin/categories/. Dữ liệu được nạp
     bất đồng bộ lúc mở trang và giữ trong bộ nhớ (_sp/_bv).
   - Không còn dữ liệu mẫu dự phòng trong code: khi MySQL tắt,
     danh sách trống và hiện thông báo mất kết nối.
   - Trang admin (/admin/) thêm/sửa/xoá qua API
     (luuSPTrenServer...); các biến luuSP/nhapJSON cũ chỉ
     cập nhật cache trong bộ nhớ, không còn lưu LocalStorage.
   ========================================================= */
(function () {
  if (window.InoxData) return;

  var DANH_MUC = [
    "Cột cờ inox", "Bể tách mỡ", "Thùng rác inox", "Bàn inox", "Bồn rửa inox",
    "Kệ inox", "Tủ inox", "Xe đẩy inox", "Hố ga inox", "Nắp hố ga",
    "Phễu thu sàn", "Chụp hút khói", "Bếp công nghiệp",
    "Gia công theo yêu cầu", "Phụ kiện inox", "Sản phẩm khác"
  ];

  /* ---------- Cache trong bộ nhớ + tải từ MySQL qua API ---------- */

  var _sp = [];
  var _bv = [];
  var _danhMucChiTiet = [];

  function clone(list) { return JSON.parse(JSON.stringify(list)); }

  function datSP(list) { _sp = (list || []).map(chuanHoaSP).filter(Boolean); }
  function datBV(list) { _bv = (list || []).map(chuanHoaBV).filter(Boolean); }
  // DANH_MUC (mảng tên) được cập nhật tại chỗ từ DB; lỗi tải thì giữ danh sách mặc định phía trên
  function datDanhMuc(items) {
    if (!Array.isArray(items) || !items.length) return;
    _danhMucChiTiet = items.map(function (x) {
      return { id: x.id, ten: String(x.ten || ""), anh: String(x.anh || ""), noiBat: !!x.noiBat, sort_order: x.sort_order };
    }).filter(function (x) { return x.ten; });
    DANH_MUC.length = 0;
    _danhMucChiTiet.forEach(function (x) { DANH_MUC.push(x.ten); });
  }

  function apiJson(url, opts) {
    return fetch(url, Object.assign({ credentials: "same-origin" }, opts || {}))
      .then(function (res) {
        return res.json().then(function (data) {
          if (!res.ok) throw new Error((data && data.error) || ("Lỗi máy chủ (HTTP " + res.status + ")"));
          return data;
        }, function () {
          throw new Error("Máy chủ trả dữ liệu không hợp lệ (HTTP " + res.status + ").");
        });
      })
      .catch(function (err) {
        if (err instanceof TypeError) {
          throw new Error("Không kết nối được máy chủ. Hãy kiểm tra MySQL XAMPP đã bật chưa (127.0.0.1:3306).");
        }
        throw err;
      });
  }

  function guiJson(method, url, data) {
    return apiJson(url, {
      method: method,
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(data || {})
    });
  }

  // Tải danh sách từ MySQL. Mặc định bản rút gọn (?lite=1, bỏ nội dung dài)
  // cho nhẹ trang tổng hợp; full=true tải đầy đủ (admin cần để sửa nội dung).
  function taiTuServer(full) {
    const q = full ? "" : "?lite=1";
    return Promise.all([
      apiJson("/api/products.php" + q),
      apiJson("/api/articles.php" + q),
      apiJson("/api/categories.php").catch(function () { return null; })
    ]).then(function (res) {
      if (Array.isArray(res[0])) datSP(res[0]);
      if (Array.isArray(res[1])) datBV(res[1]);
      if (res[2] && Array.isArray(res[2].items)) datDanhMuc(res[2].items);
      window.__inoxDataLoiKetNoi = false;
    }).catch(function () {
      // Không nối được MySQL: đánh dấu để giao diện hiện thông báo mất kết nối
      // (giữ nguyên dữ liệu đã tải trước đó trong bộ nhớ, nếu có)
      window.__inoxDataLoiKetNoi = true;
    });
  }

  // Lấy một sản phẩm đầy đủ (kèm nội dung dài) cho trang chi tiết.
  // Đã có sẵn nội dung trong cache thì dùng luôn, lỗi mạng thì trả bản cache.
  function laySPChiTiet(id) {
    const coSan = timTheoKhoa(_sp, id);
    if (coSan && coSan.noiDung) return Promise.resolve(clone(coSan));
    return apiJson("/api/products.php?id=" + encodeURIComponent(id))
      .then(function (item) {
        const sp = chuanHoaSP(item);
        if (sp) upsertCache(_sp, sp);
        return sp ? clone(sp) : coSan;
      })
      .catch(function () { return coSan ? clone(coSan) : null; });
  }

  function layBVChiTiet(id) {
    const coSan = timTheoKhoa(_bv, id);
    if (coSan && coSan.noiDung) return Promise.resolve(clone(coSan));
    return apiJson("/api/articles.php?id=" + encodeURIComponent(id))
      .then(function (item) {
        const bv = chuanHoaBV(item);
        if (bv) upsertCache(_bv, bv);
        return bv ? clone(bv) : coSan;
      })
      .catch(function () { return coSan ? clone(coSan) : null; });
  }

  // Chuẩn hoá đường dẫn ảnh về tuyệt đối /assets/... để dùng được
  // ở cả trang công khai (/page/) lẫn admin (/admin/...); dữ liệu
  // cũ trong MySQL lưu dạng tương đối ../assets/... sẽ tự sửa hiển thị.
  // Ảnh dataURL hoặc URL ngoài (http...) giữ nguyên.
  function chuanHoaAnh(v) {
    var s = String(v || "").trim();
    if (s.indexOf("../assets/") === 0) return "/" + s.slice(3);
    if (s.indexOf("./assets/") === 0) return "/" + s.slice(2);
    if (s.indexOf("assets/") === 0) return "/" + s;
    return s;
  }

  // Khoá chính là id số tự tăng của DB; slug là mã đọc được dùng
  // trong URL chi tiết. Dữ liệu cũ (id là slug chữ) tự suy slug từ id.
  function chuanHoaSlug(item) {
    var id = String(item.id || "");
    return String(item.slug || "") || (/^\d+$/.test(id) ? "" : id);
  }

  // Tìm theo id số trước, không thấy mới tìm theo slug
  function timTheoKhoa(list, key) {
    var k = String(key || "");
    if (!k) return null;
    var i, x;
    for (i = 0; i < list.length; i++) { x = list[i]; if (String(x.id) === k) return x; }
    for (i = 0; i < list.length; i++) { x = list[i]; if (x.slug === k) return x; }
    return null;
  }

  function chuanHoaSP(sp) {
    if (!sp || typeof sp !== "object") return null;
    var ts = sp.thongSo;
    if (typeof ts === "string") ts = ts.split("\n").map(function (x) { return x.trim(); }).filter(Boolean);
    if (!Array.isArray(ts)) ts = [];
    return {
      id: String(sp.id || ""),
      slug: chuanHoaSlug(sp),
      ten: String(sp.ten || ""),
      gia: String(sp.gia || ""),
      giaCu: String(sp.giaCu || ""),
      anh: chuanHoaAnh(sp.anh) || "/assets/images/chup-hut-khoi.png",
      anhPhu: Array.isArray(sp.anhPhu) ? sp.anhPhu.map(chuanHoaAnh) : [],
      nhan: String(sp.nhan || ""),
      danhMuc: String(sp.danhMuc || "Sản phẩm khác"),
      noiBat: !!sp.noiBat,
      macDinh: !!sp.macDinh,
      createdAt: String(sp.createdAt || ""),
      updatedAt: String(sp.updatedAt || sp.createdAt || ""),
      moTa: String(sp.moTa || ""),
      thongSo: ts,
      noiDung: String(sp.noiDung || "")
    };
  }

  function chuanHoaBV(bv) {
    if (!bv || typeof bv !== "object") return null;
    return {
      id: String(bv.id || ""),
      slug: chuanHoaSlug(bv),
      tieuDe: String(bv.tieuDe || ""),
      chuyenMuc: String(bv.chuyenMuc || "Tin tức"),
      ngay: String(bv.ngay || ""),
      anh: chuanHoaAnh(bv.anh) || "/assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc-chitiet.png",
      tomTat: String(bv.tomTat || ""),
      tags: Array.isArray(bv.tags) ? bv.tags.map(String) : [],
      macDinh: !!bv.macDinh,
      noiBat: !!bv.noiBat,
      createdAt: String(bv.createdAt || ""),
      updatedAt: String(bv.updatedAt || bv.createdAt || ""),
      noiDung: String(bv.noiDung || "")
    };
  }

  function laySP() {
    return clone(_sp);
  }

  function layBV() {
    return clone(_bv);
  }

  // Cache khởi tạo rỗng: dữ liệu thật luôn tải từ MySQL qua API
  window.InoxDataReady = taiTuServer().then(function () {
    window.__inoxDataLoaded = true;
  });

  /* ---------- Tiện ích dùng trong render/admin ---------- */

  function esc(s) {
    return String(s == null ? "" : s)
      .replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;").replace(/'/g, "&#39;");
  }

  function slugify(text) {
    var s = String(text || "")
      .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
      .replace(/đ/gi, "d").toLowerCase()
      .replace(/[^a-z0-9]+/g, "-").replace(/^-+|-+$/g, "");
    return s || "muc";
  }

  // "2026-05-12" -> "12/05/2026"; giữ nguyên nếu không đúng định dạng
  function dinhDangNgay(iso) {
    var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(iso || ""));
    return m ? m[3] + "/" + m[2] + "/" + m[1] : String(iso || "");
  }

  // Nội dung plain-text -> HTML: khối trống tách đoạn, "## " -> <h2>
  // Nếu nội dung đã là HTML (từ trình soạn thảo) thì giữ nguyên.
  function textSangHTML(text) {
    var raw = String(text || "").trim();
    if (!raw) return "";
    if (/<\/?[a-z][\s\S]*>/i.test(raw)) {
      return raw.replace(/\b(href|src)="(?:\.\.\/|\.\/)?assets\//g, '$1="/assets/')
        .replace(/\bhref="(?:\.\.\/page\/|page\/)?((?:trangchu|sanpham|tintuc|gioithieu|dichvu|lienhe|huongdan|chinhsach|chitietsp|chitietbaiviet)\.php)/g, 'href="/page/$1');
    }
    return raw
      .split(/\n\s*\n/)
      .map(function (khoi) { return khoi.trim(); })
      .filter(Boolean)
      .map(function (khoi) {
        if (khoi.indexOf("## ") === 0) {
          // Dòng đầu là tiêu đề, phần còn lại trong khối (nếu dính đoạn văn) tách thành <p> riêng
          var cacDong = khoi.slice(3).split("\n");
          var tieuDe = cacDong[0].trim();
          var conLai = cacDong.slice(1).join("\n").trim();
          return "<h2>" + esc(tieuDe) + "</h2>" +
            (conLai ? "<p>" + esc(conLai).replace(/\n/g, "<br>") + "</p>" : "");
        }
        return "<p>" + esc(khoi).replace(/\n/g, "<br>") + "</p>";
      })
      .join("\n");
  }

  // Dung lượng ước tính của dữ liệu đang giữ trong bộ nhớ (JSON)
  function dungLuong() {
    return JSON.stringify(_sp).length + JSON.stringify(_bv).length;
  }

  function upsertCache(list, item) {
    const i = list.findIndex(function (x) { return x.id === item.id; });
    if (i >= 0) list[i] = item;
    else list.unshift(item);
    return list;
  }

  window.InoxData = {
    DANH_MUC: DANH_MUC,
    ready: window.InoxDataReady,
    laySP: laySP,
    layBV: layBV,
    layDanhMucChiTiet: function () { return clone(_danhMucChiTiet); },
    datSP: datSP,
    datBV: datBV,
    datDanhMuc: datDanhMuc,
    taiTuServer: taiTuServer,
    laySPChiTiet: laySPChiTiet,
    layBVChiTiet: layBVChiTiet,
    timSP: function (id) { return timTheoKhoa(laySP(), id); },
    timBV: function (id) { return timTheoKhoa(layBV(), id); },
    /* Chỉ cập nhật cache trong bộ nhớ (giữ tương thích code cũ);
       lưu thật xuống MySQL dùng các hàm *TrenServer bên dưới. */
    luuSP: function (list) { datSP(list || []); return true; },
    luuBV: function (list) { datBV(list || []); return true; },
    khoiPhucMau: function () { datSP([]); datBV([]); return true; },

    /* ---- Lưu thật vào MySQL qua API (admin dùng) ---- */
    luuSPTrenServer: function (sp, laThemMoi) {
      return guiJson(laThemMoi ? "POST" : "PUT", "/api/products.php", sp).then(function (data) {
        if (data.item) upsertCache(_sp, chuanHoaSP(data.item));
        return data;
      });
    },
    xoaSPTrenServer: function (id) {
      return apiJson("/api/products.php?id=" + encodeURIComponent(id), { method: "DELETE" })
        .then(function (data) {
          _sp = _sp.filter(function (x) { return x.id !== id; });
          return data;
        });
    },
    luuBVTrenServer: function (bv, laThemMoi) {
      return guiJson(laThemMoi ? "POST" : "PUT", "/api/articles.php", bv).then(function (data) {
        if (data.item) upsertCache(_bv, chuanHoaBV(data.item));
        return data;
      });
    },
    xoaBVTrenServer: function (id) {
      return apiJson("/api/articles.php?id=" + encodeURIComponent(id), { method: "DELETE" })
        .then(function (data) {
          _bv = _bv.filter(function (x) { return x.id !== id; });
          return data;
        });
    },
    nhapJSONLenServer: function (text) {
      var v;
      try {
        v = JSON.parse(text);
      } catch (e) {
        return Promise.reject(new Error("File JSON không hợp lệ."));
      }
      if (!v || !Array.isArray(v.sanPham) || !Array.isArray(v.baiViet)) {
        return Promise.reject(new Error("File không đúng định dạng (cần sanPham + baiViet)"));
      }
      return guiJson("POST", "/api/import.php", {
        sanPham: v.sanPham.map(chuanHoaSP).filter(Boolean),
        baiViet: v.baiViet.map(chuanHoaBV).filter(Boolean)
      }).then(function (data) {
        datSP(data.sanPham || []);
        datBV(data.baiViet || []);
        return data;
      });
    },
    khoiPhucMauTrenServer: function () {
      return guiJson("POST", "/api/reset.php", {}).then(function (data) {
        datSP(data.sanPham || []);
        datBV(data.baiViet || []);
        return data;
      });
    },

    xuatJSON: function () {
      return JSON.stringify({ sanPham: laySP(), baiViet: layBV() }, null, 2);
    },
    nhapJSON: function (text) {
      var v = JSON.parse(text);
      if (!v || !Array.isArray(v.sanPham) || !Array.isArray(v.baiViet)) {
        throw new Error("File không đúng định dạng (cần sanPham + baiViet)");
      }
      datSP(v.sanPham);
      datBV(v.baiViet);
      return true;
    },
    dungLuong: dungLuong,
    esc: esc,
    slugify: slugify,
    dinhDangNgay: dinhDangNgay,
    textSangHTML: textSangHTML
  };
})();
