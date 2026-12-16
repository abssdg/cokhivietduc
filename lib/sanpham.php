<?php
/* Sản phẩm, danh mục, ảnh phụ */
// Chỉ dùng để include: mở thẳng file này trên trình duyệt thì báo 404
if (realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) { http_response_code(404); exit; }

/* Câu SELECT sản phẩm / bài viết kèm tên danh mục */
const SQL_SAN_PHAM = "SELECT p.*, c.name AS category_name
FROM Product p
JOIN Category c ON c.id = p.category_id";

/* Danh sách danh mục sản phẩm từ DB (đã sắp xếp theo sort_order).
   is_featured = 1 nếu danh mục được chọn vào mục
   "Dòng sản phẩm nổi bật" ở trang chủ. */
function lay_danh_muc(PDO $pdo)
{
    return $pdo->query(
        "SELECT id, name, slug, thumbnail, is_featured, sort_order
        FROM Category ORDER BY sort_order ASC, id ASC"
    )->fetchAll();
}

/* id danh mục sản phẩm theo tên; chưa có thì tạo (vd khi nhập dữ liệu
   từ file JSON có danh mục mới). Tên rỗng -> "Sản phẩm khác". */
function db_id_danh_muc_sp(PDO $pdo, $ten)
{
    $ten = trim((string)$ten);
    if ($ten === '') {
        $ten = 'Sản phẩm khác';
    }
    $stmt = $pdo->prepare("SELECT id FROM Category WHERE name = ?");
    $stmt->execute([$ten]);
    $id = $stmt->fetchColumn();
    if ($id) {
        return (int)$id;
    }
    $max = (int)$pdo->query("SELECT COALESCE(MAX(sort_order), 0) FROM Category")->fetchColumn();
    $pdo->prepare("INSERT INTO Category (name, slug, sort_order) VALUES (?, ?, ?)")
    ->execute([$ten, db_slug_rieng($pdo, 'Category', 'id', $ten), $max + 10]);
    return (int)$pdo->lastInsertId();
}

/* Chuẩn hoá dữ liệu đầu vào giống chuanHoaSP/chuanHoaBV phía JS */
function normalize_product($data)
{
    $ts = $data['thongSo'] ?? [];
    if (is_string($ts)) {
        $ts = array_values(array_filter(array_map('trim', explode("\n", $ts)), function ($x) {
            return $x !== '';
        }));
    }
    if (!is_array($ts)) {
        $ts = [];
    }
    $anhPhu = (isset($data['anhPhu']) && is_array($data['anhPhu']))
        ? array_map('strval', $data['anhPhu']) : [];

    return [
        'id' => (isset($data['id']) && is_numeric($data['id'])) ? (int)$data['id'] : 0,
        'slug' => strval($data['slug'] ?? (isset($data['id']) && !is_numeric($data['id']) ? $data['id'] : '')),
        'ten' => trim(strval($data['ten'] ?? '')),
        'gia' => strval($data['gia'] ?? ''),
        'giaCu' => strval($data['giaCu'] ?? ''),
        // Ảnh dán dạng base64 được lưu thành file, DB chỉ giữ đường dẫn
        // DB chỉ lưu tên file ảnh (ảnh nằm trong uploads/)
        'anh' => db_ten_anh(strval($data['anh'] ?? '../assets/images/chup-hut-khoi.png'), strval($data['ten'] ??
        'san-pham')),
        'anhPhu' => array_values(array_filter(array_map(function ($a) use ($data) {
            return db_ten_anh($a, strval($data['ten'] ?? 'san-pham'));
        }, $anhPhu), 'strlen')),
        // Nhãn lưu dạng mã của cột SET: best_seller, new
        'nhan' => db_chuan_hoa_nhan($data['nhan'] ?? ''),
        'danhMuc' => strval($data['danhMuc'] ?? 'Sản phẩm khác'),
        'noiBat' => !empty($data['noiBat']),
        'macDinh' => !empty($data['macDinh']),
        'moTa' => loc_html(strval($data['moTa'] ?? '')),
        'thongSo' => array_map('strval', $ts),
        'noiDung' => loc_html(strval($data['noiDung'] ?? '')),
    ];
}

/* Ảnh phụ (bảng Galery) của nhiều sản phẩm: [product_id => [tên file...]] */
function db_anh_phu(PDO $pdo, ?array $ids = null)
{
    $sql = "SELECT product_id, thumbnail FROM Galery";
    if ($ids !== null) {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) {
            return [];
        }
        $sql .= " WHERE product_id IN (" . implode(',', array_fill(0, count($ids), '?')) . ")";
    }
    $stmt = $pdo->prepare($sql . " ORDER BY product_id, sort_order, id");
    $stmt->execute($ids ?? []);
    $ra = [];
    foreach ($stmt->fetchAll() as $r) {
        $ra[(int)$r['product_id']][] = $r['thumbnail'];
    }
    return $ra;
}

/* Ghi lại toàn bộ ảnh phụ của một sản phẩm theo đúng thứ tự */
function db_luu_anh_phu(PDO $pdo, $productId, array $dsAnh)
{
    $pdo->prepare("DELETE FROM Galery WHERE product_id = ?")->execute([(int)$productId]);
    $them = $pdo->prepare("INSERT INTO Galery (product_id, thumbnail, sort_order) VALUES (?, ?, ?)");
    foreach (array_values($dsAnh) as $i => $anh) {
        $them->execute([(int)$productId, (string)$anh, $i]);
    }
}

function product_to_array($row, array $anhPhu = [])
{
    $thongSo = json_decode($row['specifications'] ?: '[]', true);
    [$giaBan, $giaCu] = db_gia_hien_thi($row['price'], $row['discount']);
    return [
        'id' => (int)$row['id'],
        'ma' => (string)$row['code'],
        'slug' => $row['slug'],
        'ten' => $row['name'],
        // Giá lưu số đồng; hiển thị "10.000 đ", NULL = "Liên hệ"
        'gia' => $giaBan === null ? 'Liên hệ' : db_dinh_dang_gia($giaBan),
        'giaSo' => $giaBan,
        'giaCu' => $giaCu === null ? '' : db_dinh_dang_gia($giaCu),
        'anh' => db_url_anh($row['thumbnail']),
        'anhPhu' => array_map('db_url_anh', $anhPhu),
        'nhan' => db_nhan_hien_thi($row['labels']),
        'danhMuc' => $row['category_name'],
        'noiBat' => (bool)$row['is_featured'],
        'macDinh' => (bool)$row['is_default'],
        'createdAt' => $row['created_at'],
        'updatedAt' => $row['updated_at'],
        'moTa' => $row['short_description'],
        'thongSo' => is_array($thongSo) ? $thongSo : [],
        'noiDung' => $row['description'],
    ];
}

function insert_product(PDO $pdo, $sp, $order)
{
    $slug = db_unique_slug($pdo, 'Product', ($sp['slug'] ?? '') !== '' ? $sp['slug'] : $sp['ten']);
    [$gia, $giam] = db_gia_luu(db_gia_so($sp['gia']), db_gia_so($sp['giaCu'] ?? ''));
    $stmt = $pdo->prepare(
        "INSERT INTO Product
        (category_id, slug, name, price, discount, thumbnail, labels,
             is_featured, is_default, short_description, specifications, description, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        db_id_danh_muc_sp($pdo, $sp['danhMuc']), $slug, $sp['ten'],
        $gia, $giam, $sp['anh'],
        $sp['nhan'],
        $sp['noiBat'] ? 1 : 0, $sp['macDinh'] ? 1 : 0,
        $sp['moTa'],
        json_encode($sp['thongSo'], JSON_UNESCAPED_UNICODE),
        $sp['noiDung'], $order,
    ]);
    $id = (int)$pdo->lastInsertId();
    db_gan_ma($pdo, 'Product', 'code', 'id', 'P', $id);
    db_luu_anh_phu($pdo, $id, $sp['anhPhu']);
    return $id;
}

/* Tìm theo khoá chính số (dùng cho thao tác ghi sau khi thêm/sửa).
   fetch_product/fetch_article bên dưới nhận cả id số lẫn slug
   (slug được ưu tiên để URL chi tiết cũ không bao giờ đổi nghĩa);
   $uuTienKhoaChinh=true thì số được hiểu là khoá chính trước. */
function fetch_product_pk(PDO $pdo, $id)
{
    $stmt = $pdo->prepare(SQL_SAN_PHAM . " WHERE p.id = ?");
    $stmt->execute([(int)$id]);
    $row = $stmt->fetch();
    return $row ? product_to_array($row, db_anh_phu($pdo, [(int)$id])[(int)$id] ?? []) : null;
}

function fetch_product(PDO $pdo, $key, $uuTienKhoaChinh = false)
{
    $key = strval($key);
    if ($uuTienKhoaChinh && $key !== '' && ctype_digit($key)) {
        return fetch_product_pk($pdo, (int)$key);
    }
    $stmt = $pdo->prepare(SQL_SAN_PHAM . " WHERE p.slug = ? OR p.code = ?");
    $stmt->execute([$key, strtoupper($key)]);
    $row = $stmt->fetch();
    if ($row) {
        return product_to_array($row, db_anh_phu($pdo, [(int)$row['id']])[(int)$row['id']] ?? []);
    }
    return ($key !== '' && ctype_digit($key)) ? fetch_product_pk($pdo, (int)$key) : null;
}

function all_products(PDO $pdo, $lite = false)
{
    $rows = $pdo->query(SQL_SAN_PHAM . " ORDER BY p.sort_order ASC, p.created_at ASC, p.id ASC")
        ->fetchAll();
        $anhPhu = db_anh_phu($pdo);
        $list = array_map(function ($row) use ($anhPhu) {
            return product_to_array($row, $anhPhu[(int)$row['id']] ?? []);
        }, $rows);
    if ($lite) {
        // Danh sách rút gọn cho trang tổng hợp: bỏ nội dung dài,
        // trang chi tiết sẽ tải từng sản phẩm đầy đủ theo id.
        foreach ($list as &$x) {
            $x['noiDung'] = '';
        }
        unset($x);
    }
    return $list;
}
