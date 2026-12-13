/* =========================================================
   DỮ LIỆU SITE — dùng chung cho trang công khai + trang admin
   ---------------------------------------------------------
   - Nguồn chính: MySQL qua API PHP (/api/products,
     /api/articles — xem api/db.php). Dữ liệu được nạp
     bất đồng bộ lúc mở trang và giữ trong bộ nhớ (_sp/_bv).
   - SP_MAU/BV_MAU chỉ còn là dữ liệu mẫu dự phòng khi không
     nối được MySQL (mở file trực tiếp, XAMPP chưa bật...).
   - Trang admin (page/admin.html) thêm/sửa/xoá qua API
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

  /* ---------- Dữ liệu mẫu: SẢN PHẨM ---------- */
  var SP_MAU = [
    {
      id: "cot-co-304-hoan-thien", ten: "Cột cờ inox 304 hoàn thiện",
      gia: "3.600.000đ", anh: "../assets/images/chup-hut-khoi.png",
      nhan: "Bán chạy", danhMuc: "Cột cờ inox", noiBat: true,
      moTa: "Cột cờ inox 304 hoàn thiện, bề mặt sáng bóng, gia công và lắp đặt theo công trình.",
      thongSo: [], noiDung: ""
    },
    {
      id: "cot-co-304-tru-lien", ten: "Cột cờ inox 304 trụ liền",
      gia: "5.200.000đ", anh: "../assets/images/chup-hut-khoi.png",
      nhan: "Bán chạy", danhMuc: "Cột cờ inox", noiBat: true,
      moTa: "Cột cờ inox 304 dạng trụ liền, cứng cáp, phù hợp trụ sở, trường học, khu đô thị.",
      thongSo: [], noiDung: ""
    },
    {
      id: "be-tach-mo-gia-dinh", ten: "Bể tách mỡ gia đình inox",
      gia: "1.850.000đ", anh: "../assets/images/chup-hut-khoi.png",
      nhan: "Mới", danhMuc: "Bể tách mỡ", noiBat: true,
      moTa: "Bể tách mỡ gia đình bằng inox, tách dầu mỡ trước khi nước thải ra hệ thống chung.",
      thongSo: [], noiDung: ""
    },
    {
      id: "thung-rac-dap-chan", ten: "Thùng rác inox đạp chân",
      gia: "980.000đ", anh: "../assets/images/chup-hut-khoi.png",
      nhan: "Bán chạy", danhMuc: "Thùng rác inox", noiBat: true,
      moTa: "Thùng rác inox đạp chân tiện dụng cho nhà bếp, văn phòng, nơi công cộng.",
      thongSo: [], noiDung: ""
    },
    {
      id: "bon-rua-2-hoc", ten: "Bồn rửa chén inox 2 hộc",
      gia: "2.450.000đ", anh: "../assets/images/chup-hut-khoi.png",
      nhan: "", danhMuc: "Bồn rửa inox", noiBat: true,
      moTa: "Bồn rửa chén inox 2 hộc, dễ vệ sinh, phù hợp gian bếp gia đình và nhà hàng.",
      thongSo: [], noiDung: ""
    },
    {
      id: "pheu-thu-san", ten: "Phễu thu sàn inox chống mùi",
      gia: "320.000đ", anh: "../assets/images/chup-hut-khoi.png",
      nhan: "", danhMuc: "Phễu thu sàn", noiBat: true,
      moTa: "Phễu thu sàn inox chống mùi, thoát nước nhanh, hạn chế bốc mùi từ cống.",
      thongSo: [], noiDung: ""
    },
    {
      id: "chup-hut-khoi-cong-nghiep", ten: "Chụp hút khói inox công nghiệp",
      gia: "7.800.000đ", anh: "../assets/images/chup-hut-khoi.png",
      nhan: "", danhMuc: "Chụp hút khói", noiBat: true,
      moTa: "Chụp hút khói inox cho bếp công nghiệp, nhà hàng, hạn chế khói ám vào không gian.",
      thongSo: [], noiDung: ""
    },
    {
      id: "ban-inox-2-tang", ten: "Bàn inox 2 tầng nhà bếp",
      gia: "3.100.000đ", anh: "../assets/images/chup-hut-khoi.png",
      nhan: "", danhMuc: "Bàn inox", noiBat: true,
      moTa: "Bàn inox 2 tầng nhà bếp, mặt bàn và kệ dưới tiện để đồ, dễ lau chùi.",
      thongSo: [], noiDung: ""
    },
    {
      id: "cot-co-6m-ngoai-troi", ten: "Cột cờ inox ngoài trời cao 6m Cơ Khí Việt Đức Hiện Đại",
      gia: "300.000 đ", anh: "../assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc-chitiet-06.png",
      nhan: "", danhMuc: "Cột cờ inox", noiBat: false, macDinh: true,
      anhPhu: [
        "../assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc-chitiet-02.png",
        "../assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc-chitiet-03.png",
        "../assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc-chitiet-04.png",
        "../assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc-chitiet-05.png",
        "../assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc.png"
      ],
      moTa: "Cột cờ inox ngoài trời cao 6m của Cơ Khí Việt Đức được sản xuất trên dây chuyền công nghệ hiện đại, bề mặt inox xử lý sáng bóng (Mirror) hoặc bóng mờ (Hairline) sang trọng.",
      thongSo: [
        "Chất liệu: Inox 304 cao cấp (hoặc Inox 201 theo yêu cầu).",
        "Chiều cao tiêu chuẩn: 6 mét (Đường kính ống 60mm - 69mm - 63mm).",
        "Độ dày inox: 1.5mm – 2.0mm.",
        "Phụ kiện đi kèm: Puli áp inox, dây cáp inox 304 chống đứt, quả cầu inox đỉnh cột, đế mặt bích và bulong móng.",
        "Tính năng nổi bật: Cờ bay xoay 360 độ tự do theo hướng gió.",
        "Bảo hành: 24 tháng cho thân cột, 12 tháng cho phụ kiện."
      ],
      noiDung: "Cột cờ inox ngoài trời cao 6m của Cơ Khí Việt Đức được sản xuất trên dây chuyền công nghệ hiện đại, bề mặt inox sáng bóng (Mirror) hoặc bóng mờ (Hairline) sang trọng. Sản phẩm thích hợp để lắp đặt tại các công trình, khu đô thị, sân vận động, đảm bảo độ bền cao trước các điều kiện thời tiết khắc nghiệt.\n\n## Giới thiệu chi tiết\nCột cờ inox ngoài trời cao 6m được gia công từ inox 304 cao cấp, bề mặt sáng bóng (Mirror) hoặc bóng mờ (Hairline), phù hợp lắp đặt tại trụ sở, trường học, khu đô thị và sân vận động.\n\n## Ưu điểm nổi bật\nChống gỉ tốt, bền bỉ trước nắng mưa và thời tiết khắc nghiệt. Cờ bay xoay 360 độ tự do theo hướng gió nhờ puli và dây cáp inox. Mối hàn đều, đánh bóng kỹ, ít xuống màu theo thời gian. Gia công theo chiều cao và đường kính theo yêu cầu công trình.\n\n## Lắp đặt và bảo quản\nLàm đế bê tông và hố móng đúng kỹ thuật trước khi lắp để cột đứng vững. Lau bề mặt định kỳ bằng khăn mềm, tránh dùng chất tẩy chứa clo hoặc miếng cọ thép."
    }
  ];

  /* ---------- Dữ liệu mẫu: BÀI VIẾT ---------- */
  var BV_MAU = [
    {
      id: "bi-quyet-chon-cot-co", tieuDe: "Bí quyết chọn cột cờ inox bền đẹp",
      chuyenMuc: "Kiến thức cột cờ", ngay: "2026-05-12",
      anh: "../assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc-chitiet.png",
      tomTat: "Mô tả ngắn nội dung bài viết.",
      tags: ["Cột cờ inox", "Inox 304", "Kinh nghiệm chọn mua"], macDinh: true,
      noiDung: "Cột cờ đặt trước trụ sở, trường học hay khu đô thị phải chịu nắng mưa quanh năm. Chọn đúng vật liệu và thông số ngay từ đầu giúp cột bền hơn, đẹp hơn và tiết kiệm chi phí bảo trì về sau.\n\n## 1. Chọn đúng loại inox\nVới cột cờ đặt ngoài trời, inox 304 là lựa chọn phù hợp nhất nhờ khả năng chống gỉ tốt, ít bị ố vàng khi gặp mưa và hơi ẩm. Inox 201 có giá thấp hơn, thích hợp với vị trí có mái che hoặc ngân sách hạn chế, nhưng dễ xuống màu nếu đặt lâu ngoài trời.\n\n## 2. Chiều cao và đường kính phù hợp công trình\nChiều cao cột nên tương xứng với tòa nhà và khoảng không phía trước. Cột 6m là kích thước phổ biến cho nhà văn hóa, trường học, công ty. Công trình lớn như khu đô thị, sân vận động thường dùng cột cao hơn với đường kính ống lớn hơn để đảm bảo vững chắc.\n\n## 3. Độ dày ống và chất lượng mối hàn\nĐộ dày inox quyết định độ cứng của cột khi gặp gió lớn. Ống quá mỏng dễ rung lắc, móp méo. Với cột 6m, nên chọn độ dày từ 1.5mm đến 2.0mm. Mối hàn cần đều, kín và được đánh bóng, vì đây là vị trí dễ bị ố gỉ đầu tiên nếu làm không kỹ.\n\n## 4. Chọn bề mặt hoàn thiện\nBóng gương (Mirror): sáng bóng, sang trọng, phản chiếu tốt, phù hợp công trình cần điểm nhấn. Xước mờ (Hairline): bề mặt mờ nhẹ, ít lộ vết vân tay và vết xước nhỏ, dễ vệ sinh.\n\n## 5. Phụ kiện đi kèm\nMột bộ cột cờ hoàn chỉnh cần có puli, dây cáp inox chống đứt, quả cầu đỉnh cột, đế mặt bích và bulong móng. Phụ kiện chất lượng giúp cờ kéo lên/xuống trơn tru và cờ bay xoay tự do theo hướng gió.\n\n## 6. Móng và thi công đúng kỹ thuật\nDù cột tốt đến đâu, móng không đạt chuẩn vẫn có thể nghiêng hoặc lung lay theo thời gian. Hố móng cần đúng kích thước, bê tông đủ mác và bulong móng được định vị chính xác trước khi đổ.\n\n## Kết luận\nChọn cột cờ inox bền đẹp là chọn đúng vật liệu, thông số, phụ kiện và đơn vị thi công uy tín. Nếu cần tư vấn theo từng công trình, hãy liên hệ để được khảo sát và báo giá miễn phí."
    },
    {
      id: "be-tach-mo-hoat-dong", tieuDe: "Bể tách mỡ hoạt động như thế nào?",
      chuyenMuc: "Kiến thức bể tách mỡ", ngay: "2026-05-08",
      anh: "../assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc-chitiet.png",
      tomTat: "Mô tả ngắn nội dung bài viết.",
      tags: ["Bể tách mỡ"],
      noiDung: "Bể tách mỡ giữ lại dầu mỡ từ nước thải nhà bếp trước khi nước đi vào hệ thống thoát chung, giúp hạn chế nghẹt đường ống và giảm ô nhiễm.\n\n## Nguyên lý hoạt động\nNước thải chảy vào bể, dầu mỡ nhẹ hơn nước nên nổi lên trên, cặn nặng chìm xuống đáy, nước đã tách mỡ chảy ra ngoài qua cửa thoát. Phần dầu mỡ nổi được vớt định kỳ.\n\n## Bảo dưỡng định kỳ\nVớt mỡ nổi và vệ sinh bể theo định kỳ để bể hoạt động hiệu quả, tránh mùi hôi và tắc nghẽn.\n\n## Liên hệ tư vấn\nCơ Khí Việt Đức gia công bể tách mỡ inox theo kích thước từng công trình. Liên hệ để được tư vấn và báo giá."
    },
    {
      id: "gia-cong-theo-yeu-cau", tieuDe: "Gia công inox theo yêu cầu: quy trình",
      chuyenMuc: "Gia công inox", ngay: "2026-05-01",
      anh: "../assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc-chitiet.png",
      tomTat: "Mô tả ngắn nội dung bài viết.",
      tags: ["Gia công inox"],
      noiDung: "Gia công inox theo yêu cầu bắt đầu từ việc tiếp nhận bản vẽ hoặc mẫu thực tế, thống nhất vật liệu, kích thước và bề mặt hoàn thiện cùng khách hàng.\n\n## Quy trình thực hiện\nLên bản vẽ kỹ thuật, cắt phôi, gia công hàn, đánh bóng hoàn thiện, kiểm tra kích thước và bàn giao đúng tiến độ.\n\n## Lợi ích khi gia công theo yêu cầu\nSản phẩm vừa khít không gian thực tế, đúng công năng sử dụng và tối ưu chi phí vật liệu.\n\n## Hãy liên hệ\nGửi thông tin sản phẩm cần gia công để được báo giá nhanh và tư vấn phương án phù hợp."
    }
  ];

  /* ---------- Cache trong bộ nhớ + tải từ MySQL qua API ---------- */

  var _sp = [];
  var _bv = [];

  function clone(list) { return JSON.parse(JSON.stringify(list)); }

  function datSP(list) { _sp = (list || []).map(chuanHoaSP).filter(Boolean); }
  function datBV(list) { _bv = (list || []).map(chuanHoaBV).filter(Boolean); }

  function apiJson(url, opts) {
    var headers = Object.assign({}, (opts && opts.headers) || {});
    var tok = document.querySelector('meta[name="csrf-token"]');
    if (tok && tok.content) headers["X-CSRF-TOKEN"] = tok.content;
    return fetch(url, Object.assign({}, opts || {}, { credentials: "same-origin", headers: headers }))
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
      apiJson("/api/products" + q),
      apiJson("/api/articles" + q)
    ]).then(function (res) {
      if (Array.isArray(res[0])) datSP(res[0]);
      if (Array.isArray(res[1])) datBV(res[1]);
    }).catch(function () {
      /* Không nối được MySQL: giữ nguyên dữ liệu mẫu dự phòng bên dưới */
    });
  }

  // Lấy một sản phẩm đầy đủ (kèm nội dung dài) cho trang chi tiết.
  // Đã có sẵn nội dung trong cache thì dùng luôn, lỗi mạng thì trả bản cache.
  function laySPChiTiet(id) {
    const coSan = _sp.find(function (x) { return x.id === id; }) || null;
    if (coSan && coSan.noiDung) return Promise.resolve(clone(coSan));
    return apiJson("/api/products?id=" + encodeURIComponent(id))
      .then(function (item) {
        const sp = chuanHoaSP(item);
        if (sp) upsertCache(_sp, sp);
        return sp ? clone(sp) : coSan;
      })
      .catch(function () { return coSan ? clone(coSan) : null; });
  }

  function layBVChiTiet(id) {
    const coSan = _bv.find(function (x) { return x.id === id; }) || null;
    if (coSan && coSan.noiDung) return Promise.resolve(clone(coSan));
    return apiJson("/api/articles?id=" + encodeURIComponent(id))
      .then(function (item) {
        const bv = chuanHoaBV(item);
        if (bv) upsertCache(_bv, bv);
        return bv ? clone(bv) : coSan;
      })
      .catch(function () { return coSan ? clone(coSan) : null; });
  }

  function chuanHoaSP(sp) {
    if (!sp || typeof sp !== "object") return null;
    var ts = sp.thongSo;
    if (typeof ts === "string") ts = ts.split("\n").map(function (x) { return x.trim(); }).filter(Boolean);
    if (!Array.isArray(ts)) ts = [];
    return {
      id: String(sp.id || ""),
      ten: String(sp.ten || ""),
      gia: String(sp.gia || ""),
      anh: String(sp.anh || "../assets/images/chup-hut-khoi.png"),
      anhPhu: Array.isArray(sp.anhPhu) ? sp.anhPhu.map(String) : [],
      nhan: String(sp.nhan || ""),
      danhMuc: String(sp.danhMuc || "Sản phẩm khác"),
      noiBat: !!sp.noiBat,
      macDinh: !!sp.macDinh,
      createdAt: String(sp.createdAt || ""),
      moTa: String(sp.moTa || ""),
      thongSo: ts,
      noiDung: String(sp.noiDung || "")
    };
  }

  function chuanHoaBV(bv) {
    if (!bv || typeof bv !== "object") return null;
    return {
      id: String(bv.id || ""),
      tieuDe: String(bv.tieuDe || ""),
      chuyenMuc: String(bv.chuyenMuc || "Tin tức"),
      ngay: String(bv.ngay || ""),
      anh: String(bv.anh || "../assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc-chitiet.png"),
      tomTat: String(bv.tomTat || ""),
      tags: Array.isArray(bv.tags) ? bv.tags.map(String) : [],
      macDinh: !!bv.macDinh,
      noiDung: String(bv.noiDung || "")
    };
  }

  function laySP() {
    return clone(_sp);
  }

  function layBV() {
    return clone(_bv);
  }

  // Khởi tạo cache từ dữ liệu mẫu (dự phòng), rồi tải dữ liệu thật từ MySQL
  datSP(SP_MAU);
  datBV(BV_MAU);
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
  function textSangHTML(text) {
    return String(text || "")
      .split(/\n\s*\n/)
      .map(function (khoi) { return khoi.trim(); })
      .filter(Boolean)
      .map(function (khoi) {
        if (khoi.indexOf("## ") === 0) return "<h2>" + esc(khoi.slice(3).trim()) + "</h2>";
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
    SP_MAU: SP_MAU,
    BV_MAU: BV_MAU,
    ready: window.InoxDataReady,
    laySP: laySP,
    layBV: layBV,
    datSP: datSP,
    datBV: datBV,
    taiTuServer: taiTuServer,
    laySPChiTiet: laySPChiTiet,
    layBVChiTiet: layBVChiTiet,
    timSP: function (id) {
      var list = laySP();
      for (var i = 0; i < list.length; i++) if (list[i].id === id) return list[i];
      return null;
    },
    timBV: function (id) {
      var list = layBV();
      for (var i = 0; i < list.length; i++) if (list[i].id === id) return list[i];
      return null;
    },
    /* Chỉ cập nhật cache trong bộ nhớ (giữ tương thích code cũ);
       lưu thật xuống MySQL dùng các hàm *TrenServer bên dưới. */
    luuSP: function (list) { datSP(list || []); return true; },
    luuBV: function (list) { datBV(list || []); return true; },
    khoiPhucMau: function () { datSP(SP_MAU); datBV(BV_MAU); return true; },

    /* ---- Lưu thật vào MySQL qua API (admin dùng) ---- */
    luuSPTrenServer: function (sp, laThemMoi) {
      return guiJson(laThemMoi ? "POST" : "PUT", "/api/products", sp).then(function (data) {
        if (data.item) upsertCache(_sp, chuanHoaSP(data.item));
        return data;
      });
    },
    xoaSPTrenServer: function (id) {
      return apiJson("/api/products?id=" + encodeURIComponent(id), { method: "DELETE" })
        .then(function (data) {
          _sp = _sp.filter(function (x) { return x.id !== id; });
          return data;
        });
    },
    luuBVTrenServer: function (bv, laThemMoi) {
      return guiJson(laThemMoi ? "POST" : "PUT", "/api/articles", bv).then(function (data) {
        if (data.item) upsertCache(_bv, chuanHoaBV(data.item));
        return data;
      });
    },
    xoaBVTrenServer: function (id) {
      return apiJson("/api/articles?id=" + encodeURIComponent(id), { method: "DELETE" })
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
      return guiJson("POST", "/api/import", {
        sanPham: v.sanPham.map(chuanHoaSP).filter(Boolean),
        baiViet: v.baiViet.map(chuanHoaBV).filter(Boolean)
      }).then(function (data) {
        datSP(data.sanPham || []);
        datBV(data.baiViet || []);
        return data;
      });
    },
    khoiPhucMauTrenServer: function () {
      return guiJson("POST", "/api/reset", {}).then(function (data) {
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
