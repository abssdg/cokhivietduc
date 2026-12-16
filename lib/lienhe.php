<?php
/* Khách liên hệ */
// Chỉ dùng để include: mở thẳng file này trên trình duyệt thì báo 404
if (realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) { http_response_code(404); exit; }

/* Số khách hàng đang ở trạng thái "Mới" (chưa liên hệ) và vài
   thông tin mới nhất — dùng cho chuông thông báo trên header. */
function khachhang_thong_bao($limit = 5)
{
    $pdo = db_pdo();
    $soMoi = (int)$pdo->query(
        "SELECT COUNT(*) FROM FeedBack WHERE status = 'new'"
    )->fetchColumn();

    $limit = max(1, min(20, (int)$limit));
    $stmt = $pdo->query(
        "SELECT id, code, fullname, phone_number, subject_name, note, created_at
        FROM FeedBack
         WHERE status = 'new'
         ORDER BY created_at DESC, id DESC
         LIMIT $limit"
    );

    return [
        'soMoi' => $soMoi,
        'items' => $stmt->fetchAll(),
    ];
}

/* Nội dung một liên hệ để hiển thị: "Dịch vụ — lời nhắn" */
function feedback_noi_dung(array $r)
{
    $chuDe = trim((string)($r['subject_name'] ?? ''));
    $ghiChu = trim((string)($r['note'] ?? ''));
    return trim($chuDe . (($chuDe !== '' && $ghiChu !== '') ? ' — ' : '') . $ghiChu);
}
