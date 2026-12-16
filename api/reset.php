<?php
require_once __DIR__ . '/../lib/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['error' => 'Phương thức không được hỗ trợ.'], 405);
}

require_admin();
$pdo = db_pdo();
$seed = require __DIR__ . '/../database/seed.php';

$pdo->beginTransaction();
try {
    $pdo->exec("DELETE FROM Product"); // ảnh phụ (Galery) xoá theo khoá ngoại
    $pdo->exec("DELETE FROM articles");

    $order = 0;
    foreach ($seed['products'] as $spRaw) {
        $sp = normalize_product($spRaw);
        if ($sp['ten'] !== '') {
            insert_product($pdo, $sp, $order);
        }
        $order++;
    }

    $order = 0;
    foreach ($seed['articles'] as $bvRaw) {
        $bv = normalize_article($bvRaw);
        if ($bv['tieuDe'] !== '') {
            insert_article($pdo, $bv, $order);
        }
        $order++;
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    error_log('Khôi phục dữ liệu mẫu lỗi: ' . $e->getMessage());
    json_out(['error' => 'Không khôi phục được dữ liệu mẫu.'], 500);
}

json_out([
    'ok' => true,
    'sanPham' => all_products($pdo),
    'baiViet' => all_articles($pdo),
]);
