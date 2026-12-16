<?php
// Chỉ dùng để include: mở thẳng file này trên trình duyệt thì báo 404
if (realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) { http_response_code(404); exit; }
// Dữ liệu mẫu khởi tạo (sinh từ SP_MAU/BV_MAU trong assets/js/site-data.js).
// Chỉ dùng khi tạo bảng lần đầu hoặc khôi phục dữ liệu mẫu trong admin.
return [
  "products" => [
    [
      "id" => "cot-co-304-hoan-thien",
      "ten" => "Cột cờ inox 304 hoàn thiện",
      "gia" => "3.600.000đ",
      "anh" => "../assets/images/chup-hut-khoi.png",
      "nhan" => "Bán chạy",
      "danhMuc" => "Cột cờ inox",
      "noiBat" => true,
      "moTa" => "Cột cờ inox 304 hoàn thiện, bề mặt sáng bóng, gia công và lắp đặt theo công trình.",
      "thongSo" => [],
      "noiDung" => ""
    ],
    [
      "id" => "cot-co-304-tru-lien",
      "ten" => "Cột cờ inox 304 trụ liền",
      "gia" => "5.200.000đ",
      "anh" => "../assets/images/chup-hut-khoi.png",
      "nhan" => "Bán chạy",
      "danhMuc" => "Cột cờ inox",
      "noiBat" => true,
      "moTa" => "Cột cờ inox 304 dạng trụ liền, cứng cáp, phù hợp trụ sở, trường học, khu đô thị.",
      "thongSo" => [],
      "noiDung" => ""
    ],
    [
      "id" => "be-tach-mo-gia-dinh",
      "ten" => "Bể tách mỡ gia đình inox",
      "gia" => "1.850.000đ",
      "anh" => "../assets/images/chup-hut-khoi.png",
      "nhan" => "Mới",
      "danhMuc" => "Bể tách mỡ",
      "noiBat" => true,
      "moTa" => "Bể tách mỡ gia đình bằng inox, tách dầu mỡ trước khi nước thải ra hệ thống chung.",
      "thongSo" => [],
      "noiDung" => ""
    ],
    [
      "id" => "thung-rac-dap-chan",
      "ten" => "Thùng rác inox đạp chân",
      "gia" => "980.000đ",
      "anh" => "../assets/images/chup-hut-khoi.png",
      "nhan" => "Bán chạy",
      "danhMuc" => "Thùng rác inox",
      "noiBat" => true,
      "moTa" => "Thùng rác inox đạp chân tiện dụng cho nhà bếp, văn phòng, nơi công cộng.",
      "thongSo" => [],
      "noiDung" => ""
    ],
    [
      "id" => "bon-rua-2-hoc",
      "ten" => "Bồn rửa chén inox 2 hộc",
      "gia" => "2.450.000đ",
      "anh" => "../assets/images/chup-hut-khoi.png",
      "nhan" => "",
      "danhMuc" => "Bồn rửa inox",
      "noiBat" => true,
      "moTa" => "Bồn rửa chén inox 2 hộc, dễ vệ sinh, phù hợp gian bếp gia đình và nhà hàng.",
      "thongSo" => [],
      "noiDung" => ""
    ],
    [
      "id" => "pheu-thu-san",
      "ten" => "Phễu thu sàn inox chống mùi",
      "gia" => "320.000đ",
      "anh" => "../assets/images/chup-hut-khoi.png",
      "nhan" => "",
      "danhMuc" => "Phễu thu sàn",
      "noiBat" => true,
      "moTa" => "Phễu thu sàn inox chống mùi, thoát nước nhanh, hạn chế bốc mùi từ cống.",
      "thongSo" => [],
      "noiDung" => ""
    ],
    [
      "id" => "chup-hut-khoi-cong-nghiep",
      "ten" => "Chụp hút khói inox công nghiệp",
      "gia" => "7.800.000đ",
      "anh" => "../assets/images/chup-hut-khoi.png",
      "nhan" => "",
      "danhMuc" => "Chụp hút khói",
      "noiBat" => true,
      "moTa" => "Chụp hút khói inox cho bếp công nghiệp, nhà hàng, hạn chế khói ám vào không gian.",
      "thongSo" => [],
      "noiDung" => ""
    ],
    [
      "id" => "ban-inox-2-tang",
      "ten" => "Bàn inox 2 tầng nhà bếp",
      "gia" => "3.100.000đ",
      "anh" => "../assets/images/chup-hut-khoi.png",
      "nhan" => "",
      "danhMuc" => "Bàn inox",
      "noiBat" => true,
      "moTa" => "Bàn inox 2 tầng nhà bếp, mặt bàn và kệ dưới tiện để đồ, dễ lau chùi.",
      "thongSo" => [],
      "noiDung" => ""
    ],
    [
      "id" => "cot-co-6m-ngoai-troi",
      "ten" => "Cột cờ inox ngoài trời cao 6m Cơ Khí Việt Đức Hiện Đại",
      "gia" => "300.000 đ",
      "anh" => "../assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc-chitiet-06.webp",
      "nhan" => "",
      "danhMuc" => "Cột cờ inox",
      "noiBat" => false,
      "macDinh" => true,
      "anhPhu" => [
        "../assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc-chitiet-02.png",
        "../assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc-chitiet-03.png",
        "../assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc-chitiet-04.png",
        "../assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc-chitiet-05.png",
        "../assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc.png"
      ],
      "moTa" => "Cột cờ inox ngoài trời cao 6m của Cơ Khí Việt Đức được sản xuất trên dây chuyền công nghệ hiện đại, bề mặt inox xử lý sáng bóng (Mirror) hoặc bóng mờ (Hairline) sang trọng.",
      "thongSo" => [
        "Chất liệu: Inox 304 cao cấp (hoặc Inox 201 theo yêu cầu).",
        "Chiều cao tiêu chuẩn: 6 mét (Đường kính ống 60mm - 69mm - 63mm).",
        "Độ dày inox: 1.5mm – 2.0mm.",
        "Phụ kiện đi kèm: Puli áp inox, dây cáp inox 304 chống đứt, quả cầu inox đỉnh cột, đế mặt bích và bulong móng.",
        "Tính năng nổi bật: Cờ bay xoay 360 độ tự do theo hướng gió.",
        "Bảo hành: 24 tháng cho thân cột, 12 tháng cho phụ kiện."
      ],
      "noiDung" => "Cột cờ inox ngoài trời cao 6m của Cơ Khí Việt Đức được sản xuất trên dây chuyền công nghệ hiện đại, bề mặt inox sáng bóng (Mirror) hoặc bóng mờ (Hairline) sang trọng. Sản phẩm thích hợp để lắp đặt tại các công trình, khu đô thị, sân vận động, đảm bảo độ bền cao trước các điều kiện thời tiết khắc nghiệt.\n\n## Giới thiệu chi tiết\nCột cờ inox ngoài trời cao 6m được gia công từ inox 304 cao cấp, bề mặt sáng bóng (Mirror) hoặc bóng mờ (Hairline), phù hợp lắp đặt tại trụ sở, trường học, khu đô thị và sân vận động.\n\n## Ưu điểm nổi bật\nChống gỉ tốt, bền bỉ trước nắng mưa và thời tiết khắc nghiệt. Cờ bay xoay 360 độ tự do theo hướng gió nhờ puli và dây cáp inox. Mối hàn đều, đánh bóng kỹ, ít xuống màu theo thời gian. Gia công theo chiều cao và đường kính theo yêu cầu công trình.\n\n## Lắp đặt và bảo quản\nLàm đế bê tông và hố móng đúng kỹ thuật trước khi lắp để cột đứng vững. Lau bề mặt định kỳ bằng khăn mềm, tránh dùng chất tẩy chứa clo hoặc miếng cọ thép."
    ]
  ],
  "articles" => [
    [
      "id" => "bi-quyet-chon-cot-co",
      "tieuDe" => "Bí quyết chọn cột cờ inox bền đẹp",
      "chuyenMuc" => "Kiến thức cột cờ inox",
      "ngay" => "2026-05-12",
      "anh" => "../assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc-chitiet.png",
      "tomTat" => "Mô tả ngắn nội dung bài viết.",
      "tags" => [
        "Cột cờ inox",
        "Inox 304",
        "Kinh nghiệm chọn mua"
      ],
      "macDinh" => true,
      "noiDung" => "Cột cờ đặt trước trụ sở, trường học hay khu đô thị phải chịu nắng mưa quanh năm. Chọn đúng vật liệu và thông số ngay từ đầu giúp cột bền hơn, đẹp hơn và tiết kiệm chi phí bảo trì về sau.\n\n## 1. Chọn đúng loại inox\nVới cột cờ đặt ngoài trời, inox 304 là lựa chọn phù hợp nhất nhờ khả năng chống gỉ tốt, ít bị ố vàng khi gặp mưa và hơi ẩm. Inox 201 có giá thấp hơn, thích hợp với vị trí có mái che hoặc ngân sách hạn chế, nhưng dễ xuống màu nếu đặt lâu ngoài trời.\n\n## 2. Chiều cao và đường kính phù hợp công trình\nChiều cao cột nên tương xứng với tòa nhà và khoảng không phía trước. Cột 6m là kích thước phổ biến cho nhà văn hóa, trường học, công ty. Công trình lớn như khu đô thị, sân vận động thường dùng cột cao hơn với đường kính ống lớn hơn để đảm bảo vững chắc.\n\n## 3. Độ dày ống và chất lượng mối hàn\nĐộ dày inox quyết định độ cứng của cột khi gặp gió lớn. Ống quá mỏng dễ rung lắc, móp méo. Với cột 6m, nên chọn độ dày từ 1.5mm đến 2.0mm. Mối hàn cần đều, kín và được đánh bóng, vì đây là vị trí dễ bị ố gỉ đầu tiên nếu làm không kỹ.\n\n## 4. Chọn bề mặt hoàn thiện\nBóng gương (Mirror): sáng bóng, sang trọng, phản chiếu tốt, phù hợp công trình cần điểm nhấn. Xước mờ (Hairline): bề mặt mờ nhẹ, ít lộ vết vân tay và vết xước nhỏ, dễ vệ sinh.\n\n## 5. Phụ kiện đi kèm\nMột bộ cột cờ hoàn chỉnh cần có puli, dây cáp inox chống đứt, quả cầu đỉnh cột, đế mặt bích và bulong móng. Phụ kiện chất lượng giúp cờ kéo lên/xuống trơn tru và cờ bay xoay tự do theo hướng gió.\n\n## 6. Móng và thi công đúng kỹ thuật\nDù cột tốt đến đâu, móng không đạt chuẩn vẫn có thể nghiêng hoặc lung lay theo thời gian. Hố móng cần đúng kích thước, bê tông đủ mác và bulong móng được định vị chính xác trước khi đổ.\n\n## Kết luận\nChọn cột cờ inox bền đẹp là chọn đúng vật liệu, thông số, phụ kiện và đơn vị thi công uy tín. Nếu cần tư vấn theo từng công trình, hãy liên hệ để được khảo sát và báo giá miễn phí."
    ],
    [
      "id" => "be-tach-mo-hoat-dong",
      "tieuDe" => "Bể tách mỡ hoạt động như thế nào?",
      "chuyenMuc" => "Kiến thức bể tách mỡ",
      "ngay" => "2026-05-08",
      "anh" => "../assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc-chitiet.png",
      "tomTat" => "Mô tả ngắn nội dung bài viết.",
      "tags" => [
        "Bể tách mỡ"
      ],
      "noiDung" => "Bể tách mỡ giữ lại dầu mỡ từ nước thải nhà bếp trước khi nước đi vào hệ thống thoát chung, giúp hạn chế nghẹt đường ống và giảm ô nhiễm.\n\n## Nguyên lý hoạt động\nNước thải chảy vào bể, dầu mỡ nhẹ hơn nước nên nổi lên trên, cặn nặng chìm xuống đáy, nước đã tách mỡ chảy ra ngoài qua cửa thoát. Phần dầu mỡ nổi được vớt định kỳ.\n\n## Bảo dưỡng định kỳ\nVớt mỡ nổi và vệ sinh bể theo định kỳ để bể hoạt động hiệu quả, tránh mùi hôi và tắc nghẽn.\n\n## Liên hệ tư vấn\nCơ Khí Việt Đức gia công bể tách mỡ inox theo kích thước từng công trình. Liên hệ để được tư vấn và báo giá."
    ],
    [
      "id" => "gia-cong-theo-yeu-cau",
      "tieuDe" => "Gia công inox theo yêu cầu: quy trình",
      "chuyenMuc" => "Gia công inox",
      "ngay" => "2026-05-01",
      "anh" => "../assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc-chitiet.png",
      "tomTat" => "Mô tả ngắn nội dung bài viết.",
      "tags" => [
        "Gia công inox"
      ],
      "noiDung" => "Gia công inox theo yêu cầu bắt đầu từ việc tiếp nhận bản vẽ hoặc mẫu thực tế, thống nhất vật liệu, kích thước và bề mặt hoàn thiện cùng khách hàng.\n\n## Quy trình thực hiện\nLên bản vẽ kỹ thuật, cắt phôi, gia công hàn, đánh bóng hoàn thiện, kiểm tra kích thước và bàn giao đúng tiến độ.\n\n## Lợi ích khi gia công theo yêu cầu\nSản phẩm vừa khít không gian thực tế, đúng công năng sử dụng và tối ưu chi phí vật liệu.\n\n## Hãy liên hệ\nGửi thông tin sản phẩm cần gia công để được báo giá nhanh và tư vấn phương án phù hợp."
    ]
  ],
];
