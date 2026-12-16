<?php
/* Ảnh: DB chỉ lưu TÊN FILE, mọi ảnh nằm trong uploads/ */
// Chỉ dùng để include: mở thẳng file này trên trình duyệt thì báo 404
if (realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) { http_response_code(404); exit; }

const DB_THU_MUC_ANH = 'uploads';

/* Đường dẫn/ảnh bất kỳ -> tên file để lưu vào DB.
   - "/uploads/a.webp", "uploads/a.webp"          -> "a.webp"
   - "../assets/images/a.png" (ảnh có sẵn của web) -> chép sang uploads/, trả "a.png"
   - ảnh dán dạng base64                          -> lưu thành file, trả tên file
   - link ngoài "https://..."                     -> giữ nguyên (không có file trên máy chủ) */
function db_ten_anh($duongDan, $goiYTen = 'anh')
{
    $v = trim((string)$duongDan);
    if ($v === '') {
        return '';
    }
    if (strpos($v, 'data:') === 0) {
        $v = db_luu_anh_data_uri($v, $goiYTen);
        if ($v === '') {
            return '';
        }
    }
    if (preg_match('#^([a-z][a-z0-9+.-]*:|//)#i', $v)) {
        return $v;
    }
    $tuongDoi = preg_replace('#^(\.\./|\./|/)+#', '', $v);
    $ten = basename($tuongDoi);
    if (strpos($tuongDoi, DB_THU_MUC_ANH . '/') === 0 || strpos($tuongDoi, '/') === false) {
        return $ten;
    }
    // Ảnh nằm ở thư mục khác của web (vd assets/images): chép vào uploads/
    $goc = dirname(__DIR__);
    $nguon = $goc . '/' . $tuongDoi;
    if (!is_file($nguon)) {
        return $ten;
    }
    $thuMuc = $goc . '/' . DB_THU_MUC_ANH;
    if (!is_dir($thuMuc)) {
        @mkdir($thuMuc, 0755, true);
    }
    $dich = $thuMuc . '/' . $ten;
    if (is_file($dich) && md5_file($dich) !== md5_file($nguon)) {
        // Trùng tên nhưng khác ảnh: thêm đuôi để không ghi đè ảnh đã tải lên
        $info = pathinfo($ten);
        $ten = $info['filename'] . '-' . substr(md5_file($nguon), 0, 6)
            . (isset($info['extension']) ? '.' . $info['extension'] : '');
        $dich = $thuMuc . '/' . $ten;
    }
    if (!is_file($dich) && !@copy($nguon, $dich)) {
        throw new RuntimeException("Không chép được ảnh $tuongDoi vào " . DB_THU_MUC_ANH . '/');
    }
    return $ten;
}

/* Tên file trong DB -> địa chỉ để hiển thị: "a.webp" -> "/uploads/a.webp".
   Giá trị đã là đường dẫn / link ngoài thì giữ nguyên. */
function db_url_anh($ten)
{
    $ten = (string)$ten;
    if ($ten === '' || strpos($ten, '/') !== false || strpos($ten, ':') !== false) {
        return preg_replace('#^(\.\./|\./)?assets/#', '/assets/', $ten);
    }
    return '/' . DB_THU_MUC_ANH . '/' . $ten;
}

/* Ảnh dạng data URI (base64) -> lưu thành file trong uploads/, trả về
   đường dẫn /uploads/...; chuỗi thường thì giữ nguyên. */
function db_luu_anh_data_uri($anh, $goiYTen = 'anh')
{
    $anh = (string)$anh;
    if (!preg_match('#^data:image/(png|jpe?g|webp|gif);base64,#i', $anh, $m)) {
        return $anh;
    }
    $duoi = strtolower($m[1]) === 'jpeg' ? 'jpg' : strtolower($m[1]);
    $du = base64_decode(substr($anh, strlen($m[0])), true);
    if ($du === false || $du === '') {
        return '';
    }
    $thuMuc = dirname(__DIR__) . '/uploads';
    if (!is_dir($thuMuc) && !mkdir($thuMuc, 0755, true)) {
        return '';
    }
    $ten = substr(db_slugify($goiYTen), 0, 60) . '-' . substr(sha1($du), 0, 8) . '.' . $duoi;
    if (!is_file($thuMuc . '/' . $ten) && file_put_contents($thuMuc . '/' . $ten, $du) === false) {
        return '';
    }
    return '/uploads/' . $ten;
}
