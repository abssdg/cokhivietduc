<?php
/* Banner trang chủ */
// Chỉ dùng để include: mở thẳng file này trên trình duyệt thì báo 404
if (realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) { http_response_code(404); exit; }

/* Danh sách banner trang chủ từ DB (đã sắp xếp theo sort_order).
   $viTri = 'slider' | 'side' để lọc từng nhóm; rỗng = lấy tất cả. */
function lay_banners(PDO $pdo, $viTri = '')
{
    $cot = "SELECT banner_id, title, image_url, link_url, position, sort_order FROM banners";
    if (in_array($viTri, BANNER_POSITIONS, true)) {
        $stmt = $pdo->prepare("$cot WHERE position = ? ORDER BY sort_order ASC, banner_id ASC");
        $stmt->execute([$viTri]);
        return $stmt->fetchAll();
    }
    return $pdo->query("$cot ORDER BY sort_order ASC, banner_id ASC")->fetchAll();
}
