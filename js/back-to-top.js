(function () {
  // Tránh chèn 2 lần nếu lỡ nhúng trùng
  if (document.querySelector(".back-to-top")) return;

  // Tự nạp CSS, đường dẫn tính theo vị trí file JS này
  const cssUrl = new URL("../css/back-to-top.css", document.currentScript.src).href;
  if (!document.querySelector('link[href="' + cssUrl + '"]')) {
    const link = document.createElement("link");
    link.rel = "stylesheet";
    link.href = cssUrl;
    document.head.appendChild(link);
  }

  document.body.insertAdjacentHTML("beforeend", `
    <button type="button" class="back-to-top" aria-label="Lên đầu trang">
      <svg class="btt-ring" viewBox="0 0 48 48" aria-hidden="true">
        <circle class="btt-ring-bg"  cx="24" cy="24" r="21"/>
        <circle class="btt-ring-bar" cx="24" cy="24" r="21"/>
      </svg>
      <svg class="btt-arrow" viewBox="0 0 24 24" aria-hidden="true">
        <path d="M12 19V5M5 12l7-7 7 7"/>
      </svg>
    </button>`);

  const btn     = document.querySelector(".back-to-top");
  const ringBar = btn.querySelector(".btt-ring-bar");
  const C = 2 * Math.PI * 21;                 // chu vi vòng tròn (r = 21)

  ringBar.style.strokeDasharray = C;

  function capNhat() {
    const tong = document.documentElement.scrollHeight - window.innerHeight;
    const tiLe = tong > 0 ? Math.min(window.scrollY / tong, 1) : 0;

    ringBar.style.strokeDashoffset = C * (1 - tiLe);   // vòng đỏ đầy dần
    btn.classList.toggle("is-show", window.scrollY > 200);
  }

  window.addEventListener("scroll", capNhat, { passive: true });
  window.addEventListener("resize", capNhat);

  // Dọn listener khi router chuyển trang
  (window.__routerCleanups = window.__routerCleanups || []).push(function () {
    window.removeEventListener("scroll", capNhat);
    window.removeEventListener("resize", capNhat);
  });
  capNhat();

  btn.addEventListener("click", function () {
    window.scrollTo({ top: 0, behavior: "smooth" });
  });
})();