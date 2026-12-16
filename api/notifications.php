<?php
/* =========================================================
   THÔNG BÁO KHÁCH HÀNG MỚI (chuông trên header quản trị)
   GET /api/notifications.php
   Trả về số khách hàng đang ở trạng thái "Mới" và 5 thông
   tin mới nhất để hiển thị trong bảng thông báo.
   ========================================================= */

require_once __DIR__ . '/../lib/db.php';

require_admin();

$data = khachhang_thong_bao(5);

$items = array_map(function ($r) {
    return [
        'id' => (int)$r['id'],
        'ma' => db_ma_hien_thi('C', $r['id']),
        'ten' => $r['fullname'],
        'sdt' => $r['phone_number'],
        'noi_dung' => mb_substr(feedback_noi_dung($r), 0, 110),
        'created_at' => $r['created_at'],
    ];
}, $data['items']);

json_out([
    'soMoi' => $data['soMoi'],
    'items' => $items,
]);
