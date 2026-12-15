(function () {
  /* ====== CHỈ SỬA PHẦN NÀY KHI ĐỔI THÔNG TIN ====== */
  const CONFIG = {
    phone:   "0938524622",
    zalo:    "0938524622",
    sanpham: "/san-pham",
    tuvan:   "/lien-he"
  };
  /* ================================================ */

  // Tránh chèn 2 lần nếu lỡ nhúng trùng
  if (document.querySelector(".mobile-bar")) return;

  // Tự nạp CSS, đường dẫn tính theo vị trí file JS này
  const cssUrl = new URL("../css/mobile-bar.css?v=8", document.currentScript.src).href;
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

    // Link trong bảng Menu lấy từ header có sẵn của trang.
    // Đầu danh sách là mục "Danh mục sản phẩm" mở màn hình danh mục con
    // kiểu drill-down (quay lại bằng nút ‹ trên đầu sheet); các mục
    // còn lại là link thường như trên PC (kể cả "Sản phẩm mới").
    const taoMenuSheet = () => {
      const mucDanhMuc = `<button type="button" class="mb-sheet-list-btn" data-mb-open-cats>Danh mục sản phẩm<span class="mb-drill-go" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M6 3l5 5-5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span></button>`;
      const linkList = Array.from(document.querySelectorAll(".nav-menu a"))
        .map(a => `<a href="${a.getAttribute("href")}">${a.textContent.trim()}</a>`)
        .join("");
      return mucDanhMuc + linkList;
    };

    const dsMenu = taoMenuSheet();                // Trang chủ, Về chúng tôi...
    const dsPhu  = taoLinks(".top-links a");      // Hướng dẫn, Chính sách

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
      <div class="mb-sheet-head" data-mb-head-main>
        <strong>Menu</strong>
        <button type="button" class="mb-close" aria-label="Đóng">×</button>
      </div>
      <div class="mb-sheet-head" data-mb-head-cats hidden>
        <button type="button" class="mb-back" aria-label="Quay lại"><svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true"><path d="M11.5 3 6 9l5.5 6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
        <strong data-mb-cats-title>Danh mục sản phẩm</strong>
        <button type="button" class="mb-close" aria-label="Đóng">×</button>
      </div>

      <div data-mb-view-main>
        <nav class="mb-sheet-list">${dsMenu}</nav>
        <nav class="mb-sheet-list mb-sheet-extra">${dsPhu}</nav>
      </div>
      <div data-mb-view-cats hidden>
        <div class="mb-sheet-cats"></div>
      </div>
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

  // Điều hướng danh mục kiểu drill-down trong sheet:
  // Menu -> Danh mục sản phẩm -> Nhóm -> Mục con -> Sản phẩm.
  // Cấp sản phẩm lấy từ dữ liệu admin (InoxData), giống logic PC.
  const cacBox = sheet.querySelector(".mb-sheet-cats");
  const tieuDeBox = sheet.querySelector("[data-mb-cats-title]");
  let mocLichSu = [];

  function layCapBaDrill(l1, l2) {
    if (l2.con && l2.con.length) return l2.con;
    const ds = (window.InoxData && window.InoxData.laySP) ? window.InoxData.laySP() : [];
    let loc = ds.filter(sp => sp.danhMuc === l2.ten);
    if (!loc.length) loc = ds.filter(sp => sp.danhMuc === l1.ten);
    return loc.map(sp => ({ ten: sp.ten, link: "/san-pham?q=" + encodeURIComponent(sp.ten) }));
  }

  function muiTenDrill() {
    return '<span class="mb-drill-go" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M6 3l5 5-5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>';
  }

  function hienCapDanhMuc(tieuDe, html) {
    cacBox.innerHTML = html;
    tieuDeBox.textContent = tieuDe;
    sheet.querySelector("[data-mb-view-main]").hidden = true;
    sheet.querySelector("[data-mb-view-cats]").hidden = false;
    sheet.querySelector("[data-mb-head-main]").hidden = true;
    sheet.querySelector("[data-mb-head-cats]").hidden = false;
    sheet.scrollTop = 0;
  }

  function veMenuChinh() {
    mocLichSu = [];
    sheet.querySelector("[data-mb-view-main]").hidden = false;
    sheet.querySelector("[data-mb-view-cats]").hidden = true;
    sheet.querySelector("[data-mb-head-main]").hidden = false;
    sheet.querySelector("[data-mb-head-cats]").hidden = true;
  }

  function moDanhMucCap1() {
    const esc = window.InoxData ? window.InoxData.esc : function (s) { return String(s); };
    const ds = window.INOX_CATEGORIES || [];
    const html = `<a class="mb-drill-all" href="${CONFIG.sanpham}">Xem tất cả sản phẩm</a>` +
      ds.map((c, i) =>
        `<button type="button" class="mb-drill-row" data-mb-cat1="${i}">${esc(c.ten)}${muiTenDrill()}</button>`
      ).join("");
    mocLichSu = [{ tieuDe: "Danh mục sản phẩm", html: html }];
    hienCapDanhMuc("Danh mục sản phẩm", html);
  }

  function moDanhMucCap2(i) {
    const esc = window.InoxData ? window.InoxData.esc : function (s) { return String(s); };
    const c = (window.INOX_CATEGORIES || [])[i];
    if (!c) return;
    // Danh mục không có nhóm con (danh mục lấy từ admin): liệt kê luôn sản phẩm của danh mục, giống menu PC
    if (!c.con || !c.con.length) {
      const dsSP = ((window.InoxData && window.InoxData.laySP) ? window.InoxData.laySP() : [])
        .filter(sp => sp.danhMuc === c.ten);
      const htmlSP = `<a class="mb-drill-all" href="${c.link}">Xem tất cả ${esc(c.ten.toLowerCase())}</a>` +
        (dsSP.length
          ? dsSP.map(sp => `<a class="mb-drill-row" href="/san-pham?q=${encodeURIComponent(sp.ten)}">${esc(sp.ten)}</a>`).join("")
          : '<p class="mb-drill-empty">Chưa có sản phẩm trong danh mục này.</p>');
      mocLichSu.push({ tieuDe: c.ten, html: htmlSP, cap1: i });
      hienCapDanhMuc(c.ten, htmlSP);
      return;
    }
    const html = `<a class="mb-drill-all" href="${c.link}">Xem tất cả ${esc(c.ten.toLowerCase())}</a>` +
      c.con.map((s, j) => {
        const cap3 = layCapBaDrill(c, s);
        if (!cap3.length) return `<a class="mb-drill-row" href="${s.link}">${esc(s.ten)}</a>`;
        return `<button type="button" class="mb-drill-row" data-mb-cat2="${j}">${esc(s.ten)}${muiTenDrill()}</button>`;
      }).join("");
    mocLichSu.push({ tieuDe: c.ten, html: html, cap1: i });
    hienCapDanhMuc(c.ten, html);
  }

  function moDanhMucCap3(i, j) {
    const esc = window.InoxData ? window.InoxData.esc : function (s) { return String(s); };
    const c = (window.INOX_CATEGORIES || [])[i];
    if (!c) return;
    const s = c.con[j];
    if (!s) return;
    const cap3 = layCapBaDrill(c, s);
    const html = `<a class="mb-drill-all" href="${s.link}">Xem tất cả ${esc(s.ten.toLowerCase())}</a>` +
      cap3.map(x => `<a class="mb-drill-row" href="${esc(x.link)}">${esc(x.ten)}</a>`).join("");
    mocLichSu.push({ tieuDe: s.ten, html: html });
    hienCapDanhMuc(s.ten, html);
  }

  function btnQuayLai() {
    mocLichSu.pop();
    const truoc = mocLichSu[mocLichSu.length - 1];
    if (!truoc) veMenuChinh();
    else hienCapDanhMuc(truoc.tieuDe, truoc.html);
  }

  function toggle(mo) {
    if (!mo) veMenuChinh(); // đóng sheet thì lần mở sau quay lại menu chính
    overlay.classList.toggle("is-open", mo);
    sheet.classList.toggle("is-open", mo);
    openBtns.forEach(b => b.setAttribute("aria-expanded", mo));
    document.body.style.overflow = mo ? "hidden" : "";   // khóa cuộn trang phía sau
  }

  openBtns.forEach(b => b.addEventListener("click", () => toggle(!sheet.classList.contains("is-open"))));
  overlay.addEventListener("click", () => toggle(false));
  sheet.querySelectorAll(".mb-close").forEach(b =>
    b.addEventListener("click", () => toggle(false)));
  sheet.querySelectorAll(".mb-sheet-list").forEach(function (l) {
    l.addEventListener("click", e => { if (e.target.closest("a")) toggle(false); });
  });
  // Điều hướng drill-down trong sheet (và đóng sheet khi bấm link sản phẩm)
  sheet.addEventListener("click", function (e) {
    if (e.target.closest(".mb-back")) { btnQuayLai(); return; }
    if (e.target.closest("[data-mb-open-cats]")) { moDanhMucCap1(); return; }
    const b1 = e.target.closest("[data-mb-cat1]");
    if (b1) { moDanhMucCap2(Number(b1.dataset.mbCat1)); return; }
    const b2 = e.target.closest("[data-mb-cat2]");
    if (b2) {
      const mocHT = mocLichSu[mocLichSu.length - 1];
      if (mocHT && mocHT.cap1 !== undefined) moDanhMucCap3(mocHT.cap1, Number(b2.dataset.mbCat2));
      return;
    }
    if (e.target.closest(".mb-sheet-cats a")) toggle(false);
  });  
  function onKeydown(e) { if (e.key === "Escape") toggle(false); }
  document.addEventListener("keydown", onKeydown);

  // Dọn listener khi router chuyển trang
  (window.__routerCleanups = window.__routerCleanups || []).push(function () {
    document.removeEventListener("keydown", onKeydown);
    document.body.style.overflow = "";
  });
})();