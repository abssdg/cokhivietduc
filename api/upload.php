<?php
/* =========================================================
   UPLOAD ẢNH — POST /api/upload.php (cần đăng nhập admin)
   Nhận file ảnh (field: file), lưu vào /uploads/ và trả về URL.
   ========================================================= */

require_once __DIR__ . '/../lib/db.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['error' => 'Method not allowed'], 405);
}

if (empty($_FILES['file']) || !is_array($_FILES['file'])) {
    json_out(['error' => 'Không có file tải lên.'], 400);
}

$file = $_FILES['file'];
if (!empty($file['error'])) {
    json_out(['error' => 'Tải file thất bại (mã lỗi ' . (int)$file['error'] . ').'], 400);
}

$maxBytes = 5 * 1024 * 1024; // 5MB
if ((int)$file['size'] > $maxBytes) {
    json_out(['error' => 'Ảnh quá lớn (tối đa 5MB).'], 400);
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']);
$allowed = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/gif' => 'gif',
    'image/webp' => 'webp',
];
if (!isset($allowed[$mime])) {
    json_out(['error' => 'Chỉ chấp nhận ảnh JPG, PNG, GIF, WEBP.'], 400);
}

$ext = $allowed[$mime];

$dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}

// Ảnh giống hệt đã tải lên trước đó: dùng lại file cũ, không lưu thêm bản mới
$maAnh = substr(sha1_file($file['tmp_name']), 0, 10);
$daCo = glob($dir . DIRECTORY_SEPARATOR . '*-' . $maAnh . '.*') ?: [];
if ($daCo) {
    $tenCu = basename($daCo[0]);
    json_out(['ok' => true, 'url' => '/uploads/' . $tenCu, 'name' => $tenCu, 'daCo' => true]);
}

// Tên file gọn, có nghĩa: ưu tiên tiêu đề admin đang nhập (field "ten"),
// không có thì lấy tên file gốc sau khi bỏ dãy số vô nghĩa.
$name = ten_file_anh(tham_so($_POST, 'ten'), (string)$file['name']) . '-' . $maAnh . '.' . $ext;
$dest = $dir . DIRECTORY_SEPARATOR . $name;

if (!move_uploaded_file($file['tmp_name'], $dest)) {
    json_out(['error' => 'Không lưu được file lên máy chủ.'], 500);
}

// Giữ nguyên file người dùng tải lên: không đổi định dạng, không thu nhỏ

json_out([
    'ok' => true,
    'url' => '/uploads/' . $name,
    'name' => $name,
]);

/* "Ảnh Bàn inox 304!" -> "anh-ban-inox-304"; bỏ các đoạn toàn số dài như
   tên ảnh Zalo/điện thoại (1797240399501_4384367760475123815_g79613). */
function ten_file_anh($goiY, $tenGoc)
{
    foreach ([$goiY, pathinfo($tenGoc, PATHINFO_FILENAME)] as $nguon) {
        $cacTu = array_filter(explode('-', db_slugify($nguon)), function ($t) {
            return $t !== '' && !(strlen($t) >= 5 && preg_match_all('/\d/', $t) * 2 >= strlen($t));
        });
        $ten = implode('-', $cacTu);
        if (strlen($ten) > 60) {
            // cắt ở ranh giới từ, không cắt giữa chữ
            $ten = substr($ten, 0, 60);
            $ten = strpos($ten, '-') !== false ? substr($ten, 0, strrpos($ten, '-')) : $ten;
        }
        if ($ten !== '' && $ten !== 'muc') {
            return $ten;
        }
    }
    return 'anh';
}
