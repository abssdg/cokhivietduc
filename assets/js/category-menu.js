(function () {
  /* Danh mục dự phòng khi không tải được DB (danh mục thật nằm ở bảng
     product_categories, sửa tại /admin/categories/) */
  const DU_PHONG = [
    {
      ten: "Cột cờ inox", link: "/danh-muc/cot-co-inox",
      con: [
        { ten: "Cột cờ inox 6m",      link: "/san-pham?q=cao%206m" },
        { ten: "Cột cờ inox 9m",      link: "/san-pham?q=cao%209m" },
        { ten: "Cột cờ inox trụ liền", link: "/san-pham?q=trụ%20liền" },
        { ten: "Cột cờ inox ngoài trời", link: "/san-pham?q=ngoài%20trời" }
      ]
    },
    {
      ten: "Bể tách mỡ", link: "/danh-muc/be-tach-mo",
      con: [
        { ten: "Bể tách mỡ gia đình",    link: "/san-pham?q=Bể%20tách%20mỡ%20gia%20đình" },
        { ten: "Bể tách mỡ nhà hàng",    link: "/san-pham?q=Bể%20tách%20mỡ%20nhà%20hàng" },
        { ten: "Bể tách mỡ công nghiệp", link: "/san-pham?q=Bể%20tách%20mỡ%20công%20nghiệp" },
        { ten: "Bể tách mỡ chung cư",    link: "/san-pham?q=Bể%20tách%20mỡ%20chung%20cư" }
      ]
    },
    {
      ten: "Thoát sàn inox", link: "/san-pham?cat=Phễu%20thu%20sàn,Hố%20ga%20inox,Nắp%20hố%20ga&ten=Thoát%20sàn%20inox",
      con: [
        { ten: "Phễu thu sàn", link: "/danh-muc/pheu-thu-san" },
        { ten: "Thoát sàn nhà vệ sinh",  link: "/san-pham?q=nhà%20vệ%20sinh" },
        { ten: "Hố ga inox",             link: "/danh-muc/ho-ga-inox" },
        { ten: "Nắp hố ga inox",         link: "/danh-muc/nap-ho-ga" }
      ]
    },
    {
      ten: "Inox dân dụng", link: "/san-pham?cat=Bàn%20inox,Kệ%20inox,Bồn%20rửa%20inox,Thùng%20rác%20inox&ten=Inox%20dân%20dụng",
      con: [
        { ten: "Bàn inox",       link: "/danh-muc/ban-inox" },
        { ten: "Kệ inox",        link: "/danh-muc/ke-inox" },
        { ten: "Bồn rửa inox",   link: "/danh-muc/bon-rua-inox" },
        { ten: "Thùng rác inox", link: "/danh-muc/thung-rac-inox" }
      ]
    },
    {
      ten: "Inox công nghiệp", link: "/san-pham?cat=Chụp%20hút%20khói,Bếp%20công%20nghiệp,Tủ%20inox,Xe%20đẩy%20inox&ten=Inox%20công%20nghiệp",
      con: [
        { ten: "Chụp hút khói", link: "/danh-muc/chup-hut-khoi" },
        { ten: "Bếp công nghiệp",    link: "/danh-muc/bep-cong-nghiep" },
        { ten: "Tủ inox",            link: "/danh-muc/tu-inox" },
        { ten: "Xe đẩy inox",        link: "/danh-muc/xe-day-inox" }
      ]
    }
  ];
  window.INOX_CATEGORIES = DU_PHONG;
  /* ================================================ */

  const btn = document.querySelector(".category-btn");
  const bar = document.querySelector(".header-bottom");

  // Không có menu trên trang, hoặc đã chèn rồi thì thôi
  if (!btn || !bar || bar.querySelector(".cat-menu")) return;

  // Tự nạp CSS, đường dẫn tính theo vị trí file JS này
  const cssUrl = new URL("../css/category-menu.css?v=25", document.currentScript.src).href;
  if (!document.querySelector('link[href="' + cssUrl + '"]')) {
    const link = document.createElement("link");
    link.rel = "stylesheet";
    link.href = cssUrl;
    document.head.appendChild(link);
  }

  function escCat(s) {
    return String(s == null ? "" : s).replace(/&/g, "&amp;").replace(/</g, "&lt;")
      .replace(/>/g, "&gt;").replace(/"/g, "&quot;");
  }

  function laySanPhamTheoTen(ten, gioiHan) {
    const ds = (window.InoxData && window.InoxData.laySP) ? window.InoxData.laySP() : [];
    return ds.filter(sp => sp.danhMuc === ten).slice(0, gioiHan || 6)
      .map(sp => ({ ten: sp.ten, link: "/san-pham?q=" + encodeURIComponent(sp.ten) }));
  }

  function dsConCat(l1) {
    if (l1.con && l1.con.length) return l1.con;
    const ds = laySanPhamTheoTen(l1.ten, 8);
    return ds.length ? ds : [{ ten: "Xem tất cả " + l1.ten.toLowerCase(), link: l1.link }];
  }

  function layCacDanhMuc() {
    const chiTiet = (window.InoxData && window.InoxData.layDanhMucChiTiet)
      ? window.InoxData.layDanhMucChiTiet() : [];
    if (chiTiet && chiTiet.length) {
      return chiTiet.map(c => ({
        ten: c.ten,
        link: InoxUrl.danhMuc(c.ten),
        anh: c.anh || "",
        con: []
      }));
    }
    const tenDM = window.InoxData && window.InoxData.DANH_MUC;
    if (tenDM && tenDM.length) {
      return tenDM.map(ten => ({
        ten: ten,
        link: InoxUrl.danhMuc(ten),
        anh: "",
        con: []
      }));
    }
    return DU_PHONG;
  }

  function khoiTaoMenu(CATEGORIES) {
  const dsTrai = CATEGORIES.map((c, i) =>
    `<a href="${c.link}" class="cat-item${i === 0 ? " is-active" : ""}" data-i="${i}" title="${escCat(c.ten)}"><span class="cat-item-ten">${escCat(c.ten)}</span></a>`
  ).join("");

  const dsPhai = CATEGORIES.map((c, i) => {
    const dsCon = c.con && c.con.length ? c.con : laySanPhamTheoTen(c.ten, 6);
    return `
    <div class="cat-sub${i === 0 ? " is-active" : ""}" data-i="${i}">
      <h3><a href="${c.link}">${escCat(c.ten)}</a></h3>
      <ul>
        ${dsCon.length
          ? dsCon.map(s => `<li><a href="${s.link}">${escCat(s.ten)}</a></li>`).join("")
          : `<li><a href="${c.link}">Xem tất cả ${escCat(c.ten.toLowerCase())}</a></li>`}
      </ul>
    </div>`;
  }).join("");

  bar.insertAdjacentHTML("beforeend", `
    <div class="cat-menu" id="catMenu">
      <div class="cat-inner">
        <nav class="cat-list" aria-label="Danh mục sản phẩm">${dsTrai}</nav>
        <div class="cat-content">${dsPhai}</div>
      </div>
    </div>`);

  const menu   = bar.querySelector(".cat-menu");
  const items  = menu.querySelectorAll(".cat-item");
  const subs   = menu.querySelectorAll(".cat-sub");
  const catList = menu.querySelector(".cat-list");

  // Màn hình thấp: danh sách bị cắt mà thanh cuộn đã ẩn -> hiện lớp mờ + mũi tên ở đáy
  // để người dùng biết còn danh mục bên dưới. Cuộn tới cuối thì ẩn đi.
  function capNhatGoiYCuon() {
    const conDuoi = catList.scrollHeight - catList.clientHeight - catList.scrollTop > 2;
    menu.classList.toggle("con-danh-muc", conDuoi);
  }
  catList.addEventListener("scroll", capNhatGoiYCuon, { passive: true });
  window.addEventListener("resize", function () {
    if (menu.classList.contains("is-open")) capNhatGoiYCuon();
  });

  btn.setAttribute("aria-haspopup", "true");
  btn.setAttribute("aria-controls", "catMenu");
  btn.setAttribute("aria-expanded", "false");

  // Khối nền trắng trượt theo mục đang chọn (thay cho việc đổi nền tức thì)
  // 2 cột danh mục: số hàng = nửa số danh mục (làm tròn lên)
  catList.style.setProperty("--so-hang", Math.max(1, Math.ceil(items.length / 2)));
  catList.insertAdjacentHTML("afterbegin", '<span class="cat-indicator" aria-hidden="true"></span>');
  catList.classList.add("has-indicator");
  const indicator = catList.querySelector(".cat-indicator");
  let dangChon = -1;

  function datIndicator(el, khongHieuUng) {
    if (!el) return;
    if (khongHieuUng) indicator.classList.add("no-anim");
    indicator.style.height = el.offsetHeight + "px";
    indicator.style.width = el.offsetWidth + "px";
    indicator.style.transform = "translate(" + el.offsetLeft + "px, " + el.offsetTop + "px)";
    if (khongHieuUng) {
      void indicator.offsetWidth; // áp vị trí ngay rồi mới bật lại hiệu ứng
      indicator.classList.remove("no-anim");
    }
  }

  function setActive(i) {
    if (i === dangChon) return; // không chạy lại hiệu ứng khi rê trong cùng một mục
    dangChon = i;
    items.forEach((el, k) => el.classList.toggle("is-active", k === i));
    subs.forEach((el, k)  => el.classList.toggle("is-active", k === i));
    datIndicator(items[i]);
  }

  function toggle(mo) {
    const open = mo === undefined ? !menu.classList.contains("is-open") : mo;
    menu.classList.toggle("is-open", open);
    btn.classList.toggle("is-open", open);
    btn.setAttribute("aria-expanded", open);
    if (open) {
      closeNavCat(); // đóng bảng Sản phẩm nếu đang mở
      requestAnimationFrame(function () {
        capNhatGoiYCuon();
        datIndicator(items[dangChon >= 0 ? dangChon : 0], true); // đặt đúng chỗ, không trượt khi vừa mở
      });
    }
  }

  // Bấm nút danh mục: mở / đóng
  btn.addEventListener("click", function (e) {
    e.preventDefault();
    toggle();
  });

  // Rê chuột vào mục nào thì hiện mục con của nó.
  // Rê lên/xuống: chuyển gần như ngay (60ms). Đang kéo chuột chéo sang cột phải
  // (đi ngang qua mục khác): chờ lâu hơn để không đổi mất mục đang xem.
  let catHoverTimer = null, chuotX = 0, chuotY = 0, huongX = 0, huongY = 0;
  catList.addEventListener("mousemove", function (e) {
    huongX = e.clientX - chuotX; huongY = e.clientY - chuotY;
    chuotX = e.clientX; chuotY = e.clientY;
  }, { passive: true });

  items.forEach(function (el) {
    const i = Number(el.dataset.i);

    el.addEventListener("mouseenter", function () {
      clearTimeout(catHoverTimer);
      const diSangPhai = huongX > 0 && Math.abs(huongY) < huongX * 2;
      catHoverTimer = setTimeout(() => setActive(i), diSangPhai ? 200 : 60);
    });
    el.addEventListener("mouseleave", () => clearTimeout(catHoverTimer));
    el.addEventListener("focus",      () => setActive(i));

    // Điện thoại: chạm lần 1 để xem mục con, chạm lần 2 mới chuyển trang
    el.addEventListener("click", function (e) {
      if (window.matchMedia("(hover: none)").matches && !el.classList.contains("is-active")) {
        e.preventDefault();
        setActive(i);
      }
    });
  });

  // Bấm ra ngoài hoặc nhấn Esc thì đóng
  function onDocClick(e) {
    if (!menu.contains(e.target) && !btn.contains(e.target)) toggle(false);
    if (navPanel && !navPanel.contains(e.target) &&
        !(navLink && navLink.contains(e.target))) closeNavCat();
  }
  function onKey(e) {
    if (e.key === "Escape") { toggle(false); closeNavCat(); }
  }
  document.addEventListener("click", onDocClick);
  document.addEventListener("keydown", onKey);

  /* ====== MENU "Sản phẩm": rê chuột xem danh mục 3 cấp ======
     Cấp 1: nhóm lớn (CATEGORIES) · Cấp 2: mục con · Cấp 3: sản phẩm
     thuộc mục con (ưu tiên theo danhMuc trong dữ liệu admin,
     chưa có thì lấy sản phẩm theo nhóm cấp 1) */
  const navLink = bar.querySelector('.nav-menu a[href="sanpham.php"]');
  let navPanel = null, navOpenTimer = null, navCloseTimer = null, navHoverTimer = null;
  let navI = 0, navJ = 0;

  function layCapBa(l1, l2) {
    if (l2.con && l2.con.length) return l2.con;
    const ds = (window.InoxData && window.InoxData.laySP) ? window.InoxData.laySP() : [];
    let loc = ds.filter(sp => sp.danhMuc === l2.ten);
    if (!loc.length) loc = ds.filter(sp => sp.danhMuc === l1.ten);
    return loc.map(sp => ({ ten: sp.ten, link: "/san-pham?q=" + encodeURIComponent(sp.ten) }));
  }

  function veNavCap2() {
    const l1 = CATEGORIES[navI];
    navPanel.querySelector(".ncp-l2").innerHTML = dsConCat(l1).map((s, j) =>
      `<a href="${s.link}" class="ncp-item${j === navJ ? " is-active" : ""}" data-j="${j}">${escCat(s.ten)}<span class="ncp-go" aria-hidden="true">›</span></a>`
    ).join("");
  }

  function veNavCap3() {
    const l1 = CATEGORIES[navI], l2 = l1.con[navJ];
    const ds = layCapBa(l1, l2);
    navPanel.querySelector(".ncp-l3").innerHTML =
      `<p class="ncp-head">${l2.ten}</p>` + (ds.length
        ? ds.map(s => `<a href="${s.link}" class="ncp-item">${s.ten}</a>`).join("")
        : `<a href="${l1.link}" class="ncp-item">Xem tất cả ${l1.ten.toLowerCase()}</a>`);
  }

  function datNavI(i) {
    navI = i; navJ = 0;
    navPanel.querySelectorAll(".ncp-l1 .ncp-item").forEach((el, k) =>
      el.classList.toggle("is-active", k === navI));
    veNavCap2();
    veNavCap3();
  }

  function datNavJ(j) {
    navJ = j;
    navPanel.querySelectorAll(".ncp-l2 .ncp-item").forEach((el, k) =>
      el.classList.toggle("is-active", k === navJ));
    veNavCap3();
  }

  function moNavCat(ngay) {
    if (!navPanel) return;
    // Thiết bị cảm ứng không mở bằng hover (xử lý ở click bên dưới),
    // trừ khi được gọi mở ngay từ click
    if (!ngay && window.matchMedia("(hover: none)").matches) return;
    clearTimeout(navCloseTimer);
    clearTimeout(navOpenTimer);
    const mo = function () {
      datNavJ(navJ); // cập nhật cấp 3 mới nhất từ dữ liệu
      navPanel.hidden = false;
      navLink.classList.add("is-open");
      toggle(false);
    };
    if (ngay) mo();
    else navOpenTimer = setTimeout(mo, 120);
  }

  function closeNavCat() {
    clearTimeout(navOpenTimer);
    clearTimeout(navCloseTimer);
    clearTimeout(navHoverTimer);
    if (navPanel) navPanel.hidden = true;
    if (navLink) navLink.classList.remove("is-open");
  }

  function lenNavCat() {
    clearTimeout(navOpenTimer);
    navCloseTimer = setTimeout(closeNavCat, 250);
  }

  function onNavOver(e) {
    clearTimeout(navCloseTimer);
    const it1 = e.target.closest ? e.target.closest(".ncp-l1 .ncp-item") : null;
    const it2 = e.target.closest ? e.target.closest(".ncp-l2 .ncp-item") : null;
    const i1 = it1 ? Number(it1.dataset.i) : -1;
    const j2 = it2 ? Number(it2.dataset.j) : -1;
    const apDung = function () {
      if (i1 >= 0) datNavI(i1);
      else if (j2 >= 0) datNavJ(j2);
    };
    // Hover chuột: chờ một nhịp ngắn rồi mới chuyển cấp (focus bàn phím: chuyển ngay)
    if (e.type === "mouseover") {
      clearTimeout(navHoverTimer);
      navHoverTimer = setTimeout(apDung, 160);
    } else {
      apDung();
    }
  }

  if (navLink && !bar.querySelector(".nav-cat-panel")) {
    navLink.insertAdjacentHTML("beforeend", '<span class="nav-cat-arrow" aria-hidden="true"><svg width="11" height="11" viewBox="0 0 11 11" fill="none" aria-hidden="true"><path d="M1.5 3.5 5.5 7.5 9.5 3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>');
    navLink.setAttribute("aria-haspopup", "true");

    const dsCap1 = CATEGORIES.map((c, i) =>
      `<a href="${c.link}" class="ncp-item${i === 0 ? " is-active" : ""}" data-i="${i}">${escCat(c.ten)}<span class="ncp-go" aria-hidden="true">›</span></a>`
    ).join("");

    bar.insertAdjacentHTML("beforeend", `
      <div class="nav-cat-panel" hidden>
        <nav class="ncp-col ncp-l1" aria-label="Danh mục sản phẩm">${dsCap1}</nav>
        <nav class="ncp-col ncp-l2" aria-label="Danh mục con"></nav>
        <div class="ncp-col ncp-l3"></div>
      </div>`);
    navPanel = bar.querySelector(".nav-cat-panel");
    veNavCap2();
    veNavCap3();

    navLink.addEventListener("mouseenter", moNavCat);
    navLink.addEventListener("mouseleave", lenNavCat);
    navLink.addEventListener("focus", moNavCat);
    navLink.addEventListener("blur", lenNavCat);
    navPanel.addEventListener("mouseenter", () => clearTimeout(navCloseTimer));
    navPanel.addEventListener("mouseleave", lenNavCat);
    navPanel.addEventListener("mouseover", onNavOver);
    navPanel.addEventListener("focusin", onNavOver);
    navPanel.addEventListener("focusout", function (e) {
      if (!navPanel.contains(e.relatedTarget)) lenNavCat();
    });

    // Cảm ứng / màn hình nhỏ: bấm lần 1 mở panel xem danh mục,
    // bấm lần 2 vào "Sản phẩm" mới chuyển trang. Trong panel,
    // bấm mục cấp 1/2 chưa active thì mở cấp dưới, bấm lần nữa mới đi.
    function laCamUng() {
      return window.matchMedia("(hover: none)").matches || window.innerWidth <= 900;
    }
    navLink.addEventListener("click", function (e) {
      if (!laCamUng()) return;
      if (navPanel.hidden) {
        e.preventDefault();
        moNavCat(true);
      }
    });
    navPanel.addEventListener("click", function (e) {
      if (!laCamUng()) return;
      const it1 = e.target.closest ? e.target.closest(".ncp-l1 .ncp-item") : null;
      const it2 = e.target.closest ? e.target.closest(".ncp-l2 .ncp-item") : null;
      if (it1 && !it1.classList.contains("is-active")) {
        e.preventDefault();
        datNavI(Number(it1.dataset.i));
      } else if (it2 && !it2.classList.contains("is-active")) {
        e.preventDefault();
        datNavJ(Number(it2.dataset.j));
      }
    });
  }

  // Dọn listener khi router chuyển trang (tránh cộng dồn)
  (window.__routerCleanups = window.__routerCleanups || []).push(function () {
    document.removeEventListener("click", onDocClick);
    document.removeEventListener("keydown", onKey);
    clearTimeout(catHoverTimer);
    closeNavCat();
  });
  } // khoiTaoMenu

  // Dựng menu từ danh mục trong DB. Ưu tiên chờ site-data tải xong
  // (có cả sản phẩm để hiện ở cột phải); trang không nạp site-data
  // thì gọi API danh mục trực tiếp, lỗi thì dùng danh sách dự phòng.
  var daKhoiTaoMenu = false;
  function khoiTaoMotLan(cats) {
    if (daKhoiTaoMenu) return;
    daKhoiTaoMenu = true;
    window.INOX_CATEGORIES = cats;
    khoiTaoMenu(cats);
  }

  function taiDanhMucTuAPI() {
    fetch("/api/categories.php")
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (d && Array.isArray(d.items) && d.items.length) {
          khoiTaoMotLan(d.items.map(function (c) {
            return {
              ten: c.ten,
              link: InoxUrl.danhMuc(c.ten),
              anh: c.anh || "",
              con: []
            };
          }));
        } else {
          khoiTaoMotLan(layCacDanhMuc());
        }
      })
      .catch(function () { khoiTaoMotLan(layCacDanhMuc()); });
  }

  if (window.InoxDataReady) {
    window.InoxDataReady.then(function () { khoiTaoMotLan(layCacDanhMuc()); });
  } else {
    var soLanCho = 0;
    var choDuLieu = setInterval(function () {
      if (window.InoxDataReady) {
        clearInterval(choDuLieu);
        window.InoxDataReady.then(function () { khoiTaoMotLan(layCacDanhMuc()); });
      } else if (++soLanCho > 30) {
        clearInterval(choDuLieu);
        taiDanhMucTuAPI();
      }
    }, 100);
  }
})();
