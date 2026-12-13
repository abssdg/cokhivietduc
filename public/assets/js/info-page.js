(function () {
  // Làm sáng mục đang xem trong mục lục khi cuộn trang
  const links = Array.from(document.querySelectorAll(".ip-toc a"));
  if (!links.length || !("IntersectionObserver" in window)) return;

  const map = new Map();
  links.forEach(function (a) {
    const sec = document.getElementById(a.getAttribute("href").slice(1));
    if (sec) map.set(sec, a);
  });

  function setActive(a) {
    links.forEach(l => l.classList.toggle("is-active", l === a));
  }

  const observer = new IntersectionObserver(function (entries) {
    entries.forEach(function (e) {
      if (e.isIntersecting) setActive(map.get(e.target));
    });
  }, {
    rootMargin: "-160px 0px -60% 0px"   // vùng "đang đọc" nằm gần phía trên màn hình
  });

  map.forEach((a, sec) => observer.observe(sec));

  // Dọn observer khi router chuyển trang
  (window.__routerCleanups = window.__routerCleanups || []).push(function () {
    observer.disconnect();
  });

  // Bấm vào mục thì sáng ngay, không đợi cuộn xong
  links.forEach(a => a.addEventListener("click", () => setActive(a)));

  // Lần đầu: sáng mục đầu tiên
  setActive(links[0]);
})();