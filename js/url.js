/* Địa chỉ chuẩn SEO phía trình duyệt — phải khớp includes/url.php */
(function () {
  function slug(text) {
    return String(text || "").normalize("NFD").replace(/[̀-ͯ]/g, "")
      .replace(/đ/gi, "d").toLowerCase()
      .replace(/[^a-z0-9]+/g, "-").replace(/^-+|-+$/g, "") || "muc";
  }
  function doan(mau) {
    var m = mau.exec(location.pathname);
    return m ? decodeURIComponent(m[1]) : null;
  }

  window.InoxUrl = {
    sanPham: function (sp) { return "/san-pham/" + encodeURIComponent(sp.slug || sp.id); },
    baiViet: function (bv) { return "/tin-tuc/" + encodeURIComponent(bv.slug || bv.id); },
    danhMuc: function (ten) { return "/danh-muc/" + slug(ten); },
    anh: function (src) { return String(src || "").replace(/^(\.\.\/|\.\/)?assets\//, "/assets/"); },
    // Đọc tham số của trang đang mở, kể cả khi nó nằm trong đường dẫn
    tham: function (ten) {
      if (ten === "id") {
        var id = doan(/^\/(?:san-pham|tin-tuc)\/([^\/]+)$/);
        if (id) return id;
      }
      if (ten === "moi" && location.pathname === "/san-pham-moi") return "1";
      return new URLSearchParams(location.search).get(ten);
    }
  };
})();
