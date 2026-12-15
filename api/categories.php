<?php
/* =========================================================
   DANH MỤC SẢN PHẨM (chỉnh sửa ở /admin/categories/)
   GET /api/categories.php -> { items: [{id, ten, sort_order}] }
   ========================================================= */

require __DIR__ . '/db.php';

$pdo = db_pdo();
$items = array_map(function ($r) {
    return [
        'id' => (int)$r['product_category_id'],
        'ten' => $r['name'],
        'slug' => $r['slug'],
        'anh' => db_url_anh($r['image_url']),
        'noiBat' => (bool)$r['is_featured'],
        'sort_order' => (int)$r['sort_order'],
    ];
}, lay_danh_muc($pdo));

json_out_public(['items' => $items]);
