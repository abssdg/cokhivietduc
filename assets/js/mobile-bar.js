(function () {
  /* ====== CHỈ SỬA PHẦN NÀY KHI ĐỔI THÔNG TIN ====== */
  const CONFIG = {
    phone:   "0938524622",
    zalo:    "0938524622",
    sanpham: "sanpham.html",
    tuvan:   "trangchu.html#lienhe"
  };
  /* ================================================ */

  // Tránh chèn 2 lần nếu lỡ nhúng trùng
  if (document.querySelector(".mobile-bar")) return;

  // Tự nạp CSS, đường dẫn tính theo vị trí file JS này
  const cssUrl = new URL("../css/mobile-bar.css", document.currentScript.src).href;
  if (!document.querySelector('link[href="' + cssUrl + '"]')) {
    const link = document.createElement("link");
    link.rel = "stylesheet";
    link.href = cssUrl;
    document.head.appendChild(link);
  }

    // Link trong bảng Menu lấy từ header có sẵn của trang
    const taoLinks = sel => Array.from(document.querySelectorAll(sel))
      .map(a => `<a href="${a.getAttribute("href")}">${a.textContent.trim()}</a>`)
      .join("");

    const dsMenu = taoLinks(".nav-menu a");    // Trang chủ, Về chúng tôi...
    const dsPhu  = taoLinks(".top-links a");   // Hướng dẫn, Chính sách

  document.body.insertAdjacentHTML("beforeend", `
    <nav class="mobile-bar" aria-label="Thanh điều hướng nhanh">

      <a href="${CONFIG.sanpham}" class="mb-item">
        <svg viewBox="0 0 24 24" aria-hidden="true">
          <path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="m3 8 9 5 9-5M12 13v8"/>
        </svg>
        <span>Sản phẩm</span>
      </a>

      <a href="https://zalo.me/${CONFIG.zalo}" target="_blank" rel="noopener" class="mb-item">
        <svg viewBox="0 0 24 24" aria-hidden="true">
          <circle cx="12" cy="12" r="9"/><path d="M8.5 9h6l-6 6h7"/>
        </svg>
        <span>Zalo</span>
      </a>

      <a href="tel:${CONFIG.phone}" class="mb-item mb-call">
        <span class="mb-call-circle">
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
          </svg>
        </span>
        <span>Gọi ngay</span>
      </a>

      <a href="${CONFIG.tuvan}" class="mb-item">
        <svg viewBox="0 0 24 24" aria-hidden="true">
          <path d="M3 5h11a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1H8l-3 3v-3H3z"/>
          <path d="M9 17h6l3 3v-3h2a1 1 0 0 0 1-1v-5a1 1 0 0 0-1-1h-4"/>
        </svg>
        <span>Tư vấn</span>
      </a>

      <button type="button" class="mb-item mb-menu-btn" data-mb-open aria-haspopup="true" aria-expanded="false">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        <span>Menu</span>
      </button>
    </nav>

    <div class="mb-overlay"></div>

    <div class="mb-sheet" role="dialog" aria-label="Menu">
      <div class="mb-sheet-head">
        <strong>Menu</strong>
        <button type="button" class="mb-close" aria-label="Đóng">×</button>
      </div>

      <details class="mb-root">
        <summary>Danh mục sản phẩm</summary>
        <div class="mb-cats"></div>
      </details>

      <nav class="mb-sheet-list">${dsMenu}</nav>
      <nav class="mb-sheet-list mb-sheet-extra">${dsPhu}</nav>
    </div>`);

  // Dấu ☰ trên header (chỉ hiện ở điện thoại nhờ CSS)
  const topBox = document.querySelector(".top-container");
  if (topBox) {
    topBox.insertAdjacentHTML("beforeend", `
      <button type="button" class="mb-burger" data-mb-open aria-label="Mở menu" aria-haspopup="true" aria-expanded="false">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
      </button>`);
  }

  const openBtns = document.querySelectorAll("[data-mb-open]");
  const overlay  = document.querySelector(".mb-overlay");
  const sheet    = document.querySelector(".mb-sheet");
  const catsBox  = sheet.querySelector(".mb-cats");
  let daDung = false;

  // Dựng danh mục ở lần mở đầu tiên (lấy từ category-menu.js)
  function dungDanhMuc() {
    if (daDung) return;
    daDung = true;

    const ds = window.INOX_CATEGORIES;
    if (!ds || !ds.length) {
      catsBox.innerHTML = `<a class="mb-cat-all" href="${CONFIG.sanpham}">Xem tất cả sản phẩm</a>`;
      return;
    }

    catsBox.innerHTML = ds.map(c => `
      <details class="mb-cat">
        <summary>${c.ten}</summary>
        <div class="mb-cat-sub">
          ${c.con.map(s => `<a href="${s.link}">${s.ten}</a>`).join("")}
          <a class="mb-cat-all" href="${c.link}">Xem tất cả ${c.ten}</a>
        </div>
      </details>`).join("");
  }

  function toggle(mo) {
    if (mo) dungDanhMuc();
    overlay.classList.toggle("is-open", mo);
    sheet.classList.toggle("is-open", mo);
    openBtns.forEach(b => b.setAttribute("aria-expanded", mo));
    document.body.style.overflow = mo ? "hidden" : "";   // khóa cuộn trang phía sau
  }

  openBtns.forEach(b => b.addEventListener("click", () => toggle(!sheet.classList.contains("is-open"))));
  overlay.addEventListener("click", () => toggle(false));
  sheet.querySelector(".mb-close").addEventListener("click", () => toggle(false));
  sheet.querySelectorAll(".mb-sheet-list").forEach(function (l) {
    l.addEventListener("click", e => { if (e.target.closest("a")) toggle(false); });
  });  
  function onKeydown(e) { if (e.key === "Escape") toggle(false); }
  document.addEventListener("keydown", onKeydown);

  // Dọn listener khi router chuyển trang
  (window.__routerCleanups = window.__routerCleanups || []).push(function () {
    document.removeEventListener("keydown", onKeydown);
    document.body.style.overflow = "";
  });
})();