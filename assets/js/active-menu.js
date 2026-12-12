(function () {
  // Trang con không có mục menu riêng thì sáng mục "cha" của nó
  const PARENT = {
    "chitietsp.html":      "sanpham.html",   // chi tiết sản phẩm -> Sản phẩm mới
    "chitietbaiviet.html": "tintuc.html"     // chi tiết bài viết -> Tin tức
  };
  const TRANG_CHU = "trangchu.html";

  // Các nhóm link cần đánh dấu (menu chính, Hướng dẫn | Chính sách, menu điện thoại)
  const NHOM = [".nav-menu a", ".top-links a", ".mb-sheet-list a"];

  function hopLe(raw) {
    return raw && !raw.startsWith("#") && !/^(tel|mailto|javascript):/i.test(raw);
  }

  function tenFile(url) {
    let f = url.pathname.split("/").pop().toLowerCase();
    if (!f || f === "index.html") f = TRANG_CHU;
    return f;
  }

  function danhDau() {
    const hienTai = tenFile(new URL(location.href));
    const trang   = PARENT[hienTai] || hienTai;

    NHOM.forEach(function (sel) {
      const links = Array.from(document.querySelectorAll(sel));

      links.forEach(function (a) {
        a.classList.remove("is-active");
        a.removeAttribute("aria-current");
      });

      // Chỉ xét các link cùng trang với trang đang mở
      const cung = links.filter(function (a) {
        const raw = a.getAttribute("href");
        if (!hopLe(raw)) return false;
        const u = new URL(raw, location.href);
        return u.origin === location.origin && tenFile(u) === trang;
      });

      // Link có #neo (ví dụ trangchu.html#lienhe) chỉ sáng khi đúng #neo đang mở
      const theoNeo = cung.find(function (a) {
        return location.hash && new URL(a.getAttribute("href"), location.href).hash === location.hash;
      });
      const khongNeo = cung.find(function (a) {
        return !new URL(a.getAttribute("href"), location.href).hash;
      });

      const chon = theoNeo || khongNeo;
      if (chon) {
        chon.classList.add("is-active");
        chon.setAttribute("aria-current", "page");
      }
    });
  }

  // Chạy sau khi mọi script defer khác (như mobile-bar.js) đã dựng xong menu.
  // Khi router chạy lại script này thì DOM đã sẵn sàng -> đánh dấu ngay.
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", danhDau);
  } else {
    danhDau();
  }
  window.addEventListener("hashchange", danhDau);

  // Dọn listener khi router chuyển trang
  (window.__routerCleanups = window.__routerCleanups || []).push(function () {
    window.removeEventListener("hashchange", danhDau);
  });
})();