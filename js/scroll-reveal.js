(function () {
  // Các phần tử sẽ có hiệu ứng, thêm bớt selector tùy ý
  const SELECTOR = [
    ".page-title",
    ".dm",
    ".the:not(.moi)",
    ".tc",
    ".nb a",
    ".tin article",
    ".lh",
    ".core-card",
    ".certification-card",
    ".market-card",
    ".vision-grid",
    ".mission-grid",
    ".product-details",
    ".news-card"
  ].join(",");

  const items = document.querySelectorAll(SELECTOR);
  if (!items.length) return;

  // Trình duyệt quá cũ hoặc người dùng giảm chuyển động: bỏ qua
  if (!("IntersectionObserver" in window) ||
      window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;

  // Cùng một hàng/lưới thì so le nhau 0.08s cho đẹp
  const dem = new Map();
  items.forEach((el) => {
    const i = dem.get(el.parentElement) || 0;
    el.style.setProperty("--delay", Math.min(i, 5) * 0.08 + "s");
    dem.set(el.parentElement, i + 1);
    el.classList.add("reveal");
  });

  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting) return;

      const el = entry.target;
      el.classList.add("is-visible");

      // Chạy xong thì gỡ class để hiệu ứng hover (transform) của thẻ vẫn hoạt động
      el.addEventListener("animationend", () => {
        el.classList.remove("reveal", "is-visible");
        el.style.removeProperty("--delay");
      }, { once: true });

      observer.unobserve(el); // chỉ chạy 1 lần
    });
  }, { threshold: 0.15 });

  items.forEach((el) => observer.observe(el));

  // Dọn observer khi router chuyển trang
  (window.__routerCleanups = window.__routerCleanups || []).push(function () {
    observer.disconnect();
  });
})();