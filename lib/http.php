<?php
/* Đọc tham số và trả JSON */
// Chỉ dùng để include: mở thẳng file này trên trình duyệt thì báo 404
if (realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) { http_response_code(404); exit; }

/* Đọc một tham số GET/POST dạng chuỗi. Ai gửi mảng (vd ?cat[]=x) thì
   coi như không gửi, tránh cảnh báo "Array to string conversion". */
function tham_so(array $nguon, $khoa, $macDinh = '')
{
    $v = $nguon[$khoa] ?? null;
    return is_string($v) || is_int($v) ? (string)$v : (string)$macDinh;
}

function json_out($data, $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/* Trả JSON công khai (danh sách sản phẩm/bài viết/danh mục) có ETag:
   trình duyệt gửi lại If-None-Match, dữ liệu không đổi thì trả 304
   rỗng thay vì tải lại toàn bộ. */
function json_out_public($data)
{
    $json = json_encode($data, JSON_UNESCAPED_UNICODE);
    $etag = '"' . md5($json) . '"';
    header('Cache-Control: public, max-age=0, must-revalidate');
    header('ETag: ' . $etag);
    $ifNone = trim((string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
    if ($ifNone !== '' && $ifNone === $etag) {
        http_response_code(304);
        exit;
    }
    header('Content-Type: application/json; charset=utf-8');
    echo $json;
    exit;
}

function body_json()
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);
    return is_array($data) ? $data : [];
}
