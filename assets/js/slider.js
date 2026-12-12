(function () {
  const MAC_DINH = 5000; // thời gian giữa 2 lần chuyển (ms), đổi bằng data-interval

  document.querySelectorAll("[data-slider]").forEach(khoiTao);

  function khoiTao(root) {
    const slides = Array.from(root.children);   // mỗi phần tử con trực tiếp là 1 slide
    if (slides.length < 2) return;              // chỉ có 1 ảnh thì để yên

    const gian = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    const thoiGian = Number(root.dataset.interval) || MAC_DINH;
    let i = 0;
    let timer = null;

    root.classList.add("sl-ready");
    root.setAttribute("role", "region");
    root.setAttribute("aria-roledescription", "carousel");
    if (!root.hasAttribute("aria-label")) root.setAttribute("aria-label", "Banner quảng cáo");

    slides.forEach(function (s, k) {
      s.classList.add("sl-slide");
      s.setAttribute("role", "group");
      s.setAttribute("aria-roledescription", "slide");
      s.setAttribute("aria-label", (k + 1) + " / " + slides.length);
    });

    root.insertAdjacentHTML("beforeend", `
      <button type="button" class="sl-btn sl-prev" aria-label="Banner trước">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
      </button>
      <button type="button" class="sl-btn sl-next" aria-label="Banner kế tiếp">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>
      </button>
      <div class="sl-dots">
        ${slides.map((_, k) => `<button type="button" class="sl-dot" aria-label="Chuyển tới banner ${k + 1}"></button>`).join("")}
      </div>`);

    const dots = root.querySelectorAll(".sl-dot");

    function den(n) {
      i = (n + slides.length) % slides.length;
      slides.forEach((s, k) => s.classList.toggle("is-active", k === i));
      dots.forEach((d, k) => {
        d.classList.toggle("is-active", k === i);
        d.setAttribute("aria-current", k === i ? "true" : "false");
      });
    }

    function chay() {
      if (gian || timer) return;                // người dùng bật "giảm chuyển động" thì không tự chạy
      timer = setInterval(() => den(i + 1), thoiGian);
    }

    function dung() {
      clearInterval(timer);
      timer = null;
    }

    // Bấm tay thì tính lại thời gian chờ để không bị nhảy ngay sau khi bấm
    function thuCong(n) {
      const dangChay = timer !== null;
      dung();
      den(n);
      if (dangChay) chay();
    }

    root.querySelector(".sl-prev").addEventListener("click", () => thuCong(i - 1));
    root.querySelector(".sl-next").addEventListener("click", () => thuCong(i + 1));
    dots.forEach((d, k) => d.addEventListener("click", () => thuCong(k)));

    // Dừng khi rê chuột / đang tập trung bàn phím, chạy lại khi rời đi
    root.addEventListener("mouseenter", dung);
    root.addEventListener("mouseleave", chay);
    root.addEventListener("focusin", dung);
    root.addEventListener("focusout", chay);

    // Dừng khi chuyển sang tab khác
    function onVisibility() {
      document.hidden ? dung() : chay();
    }
    document.addEventListener("visibilitychange", onVisibility);

    // Dọn timer + listener khi router chuyển trang
    (window.__routerCleanups = window.__routerCleanups || []).push(function () {
      dung();
      document.removeEventListener("visibilitychange", onVisibility);
    });

    // Vuốt trên điện thoại
    let x0 = null;
    root.addEventListener("touchstart", function (e) {
      x0 = e.touches[0].clientX;
      dung();
    }, { passive: true });

    root.addEventListener("touchend", function (e) {
      if (x0 === null) return;
      const dx = e.changedTouches[0].clientX - x0;
      x0 = null;
      if (Math.abs(dx) > 40) den(i + (dx < 0 ? 1 : -1));
      chay();
    });

    den(0);
    chay();
  }
})();