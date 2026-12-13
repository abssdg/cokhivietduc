<?php
require __DIR__ . '/db.php';

$pdo = db_pdo();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $item = fetch_product($pdo, strval($_GET['id']));
        if ($item === null) {
            json_out(['error' => 'Không tìm thấy sản phẩm.'], 404);
        }
        json_out($item);
    }
    json_out(all_products($pdo, isset($_GET['lite'])));
}

require_admin();

if ($method === 'POST') {
    $sp = normalize_product(body_json());
    if ($sp['ten'] === '') {
        json_out(['error' => 'Hãy nhập tên sản phẩm.'], 422);
    }
    if ($sp['id'] === '') {
        $sp['id'] = 'sp-' . substr(md5(uniqid((string)mt_rand(), true)), 0, 8);
    }
    if (fetch_product($pdo, $sp['id']) !== null) {
        json_out(['error' => 'Đã tồn tại sản phẩm với mã này.'], 409);
    }
    $orderRow = $pdo->query("SELECT COALESCE(MIN(sort_order), 0) - 1 AS o FROM products")->fetch();
    insert_product($pdo, $sp, (int)$orderRow['o']);
    json_out(['ok' => true, 'item' => fetch_product($pdo, $sp['id'])], 201);
}

if ($method === 'PUT') {
    $sp = normalize_product(body_json());
    if ($sp['id'] === '' || fetch_product($pdo, $sp['id']) === null) {
        json_out(['error' => 'Không tìm thấy sản phẩm để sửa.'], 404);
    }
    if ($sp['ten'] === '') {
        json_out(['error' => 'Hãy nhập tên sản phẩm.'], 422);
    }
    $stmt = $pdo->prepare(
        "UPDATE products SET ten = ?, gia = ?, anh = ?, anh_phu = ?, nhan = ?,
            danh_muc = ?, noi_bat = ?, mac_dinh = ?, mo_ta = ?, thong_so = ?, noi_dung = ?
         WHERE id = ?"
    );
    $stmt->execute([
        $sp['ten'], $sp['gia'], $sp['anh'],
        json_encode($sp['anhPhu'], JSON_UNESCAPED_UNICODE),
        $sp['nhan'], $sp['danhMuc'],
        $sp['noiBat'] ? 1 : 0, $sp['macDinh'] ? 1 : 0,
        $sp['moTa'],
        json_encode($sp['thongSo'], JSON_UNESCAPED_UNICODE),
        $sp['noiDung'], $sp['id'],
    ]);
    json_out(['ok' => true, 'item' => fetch_product($pdo, $sp['id'])]);
}

if ($method === 'DELETE') {
    $id = strval($_GET['id'] ?? '');
    if ($id === '') {
        $body = body_json();
        $id = strval($body['id'] ?? '');
    }
    if ($id === '') {
        json_out(['error' => 'Thiếu mã sản phẩm cần xóa.'], 422);
    }
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);
    json_out(['ok' => true]);
}

json_out(['error' => 'Phương thức không được hỗ trợ.'], 405);
