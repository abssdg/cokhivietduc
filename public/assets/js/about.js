(function () {
  const desc = document.getElementById("introDesc");
  const btn  = document.getElementById("introToggle");

  if (!desc || !btn) {
    console.error("Không tìm thấy #introDesc hoặc #introToggle");
    return;
  }

  const text = btn.querySelector(".toggle-text");

  btn.addEventListener("click", function () {
    const opened = desc.classList.toggle("is-open");
    btn.setAttribute("aria-expanded", opened);
    text.textContent = opened ? "Thu gọn" : "Xem tất cả bài viết";
  });
})();