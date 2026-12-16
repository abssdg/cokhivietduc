<?php
/* Tạo slug cho đường dẫn */
// Chỉ dùng để include: mở thẳng file này trên trình duyệt thì báo 404
if (realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) { http_response_code(404); exit; }

/* Biến tên bất kỳ thành slug (bản PHP của slugify() phía JS) */
function db_slugify($text)
{
    $nhom = [
        'a' => 'àáảãạăắằẳẵặâấầẩẫậÀÁẢÃẠĂẮẰẲẴẶÂẤẦẨẪẬ',
        'e' => 'èéẻẽẹêếềểễệÈÉẺẼẸÊẾỀỂỄỆ',
        'i' => 'ìíỉĩịÌÍỈĨỊ',
        'o' => 'òóỏõọôốồổỗộơớờởỡợÒÓỎÕỌÔỐỒỔỖỘƠỚỜỞỠỢ',
        'u' => 'ùúủũụưứừửữựÙÚỦŨỤƯỨỪỬỮỰ',
        'y' => 'ỳýỷỹỵỲÝỶỸỴ',
        'd' => 'đĐ',
    ];
    $thay = [];
    foreach ($nhom as $base => $chars) {
        foreach (preg_split('//u', $chars, -1, PREG_SPLIT_NO_EMPTY) as $ch) {
            $thay[$ch] = $base;
        }
    }
    $t = strtolower(strtr((string)$text, $thay));
    $t = preg_replace('/[^a-z0-9]+/', '-', $t);
    $t = trim($t, '-');
    return $t !== '' ? $t : 'muc';
}

/* Tìm slug chưa bị dùng trong bảng (thêm đuôi -2, -3 khi trùng) */
function db_unique_slug(PDO $pdo, $table, $base)
{
    $goc = db_slugify($base);
    $slug = $goc;
    $i = 2;
    $stmt = $pdo->prepare("SELECT 1 FROM `$table` WHERE slug = ? LIMIT 1");
    while (true) {
        $stmt->execute([$slug]);
        if (!$stmt->fetch()) {
            return $slug;
        }
        $slug = $goc . '-' . ($i++);
    }
}
