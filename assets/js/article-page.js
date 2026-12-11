(function () {
  const url = window.location.href;

  // Nút chia sẻ Facebook: gắn link của chính trang đang xem
  const fb = document.querySelector("[data-share-fb]");
  if (fb) {
    fb.href = "https://www.facebook.com/sharer/sharer.php?u=" + encodeURIComponent(url);
  }

  // Nút sao chép liên kết
  const btn = document.querySelector("[data-copy-link]");
  if (!btn) return;

  const nhanGoc = btn.textContent;

  function bao(text) {
    btn.textContent = text;
    setTimeout(() => { btn.textContent = nhanGoc; }, 1800);
  }

  // Dự phòng cho trình duyệt/chế độ không có clipboard (ví dụ mở file trực tiếp)
  function saoChepCu() {
    const t = document.createElement("textarea");
    t.value = url;
    t.style.position = "fixed";
    t.style.opacity = "0";
    document.body.appendChild(t);
    t.select();
    let ok = false;
    try { ok = document.execCommand("copy"); } catch (e) {}
    document.body.removeChild(t);
    return ok;
  }

  btn.addEventListener("click", function () {
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(url)
        .then(() => bao("Đã sao chép"))
        .catch(() => bao(saoChepCu() ? "Đã sao chép" : "Không sao chép được"));
    } else {
      bao(saoChepCu() ? "Đã sao chép" : "Không sao chép được");
    }
  });
})();