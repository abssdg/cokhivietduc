(function () {
  /* ====== CHỈ SỬA PHẦN NÀY KHI ĐỔI DANH MỤC ====== */
  const CATEGORIES = [
    {
      ten: "Cột cờ inox", link: "sanpham.html",
      con: [
        { ten: "Cột cờ inox 6m",      link: "sanpham.html" },
        { ten: "Cột cờ inox 9m",      link: "sanpham.html" },
        { ten: "Cột cờ inox trụ liền", link: "sanpham.html" },
        { ten: "Cột cờ inox ngoài trời", link: "sanpham.html" }
      ]
    },
    {
      ten: "Bể tách mỡ", link: "sanpham.html",
      con: [
        { ten: "Bể tách mỡ gia đình",    link: "sanpham.html" },
        { ten: "Bể tách mỡ nhà hàng",    link: "sanpham.html" },
        { ten: "Bể tách mỡ công nghiệp", link: "sanpham.html" },
        { ten: "Bể tách mỡ chung cư",    link: "sanpham.html" }
      ]
    },
    {
      ten: "Thoát sàn inox", link: "sanpham.html",
      con: [
        { ten: "Phễu thu sàn chống mùi", link: "sanpham.html" },
        { ten: "Thoát sàn nhà vệ sinh",  link: "sanpham.html" },
        { ten: "Hố ga inox",             link: "sanpham.html" },
        { ten: "Nắp hố ga inox",         link: "sanpham.html" }
      ]
    },
    {
      ten: "Inox dân dụng", link: "sanpham.html",
      con: [
        { ten: "Bàn inox",       link: "sanpham.html" },
        { ten: "Kệ inox",        link: "sanpham.html" },
        { ten: "Bồn rửa inox",   link: "sanpham.html" },
        { ten: "Thùng rác inox", link: "sanpham.html" }
      ]
    },
    {
      ten: "Inox công nghiệp", link: "sanpham.html",
      con: [
        { ten: "Chụp hút khói inox", link: "sanpham.html" },
        { ten: "Bếp công nghiệp",    link: "sanpham.html" },
        { ten: "Tủ inox",            link: "sanpham.html" },
        { ten: "Xe đẩy inox",        link: "sanpham.html" }
      ]
    }
  ];
  window.INOX_CATEGORIES = CATEGORIES; 
  /* ================================================ */

  const btn = document.querySelector(".category-btn");
  const bar = document.querySelector(".header-bottom");

  // Không có menu trên trang, hoặc đã chèn rồi thì thôi
  if (!btn || !bar || bar.querySelector(".cat-menu")) return;

  // Tự nạp CSS, đường dẫn tính theo vị trí file JS này
  const cssUrl = new URL("../css/category-menu.css", document.currentScript.src).href;
  if (!document.querySelector('link[href="' + cssUrl + '"]')) {
    const link = document.createElement("link");
    link.rel = "stylesheet";
    link.href = cssUrl;
    document.head.appendChild(link);
  }

  const dsTrai = CATEGORIES.map((c, i) =>
    `<a href="${c.link}" class="cat-item${i === 0 ? " is-active" : ""}" data-i="${i}">${c.ten}</a>`
  ).join("");

  const dsPhai = CATEGORIES.map((c, i) => `
    <div class="cat-sub${i === 0 ? " is-active" : ""}" data-i="${i}">
      <h3>${c.ten}</h3>
      <ul>
        ${c.con.map(s => `<li><a href="${s.link}">${s.ten}</a></li>`).join("")}
      </ul>
    </div>`
  ).join("");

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

  btn.setAttribute("aria-haspopup", "true");
  btn.setAttribute("aria-controls", "catMenu");
  btn.setAttribute("aria-expanded", "false");

  function setActive(i) {
    items.forEach((el, k) => el.classList.toggle("is-active", k === i));
    subs.forEach((el, k)  => el.classList.toggle("is-active", k === i));
  }

  function toggle(mo) {
    const open = mo === undefined ? !menu.classList.contains("is-open") : mo;
    menu.classList.toggle("is-open", open);
    btn.classList.toggle("is-open", open);
    btn.setAttribute("aria-expanded", open);
  }

  // Bấm nút danh mục: mở / đóng
  btn.addEventListener("click", function (e) {
    e.preventDefault();
    toggle();
  });

  // Rê chuột (hoặc Tab) vào mục nào thì hiện mục con của nó
  items.forEach(function (el) {
    const i = Number(el.dataset.i);

    el.addEventListener("mouseenter", () => setActive(i));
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
  document.addEventListener("click", function (e) {
    if (!menu.contains(e.target) && !btn.contains(e.target)) toggle(false);
  });

  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") toggle(false);
  });
})();(function () {
  /* ====== CHỈ SỬA PHẦN NÀY KHI ĐỔI DANH MỤC ====== */
  const CATEGORIES = [
    {
      ten: "Cột cờ inox", link: "sanpham.html",
      con: [
        { ten: "Cột cờ inox 6m",      link: "sanpham.html" },
        { ten: "Cột cờ inox 9m",      link: "sanpham.html" },
        { ten: "Cột cờ inox trụ liền", link: "sanpham.html" },
        { ten: "Cột cờ inox ngoài trời", link: "sanpham.html" }
      ]
    },
    {
      ten: "Bể tách mỡ", link: "sanpham.html",
      con: [
        { ten: "Bể tách mỡ gia đình",    link: "sanpham.html" },
        { ten: "Bể tách mỡ nhà hàng",    link: "sanpham.html" },
        { ten: "Bể tách mỡ công nghiệp", link: "sanpham.html" },
        { ten: "Bể tách mỡ chung cư",    link: "sanpham.html" }
      ]
    },
    {
      ten: "Thoát sàn inox", link: "sanpham.html",
      con: [
        { ten: "Phễu thu sàn chống mùi", link: "sanpham.html" },
        { ten: "Thoát sàn nhà vệ sinh",  link: "sanpham.html" },
        { ten: "Hố ga inox",             link: "sanpham.html" },
        { ten: "Nắp hố ga inox",         link: "sanpham.html" }
      ]
    },
    {
      ten: "Inox dân dụng", link: "sanpham.html",
      con: [
        { ten: "Bàn inox",       link: "sanpham.html" },
        { ten: "Kệ inox",        link: "sanpham.html" },
        { ten: "Bồn rửa inox",   link: "sanpham.html" },
        { ten: "Thùng rác inox", link: "sanpham.html" }
      ]
    },
    {
      ten: "Inox công nghiệp", link: "sanpham.html",
      con: [
        { ten: "Chụp hút khói inox", link: "sanpham.html" },
        { ten: "Bếp công nghiệp",    link: "sanpham.html" },
        { ten: "Tủ inox",            link: "sanpham.html" },
        { ten: "Xe đẩy inox",        link: "sanpham.html" }
      ]
    }
  ];
  /* ================================================ */

  const btn = document.querySelector(".category-btn");
  const bar = document.querySelector(".header-bottom");

  // Không có menu trên trang, hoặc đã chèn rồi thì thôi
  if (!btn || !bar || bar.querySelector(".cat-menu")) return;

  // Tự nạp CSS, đường dẫn tính theo vị trí file JS này
  const cssUrl = new URL("../css/category-menu.css", document.currentScript.src).href;
  if (!document.querySelector('link[href="' + cssUrl + '"]')) {
    const link = document.createElement("link");
    link.rel = "stylesheet";
    link.href = cssUrl;
    document.head.appendChild(link);
  }

  const dsTrai = CATEGORIES.map((c, i) =>
    `<a href="${c.link}" class="cat-item${i === 0 ? " is-active" : ""}" data-i="${i}">${c.ten}</a>`
  ).join("");

  const dsPhai = CATEGORIES.map((c, i) => `
    <div class="cat-sub${i === 0 ? " is-active" : ""}" data-i="${i}">
      <h3>${c.ten}</h3>
      <ul>
        ${c.con.map(s => `<li><a href="${s.link}">${s.ten}</a></li>`).join("")}
      </ul>
    </div>`
  ).join("");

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

  btn.setAttribute("aria-haspopup", "true");
  btn.setAttribute("aria-controls", "catMenu");
  btn.setAttribute("aria-expanded", "false");

  function setActive(i) {
    items.forEach((el, k) => el.classList.toggle("is-active", k === i));
    subs.forEach((el, k)  => el.classList.toggle("is-active", k === i));
  }

  function toggle(mo) {
    const open = mo === undefined ? !menu.classList.contains("is-open") : mo;
    menu.classList.toggle("is-open", open);
    btn.classList.toggle("is-open", open);
    btn.setAttribute("aria-expanded", open);
  }

  // Bấm nút danh mục: mở / đóng
  btn.addEventListener("click", function (e) {
    e.preventDefault();
    toggle();
  });

  // Rê chuột (hoặc Tab) vào mục nào thì hiện mục con của nó
  items.forEach(function (el) {
    const i = Number(el.dataset.i);

    el.addEventListener("mouseenter", () => setActive(i));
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
  document.addEventListener("click", function (e) {
    if (!menu.contains(e.target) && !btn.contains(e.target)) toggle(false);
  });

  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") toggle(false);
  });
})();(function () {
  /* ====== CHỈ SỬA PHẦN NÀY KHI ĐỔI DANH MỤC ====== */
  const CATEGORIES = [
    {
      ten: "Cột cờ inox", link: "sanpham.html",
      con: [
        { ten: "Cột cờ inox 6m",      link: "sanpham.html" },
        { ten: "Cột cờ inox 9m",      link: "sanpham.html" },
        { ten: "Cột cờ inox trụ liền", link: "sanpham.html" },
        { ten: "Cột cờ inox ngoài trời", link: "sanpham.html" }
      ]
    },
    {
      ten: "Bể tách mỡ", link: "sanpham.html",
      con: [
        { ten: "Bể tách mỡ gia đình",    link: "sanpham.html" },
        { ten: "Bể tách mỡ nhà hàng",    link: "sanpham.html" },
        { ten: "Bể tách mỡ công nghiệp", link: "sanpham.html" },
        { ten: "Bể tách mỡ chung cư",    link: "sanpham.html" }
      ]
    },
    {
      ten: "Thoát sàn inox", link: "sanpham.html",
      con: [
        { ten: "Phễu thu sàn chống mùi", link: "sanpham.html" },
        { ten: "Thoát sàn nhà vệ sinh",  link: "sanpham.html" },
        { ten: "Hố ga inox",             link: "sanpham.html" },
        { ten: "Nắp hố ga inox",         link: "sanpham.html" }
      ]
    },
    {
      ten: "Inox dân dụng", link: "sanpham.html",
      con: [
        { ten: "Bàn inox",       link: "sanpham.html" },
        { ten: "Kệ inox",        link: "sanpham.html" },
        { ten: "Bồn rửa inox",   link: "sanpham.html" },
        { ten: "Thùng rác inox", link: "sanpham.html" }
      ]
    },
    {
      ten: "Inox công nghiệp", link: "sanpham.html",
      con: [
        { ten: "Chụp hút khói inox", link: "sanpham.html" },
        { ten: "Bếp công nghiệp",    link: "sanpham.html" },
        { ten: "Tủ inox",            link: "sanpham.html" },
        { ten: "Xe đẩy inox",        link: "sanpham.html" }
      ]
    }
  ];
  /* ================================================ */

  const btn = document.querySelector(".category-btn");
  const bar = document.querySelector(".header-bottom");

  // Không có menu trên trang, hoặc đã chèn rồi thì thôi
  if (!btn || !bar || bar.querySelector(".cat-menu")) return;

  // Tự nạp CSS, đường dẫn tính theo vị trí file JS này
  const cssUrl = new URL("../css/category-menu.css", document.currentScript.src).href;
  if (!document.querySelector('link[href="' + cssUrl + '"]')) {
    const link = document.createElement("link");
    link.rel = "stylesheet";
    link.href = cssUrl;
    document.head.appendChild(link);
  }

  const dsTrai = CATEGORIES.map((c, i) =>
    `<a href="${c.link}" class="cat-item${i === 0 ? " is-active" : ""}" data-i="${i}">${c.ten}</a>`
  ).join("");

  const dsPhai = CATEGORIES.map((c, i) => `
    <div class="cat-sub${i === 0 ? " is-active" : ""}" data-i="${i}">
      <h3>${c.ten}</h3>
      <ul>
        ${c.con.map(s => `<li><a href="${s.link}">${s.ten}</a></li>`).join("")}
      </ul>
    </div>`
  ).join("");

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

  btn.setAttribute("aria-haspopup", "true");
  btn.setAttribute("aria-controls", "catMenu");
  btn.setAttribute("aria-expanded", "false");

  function setActive(i) {
    items.forEach((el, k) => el.classList.toggle("is-active", k === i));
    subs.forEach((el, k)  => el.classList.toggle("is-active", k === i));
  }

  function toggle(mo) {
    const open = mo === undefined ? !menu.classList.contains("is-open") : mo;
    menu.classList.toggle("is-open", open);
    btn.classList.toggle("is-open", open);
    btn.setAttribute("aria-expanded", open);
  }

  // Bấm nút danh mục: mở / đóng
  btn.addEventListener("click", function (e) {
    e.preventDefault();
    toggle();
  });

  // Rê chuột (hoặc Tab) vào mục nào thì hiện mục con của nó
  items.forEach(function (el) {
    const i = Number(el.dataset.i);

    el.addEventListener("mouseenter", () => setActive(i));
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
  document.addEventListener("click", function (e) {
    if (!menu.contains(e.target) && !btn.contains(e.target)) toggle(false);
  });

  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") toggle(false);
  });
})();