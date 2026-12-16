(function () {
  // Các nhóm link cần đánh dấu (menu chính, Hướng dẫn | Chính sách, menu điện thoại)
  const NHOM = [".nav-menu a", ".top-links a", ".mb-sheet-list a"];

  function hopLe(raw) {
    return raw && !raw.startsWith("#") && !/^(tel|mailto|javascript):/i.test(raw);
  }

  // Trang con không có mục menu riêng thì sáng mục "cha" của nó
  function mucCha(url) {
    const p = url.pathname;
    if (/^\/(san-pham|san-pham-moi|danh-muc)(\/|$)/.test(p)) return "/san-pham-moi";
    if (/^\/tin-tuc(\/|$)/.test(p)) return "/tin-tuc";
    return p;
  }

  function danhDau() {
    const trang = mucCha(new URL(location.href));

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
        return u.origin === location.origin && mucCha(u) === trang;
      });

      // Link có #neo (ví dụ /lien-he) chỉ sáng khi đúng #neo đang mở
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