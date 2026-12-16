<?php
/* =========================================================
   DANH MỤC SẢN PHẨM (chỉnh sửa ở /admin/categories/)
   GET /api/categories.php -> { items: [{id, ten, sort_order}] }
   ========================================================= */

require_once __DIR__ . '/../lib/db.php';

$pdo = db_pdo();
$items = array_map(function ($r) {
    return [
        'id' => (int)$r['id'],
        'ten' => $r['name'],
        'slug' => $r['slug'],
        'anh' => db_url_anh($r['thumbnail']),
        'noiBat' => (bool)$r['is_featured'],
        'sort_order' => (int)$r['sort_order'],
    ];
}, lay_danh_muc($pdo));

json_out_public(['items' => $items]);
