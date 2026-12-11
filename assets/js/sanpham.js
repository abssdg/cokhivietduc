(function () {
  const IMG = "../assets/images/chup-hut-khoi.png";
  const SO_LUONG = 30; // số sản phẩm mỗi lần bấm

  // Dữ liệu mẫu, thay bằng sản phẩm thật của bạn
  const mau = [
    { ten: "Cột cờ inox 304 hoàn thiện",     gia: "3.600.000đ" },
    { ten: "Bể tách mỡ gia đình inox",       gia: "1.850.000đ" },
    { ten: "Thùng rác inox đạp chân",        gia: "980.000đ" },
    { ten: "Bồn rửa chén inox 2 hộc",        gia: "2.450.000đ" },
    { ten: "Phễu thu sàn inox chống mùi",    gia: "320.000đ" },
    { ten: "Chụp hút khói inox công nghiệp", gia: "7.800.000đ" },
  ];

  const list = document.getElementById("spList");
  const nut  = document.getElementById("btnXemThem");
  let daThem = 0;

  if (!list || !nut) {
    console.error("Không tìm thấy #spList hoặc #btnXemThem");
    return;
  }

  nut.addEventListener("click", function (e) {
    e.preventDefault();

    let html = "";
    for (let i = 0; i < SO_LUONG; i++) {
      const sp = mau[(daThem + i) % mau.length];
      html += `
        <a href="chitietsp.html" class="the moi">
          <div class="anh"><img src="${IMG}" alt="${sp.ten}"></div>
          <div class="nd"><h3>${sp.ten}</h3><div class="gia">${sp.gia}</div></div>
        </a>`;
    }

    list.insertAdjacentHTML("beforeend", html);
    daThem += SO_LUONG;
  });
})();