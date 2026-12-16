<?php
require_once __DIR__ . '/../lib/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['error' => 'Phương thức không được hỗ trợ.'], 405);
}

require_admin();
$pdo = db_pdo();
$data = body_json();

if (!isset($data['sanPham']) || !is_array($data['sanPham']) ||
    !isset($data['baiViet']) || !is_array($data['baiViet'])) {
    json_out(['error' => 'File không đúng định dạng (cần sanPham + baiViet).'], 422);
}

$pdo->beginTransaction();
try {
    $pdo->exec("DELETE FROM Product"); // ảnh phụ (Galery) xoá theo khoá ngoại
    $pdo->exec("DELETE FROM articles");

    $order = 0;
    foreach ($data['sanPham'] as $raw) {
        $sp = normalize_product(is_array($raw) ? $raw : []);
        if ($sp['ten'] !== '') {
            insert_product($pdo, $sp, $order);
        }
        $order++;
    }

    $order = 0;
    foreach ($data['baiViet'] as $raw) {
        $bv = normalize_article(is_array($raw) ? $raw : []);
        if ($bv['tieuDe'] !== '') {
            insert_article($pdo, $bv, $order);
        }
        $order++;
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    error_log('Nhập dữ liệu lỗi: ' . $e->getMessage());
    json_out(['error' => 'Không nhập được dữ liệu vào MySQL.'], 500);
}

json_out([
    'ok' => true,
    'sanPham' => all_products($pdo),
    'baiViet' => all_articles($pdo),
]);
