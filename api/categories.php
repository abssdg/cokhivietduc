<?php
/* =========================================================
   DANH MỤC SẢN PHẨM (chỉnh sửa ở /admin/categories/)
   GET /api/categories.php -> { items: [{id, ten, sort_order}] }
   ========================================================= */

require __DIR__ . '/db.php';

$pdo = db_pdo();
$items = array_map(function ($r) {
    return [
        'id' => (int)$r['id'],
        'ten' => $r['ten'],
        'anh' => (string)($r['anh'] ?? ''),
        'noiBat' => (bool)($r['noi_bat'] ?? 0),
        'sort_order' => (int)$r['sort_order'],
    ];
}, lay_danh_muc($pdo));

json_out_public(['items' => $items]);
