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

// Tối ưu ảnh: thu nhỏ còn tối đa 1600px và chuyển sang WebP (nếu
// PHP có GD hỗ trợ WebP). Ảnh GIF giữ nguyên để không mất ảnh động.
$name = toi_uu_anh_upload($dest, $mime, $dir, $name);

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

/* Ảnh chụp điện thoại lưu hướng xoay trong EXIF; khi chuyển sang WebP
   thông tin này mất nên phải tự xoay ảnh cho đúng chiều. */
function xoay_theo_exif($anh, $duongDan)
{
    if (!function_exists('exif_read_data')) {
        return $anh;
    }
    $exif = @exif_read_data($duongDan);
    $goc = [3 => 180, 6 => -90, 8 => 90][(int)($exif['Orientation'] ?? 1)] ?? 0;
    if ($goc === 0) {
        return $anh;
    }
    $moi = imagerotate($anh, $goc, 0);
    if ($moi) {
        return $moi;
    }
    return $anh;
}

function toi_uu_anh_upload($dest, $mime, $dir, $name)
{
    if ($mime === 'image/gif' || !function_exists('imagewebp') || !function_exists('getimagesize')) {
        return $name;
    }
    $kt = @getimagesize($dest);
    if (!$kt) {
        return $name;
    }
    [$w, $h] = $kt;
    $max = 1600;
    if ($mime === 'image/webp' && $w <= $max) {
        return $name; // đã là WebP và không quá to
    }
    $tao = [
        'image/jpeg' => 'imagecreatefromjpeg',
        'image/png' => 'imagecreatefrompng',
        'image/webp' => 'imagecreatefromwebp',
    ][$mime] ?? null;
    if (!$tao || !function_exists($tao) || $w * $h > 40000000) {
        return $name; // ảnh quá lớn: không xử lý để tránh hết RAM
    }
    $goc = @$tao($dest);
    if (!$goc) {
        return $name;
    }
    if ($mime === 'image/jpeg') {
        $goc = xoay_theo_exif($goc, $dest);
        $w = imagesx($goc);
        $h = imagesy($goc);
    }
    if ($w > $max) {
        $w2 = $max;
        $h2 = (int)round($h * $max / $w);
        $moi = imagecreatetruecolor($w2, $h2);
        imagealphablending($moi, false);
        imagesavealpha($moi, true);
        imagecopyresampled($moi, $goc, 0, 0, 0, 0, $w2, $h2, $w, $h);
        $goc = $moi;
    } else {
        imagepalettetotruecolor($goc);
        imagealphablending($goc, false);
        imagesavealpha($goc, true);
    }
    $tenMoi = preg_replace('/\.[a-z]+$/', '.webp', $name);
    $dich = $dir . DIRECTORY_SEPARATOR . $tenMoi;
    $ok = imagewebp($goc, $dich, 82);
    if (!$ok || !is_file($dich)) {
        return $name;
    }
    // Chỉ dùng bản WebP nếu nhẹ hơn bản gốc
    if ($tenMoi !== $name && filesize($dich) < filesize($dest)) {
        @unlink($dest);
        return $tenMoi;
    }
    if ($tenMoi !== $name) {
        @unlink($dich);
    }
    return $name;
}
