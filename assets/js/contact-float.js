(function () {
  /* ====== CHỈ SỬA PHẦN NÀY KHI ĐỔI THÔNG TIN ====== */
    const CONFIG = {
    phone:     "0938524622",
    phoneText: "0938 524 622",   // số hiển thị trong khung
    zalo:      "0938524622",
    email:     "hoangphuc666666@gmail.com"
  };
  /* ================================================ */

  // Tránh chèn 2 lần nếu lỡ nhúng trùng
  if (document.querySelector(".contact-float")) return;

  // Tự nạp CSS, đường dẫn tính theo vị trí của file JS này
  const cssUrl = new URL("../css/contact-float.css?v=3", document.currentScript.src).href;
  if (!document.querySelector('link[href="' + cssUrl + '"]')) {
    const link = document.createElement("link");
    link.rel = "stylesheet";
    link.href = cssUrl;
    document.head.appendChild(link);
  }

    const html = `
        <div class="contact-float">

        <div class="cf-item cf-item--phone">
            <a href="tel:${CONFIG.phone}" class="cf-btn cf-phone" aria-label="Gọi điện thoại">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
            </svg>
            </a>
            <span class="cf-tip"><small>Gọi ngay</small><strong>${CONFIG.phoneText}</strong></span>
        </div>

        <div class="cf-item cf-item--zalo">
            <a href="https://zalo.me/${CONFIG.zalo}" target="_blank" rel="noopener" class="cf-btn cf-zalo" aria-label="Chat Zalo">Zalo</a>
            <span class="cf-tip"><small>Chat Zalo</small><strong>Zalo</strong></span>
        </div>

        <div class="cf-item cf-item--mail">
            <a href="mailto:${CONFIG.email}" class="cf-btn cf-mail" aria-label="Gửi email">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <rect x="3" y="5" width="18" height="14" rx="2" fill="currentColor"/>
                <path d="M3.5 7.5 12 13.5l8.5-6" fill="none" stroke="#3a3b3f" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            </a>
            <span class="cf-tip"><small>Gửi email</small><strong>${CONFIG.email}</strong></span>
        </div>

    </div>`;

  document.body.insertAdjacentHTML("beforeend", html);
})();   