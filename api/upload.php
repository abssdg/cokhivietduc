<?php
/* =========================================================
   UPLOAD ẢNH — POST /api/upload.php (cần đăng nhập admin)
   Nhận file ảnh (field: file), lưu vào /uploads/ và trả về URL.
   ========================================================= */

require __DIR__ . '/db.php';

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
$base = pathinfo((string)$file['name'], PATHINFO_FILENAME);
$base = preg_replace('/[^a-zA-Z0-9_-]+/', '-', strtolower($base));
$base = trim($base, '-');
if ($base === '') $base = 'anh';
$base = substr($base, 0, 40);

$dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';
if (!is_dir($dir)) {
    mkdir($dir, 0777, true);
}

$name = $base . '-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
$dest = $dir . DIRECTORY_SEPARATOR . $name;

if (!move_uploaded_file($file['tmp_name'], $dest)) {
    json_out(['error' => 'Không lưu được file lên máy chủ.'], 500);
}

json_out([
    'ok' => true,
    'url' => '/uploads/' . $name,
    'name' => $name,
]);
