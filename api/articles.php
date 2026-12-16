<?php
require_once __DIR__ . '/../lib/db.php';

$pdo = db_pdo();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $item = fetch_article($pdo, tham_so($_GET, 'id'));
        if ($item === null) {
            json_out(['error' => 'Không tìm thấy bài viết.'], 404);
        }
        json_out_public($item);
    }
    json_out_public(all_articles($pdo, isset($_GET['lite'])));
}

require_admin();

if ($method === 'POST') {
    // Khoá chính do DB tự cấp (AUTO_INCREMENT); client chỉ gửi slug gợi ý.
    $bv = normalize_article(body_json());
    if ($bv['tieuDe'] === '') {
        json_out(['error' => 'Hãy nhập tiêu đề bài viết.'], 422);
    }
    $idMoi = insert_article($pdo, $bv);
    json_out(['ok' => true, 'item' => fetch_article_pk($pdo, $idMoi)], 201);
}

if ($method === 'PUT') {
    $bv = normalize_article(body_json());
    $khoa = $bv['id'] > 0 ? (string)$bv['id'] : $bv['slug'];
    $cu = $khoa !== '' ? fetch_article($pdo, $khoa, true) : null;
    if ($cu === null) {
        json_out(['error' => 'Không tìm thấy bài viết để sửa.'], 404);
    }
    if ($bv['tieuDe'] === '') {
        json_out(['error' => 'Hãy nhập tiêu đề bài viết.'], 422);
    }
    $stmt = $pdo->prepare(
        "UPDATE articles SET title = ?, published_date = ?, image_url = ?,
            summary = ?, is_featured = ?, content = ?
         WHERE article_id = ?"
    );
    $stmt->execute([
        $bv['tieuDe'],
        $bv['ngay'] !== '' ? $bv['ngay'] : null,
        $bv['anh'], $bv['tomTat'],
        !empty($bv['noiBat']) ? 1 : 0,
        $bv['noiDung'], $cu['id'],
    ]);
    json_out(['ok' => true, 'item' => fetch_article_pk($pdo, $cu['id'])]);
}

if ($method === 'DELETE') {
    $key = tham_so($_GET, 'id');
    if ($key === '') {
        $body = body_json();
        $key = strval($body['id'] ?? $body['slug'] ?? '');
    }
    if ($key === '') {
        json_out(['error' => 'Thiếu mã bài viết cần xóa.'], 422);
    }
    $cu = fetch_article($pdo, $key, true);
    if ($cu !== null) {
        $stmt = $pdo->prepare("DELETE FROM articles WHERE article_id = ?");
        $stmt->execute([$cu['id']]);
    }
    json_out(['ok' => true]);
}

json_out(['error' => 'Phương thức không được hỗ trợ.'], 405);
