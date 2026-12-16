<?php
/* Giá: đọc, định dạng và đổi giữa giá bán/giá cũ với price/discount */
// Chỉ dùng để include: mở thẳng file này trên trình duyệt thì báo 404
if (realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) { http_response_code(404); exit; }

/* 3600000 -> "3.600.000 đ" */
function db_dinh_dang_gia($so)
{
    return number_format((float)$so, 0, ',', '.') . ' đ';
}

/* "3.600.000đ" -> 3600000; "Liên hệ" / không phải số -> null */
function db_gia_so($gia)
{
    $g = trim((string)$gia);
    if (!preg_match('/^\d{1,3}([.,\s]?\d{3})*\s*(đ|₫|vnđ|vnd)?$/iu', $g)) {
        return null;
    }
    $so = preg_replace('/\D/', '', $g);
    return $so === '' ? null : (int)$so;
}

/* Giá bán + giá cũ (số đồng hoặc null) -> [price, discount] của bảng Product.
   Có giá cũ: price = giá cũ (giá gốc), discount = giá bán.
   Không có: price = giá bán, discount = NULL. Giá bán NULL = "Liên hệ". */
function db_gia_luu($giaBan, $giaCu)
{
    if ($giaBan === null || $giaBan === '') {
        return [null, null];
    }
    if ($giaCu === null || $giaCu === '') {
        return [(int)$giaBan, null];
    }
    return [(int)$giaCu, (int)$giaBan];
}

/* [price, discount] của bảng Product -> [giá bán, giá cũ] để hiển thị */
function db_gia_hien_thi($price, $discount)
{
    if ($price === null) {
        return [null, null];
    }
    return $discount === null ? [(int)$price, null] : [(int)$discount, (int)$price];
}
