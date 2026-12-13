(function () {
  const box    = document.querySelector(".product-extra-image");
  if (!box) return;

  const toggle = box.querySelector(".more-toggle");
  const text   = box.querySelector(".more-text");
  if (!toggle || !text) return;

  const NHAN_MO  = text.textContent.trim();   // "Xem thêm bài viết"
  const NHAN_DONG = "Thu gọn";

  // Mở xong thì bỏ giới hạn chiều cao để nội dung không bị cắt khi đổi cỡ màn hình
  box.addEventListener("transitionend", function (e) {
    if (e.target === box && e.propertyName === "max-height" && box.classList.contains("is-open")) {
      box.style.maxHeight = "none";
    }
  });

  toggle.addEventListener("click", function (e) {
    e.preventDefault();
    const mo = !box.classList.contains("is-open");

    if (mo) {
      box.classList.add("is-open");
      box.style.maxHeight = box.scrollHeight + "px";   // nở ra đúng bằng nội dung
    } else {
      box.style.maxHeight = box.scrollHeight + "px";   // chốt chiều cao hiện tại
      void box.offsetHeight;                           // ép trình duyệt tính lại để có hiệu ứng
      box.classList.remove("is-open");
      box.style.maxHeight = "";                        // về chiều cao thu gọn trong CSS

      // Nếu đầu khung đã cuộn khuất khỏi màn hình thì kéo về
      if (box.getBoundingClientRect().top < 0) {
        box.scrollIntoView({ behavior: "smooth", block: "start" });
      }
    }

    toggle.setAttribute("aria-expanded", mo);
    text.textContent = mo ? NHAN_DONG : NHAN_MO;
  });
})();

(function () {
  const head = document.getElementById("detailToggle");
  const body = document.getElementById("detailBody");
  if (!head || !body) return;

  function toggle() {
    const dong = body.classList.toggle("is-collapsed");
    head.setAttribute("aria-expanded", !dong);

    // Thu gọn mà thanh tiêu đề đã cuộn khuất phía trên thì kéo về
    if (dong && head.getBoundingClientRect().top < 0) {
      head.scrollIntoView({ behavior: "smooth", block: "start" });
    }
  }

  head.addEventListener("click", toggle);

  // Dùng bàn phím: Enter hoặc Space
  head.addEventListener("keydown", function (e) {
    if (e.key === "Enter" || e.key === " ") {
      e.preventDefault();
      toggle();
    }
  });
})();