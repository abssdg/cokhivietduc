<?php
require __DIR__ . '/db.php';

$pdo = db_pdo();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $item = fetch_article($pdo, strval($_GET['id']));
        if ($item === null) {
            json_out(['error' => 'Không tìm thấy bài viết.'], 404);
        }
        json_out($item);
    }
    json_out(all_articles($pdo, isset($_GET['lite'])));
}

require_admin();

if ($method === 'POST') {
    $bv = normalize_article(body_json());
    if ($bv['tieuDe'] === '') {
        json_out(['error' => 'Hãy nhập tiêu đề bài viết.'], 422);
    }
    if ($bv['id'] === '') {
        $bv['id'] = 'bai-' . substr(md5(uniqid((string)mt_rand(), true)), 0, 8);
    }
    if (fetch_article($pdo, $bv['id']) !== null) {
        json_out(['error' => 'Đã tồn tại bài viết với mã này.'], 409);
    }
    $orderRow = $pdo->query("SELECT COALESCE(MIN(sort_order), 0) - 1 AS o FROM articles")->fetch();
    insert_article($pdo, $bv, (int)$orderRow['o']);
    json_out(['ok' => true, 'item' => fetch_article($pdo, $bv['id'])], 201);
}

if ($method === 'PUT') {
    $bv = normalize_article(body_json());
    if ($bv['id'] === '' || fetch_article($pdo, $bv['id']) === null) {
        json_out(['error' => 'Không tìm thấy bài viết để sửa.'], 404);
    }
    if ($bv['tieuDe'] === '') {
        json_out(['error' => 'Hãy nhập tiêu đề bài viết.'], 422);
    }
    $stmt = $pdo->prepare(
        "UPDATE articles SET tieu_de = ?, chuyen_muc = ?, ngay = ?, anh = ?,
            tom_tat = ?, tags = ?, mac_dinh = ?, noi_dung = ?
         WHERE id = ?"
    );
    $stmt->execute([
        $bv['tieuDe'], $bv['chuyenMuc'],
        $bv['ngay'] !== '' ? $bv['ngay'] : null,
        $bv['anh'], $bv['tomTat'],
        json_encode($bv['tags'], JSON_UNESCAPED_UNICODE),
        $bv['macDinh'] ? 1 : 0,
        $bv['noiDung'], $bv['id'],
    ]);
    json_out(['ok' => true, 'item' => fetch_article($pdo, $bv['id'])]);
}

if ($method === 'DELETE') {
    $id = strval($_GET['id'] ?? '');
    if ($id === '') {
        $body = body_json();
        $id = strval($body['id'] ?? '');
    }
    if ($id === '') {
        json_out(['error' => 'Thiếu mã bài viết cần xóa.'], 422);
    }
    $stmt = $pdo->prepare("DELETE FROM articles WHERE id = ?");
    $stmt->execute([$id]);
    json_out(['ok' => true]);
}

json_out(['error' => 'Phương thức không được hỗ trợ.'], 405);
