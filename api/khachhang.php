<?php
/* =========================================================
   THÔNG BÁO KHÁCH HÀNG MỚI (chuông trên header quản trị)
   GET /api/khachhang.php
   Trả về số khách hàng đang ở trạng thái "Mới" và 5 thông
   tin mới nhất để hiển thị trong bảng thông báo.
   ========================================================= */

require __DIR__ . '/db.php';

require_admin();

$data = khachhang_thong_bao(5);

$items = array_map(function ($r) {
    return [
        'id' => (int)$r['contact_id'],
        'ma' => (string)$r['contact_code'],
        'ten' => $r['full_name'],
        'sdt' => $r['phone'],
        'noi_dung' => mb_substr((string)$r['message'], 0, 110),
        'created_at' => $r['created_at'],
    ];
}, $data['items']);

json_out([
    'soMoi' => $data['soMoi'],
    'items' => $items,
]);
