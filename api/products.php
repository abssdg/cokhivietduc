<?php
require __DIR__ . '/db.php';

$pdo = db_pdo();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $item = fetch_product($pdo, tham_so($_GET, 'id'));
        if ($item === null) {
            json_out(['error' => 'Không tìm thấy sản phẩm.'], 404);
        }
        json_out_public($item);
    }
    json_out_public(all_products($pdo, isset($_GET['lite'])));
}

require_admin();

/* Giá lưu số nguyên: chỉ nhận số (vd 3.600.000 đ), để trống hoặc "Liên hệ" */
function kiem_tra_gia(array $sp)
{
    foreach (['gia' => 'Giá bán', 'giaCu' => 'Giá cũ'] as $truong => $nhan) {
        $g = trim((string)($sp[$truong] ?? ''));
        if ($g !== '' && mb_strtolower($g) !== 'liên hệ' && db_gia_so($g) === null) {
            json_out(['error' => "$nhan phải là số tiền, ví dụ 3.600.000 đ (hoặc để trống / \"Liên hệ\")."], 422);
        }
    }
}

if ($method === 'POST') {
    // Khoá chính do DB tự cấp (AUTO_INCREMENT); client chỉ gửi slug gợi ý.
    $sp = normalize_product(body_json());
    if ($sp['ten'] === '') {
        json_out(['error' => 'Hãy nhập tên sản phẩm.'], 422);
    }
    kiem_tra_gia($sp);
    $orderRow = $pdo->query("SELECT COALESCE(MIN(sort_order), 0) - 1 AS o FROM products")->fetch();
    $idMoi = insert_product($pdo, $sp, (int)$orderRow['o']);
    json_out(['ok' => true, 'item' => fetch_product_pk($pdo, $idMoi)], 201);
}

if ($method === 'PUT') {
    $sp = normalize_product(body_json());
    $khoa = $sp['id'] > 0 ? (string)$sp['id'] : $sp['slug'];
    $cu = $khoa !== '' ? fetch_product($pdo, $khoa, true) : null;
    if ($cu === null) {
        json_out(['error' => 'Không tìm thấy sản phẩm để sửa.'], 404);
    }
    if ($sp['ten'] === '') {
        json_out(['error' => 'Hãy nhập tên sản phẩm.'], 422);
    }
    kiem_tra_gia($sp);
    $stmt = $pdo->prepare(
        "UPDATE products SET name = ?, price = ?, old_price = ?, image_url = ?, gallery_images = ?, labels = ?,
            product_category_id = ?, is_featured = ?, is_default = ?, short_description = ?, specifications = ?,
            description = ?
         WHERE product_id = ?"
    );
    $stmt->execute([
        $sp['ten'], db_gia_so($sp['gia']), db_gia_so($sp['giaCu'] ?? ''), $sp['anh'],
        json_encode($sp['anhPhu'], JSON_UNESCAPED_UNICODE),
        $sp['nhan'], db_id_danh_muc_sp($pdo, $sp['danhMuc']),
        $sp['noiBat'] ? 1 : 0, $sp['macDinh'] ? 1 : 0,
        $sp['moTa'],
        json_encode($sp['thongSo'], JSON_UNESCAPED_UNICODE),
        $sp['noiDung'], $cu['id'],
    ]);
    json_out(['ok' => true, 'item' => fetch_product_pk($pdo, $cu['id'])]);
}

if ($method === 'DELETE') {
    $key = tham_so($_GET, 'id');
    if ($key === '') {
        $body = body_json();
        $key = strval($body['id'] ?? $body['slug'] ?? '');
    }
    if ($key === '') {
        json_out(['error' => 'Thiếu mã sản phẩm cần xóa.'], 422);
    }
    $cu = fetch_product($pdo, $key, true);
    if ($cu !== null) {
        $stmt = $pdo->prepare("DELETE FROM products WHERE product_id = ?");
        $stmt->execute([$cu['id']]);
    }
    json_out(['ok' => true]);
}

json_out(['error' => 'Phương thức không được hỗ trợ.'], 405);
