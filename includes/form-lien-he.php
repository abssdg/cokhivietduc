<?php
// Chỉ dùng để include: mở thẳng file này trên trình duyệt thì báo 404
if (realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) { http_response_code(404); exit; }
/* =========================================================
   XỬ LÝ FORM LIÊN HỆ / BÁO GIÁ (dùng chung cho trang chủ,
   trang sản phẩm và trang liên hệ)
   - Kiểm tra độ dài, định dạng số điện thoại/email
   - Chống spam: ô bẫy ẩn (honeypot), thời gian điền tối thiểu,
     giới hạn 5 lần gửi / 10 phút cho mỗi IP
   - Gửi thành công thì chuyển hướng (PRG) để F5 không gửi lại
   ========================================================= */

require_once __DIR__ . '/../api/db.php';

const LH_THONG_BAO_OK = 'Đã gửi thông tin. Chúng tôi sẽ liên hệ lại với bạn sớm nhất.';

/* In các trường ẩn chống spam, đặt bên trong <form>. */
function lh_truong_an()
{
    echo '<div style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden" aria-hidden="true">'
        . '<label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>'
        . '<input type="hidden" name="lh_ts" value="' . time() . '">';
}

/* $kieu = 'day_du' (trang liên hệ: tên, email, sđt, nội dung bắt buộc)
          'nhanh'   (form báo giá: tên, sđt bắt buộc; dịch vụ, mô tả tuỳ chọn)
   Trả về câu thông báo để hiển thị (rỗng nếu không có gì). */
function lh_xu_ly($kieu)
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return (($_GET['gui'] ?? '') === 'ok') ? LH_THONG_BAO_OK : '';
    }

    $ten = trim(tham_so($_POST, 'name'));
    $email = trim(tham_so($_POST, 'email'));
    $sdt = trim(tham_so($_POST, 'phone'));
    $dichVu = trim(tham_so($_POST, 'dichVu'));
    $loiNhan = trim(tham_so($_POST, 'message'));

    // Bot điền ô bẫy hoặc gửi quá nhanh (< 3 giây): giả vờ thành công, không lưu
    $ts = (int)($_POST['lh_ts'] ?? 0);
    if (trim(tham_so($_POST, 'website')) !== '' || $ts <= 0 || time() - $ts < 3) {
        lh_chuyen_ok();
    }

    if ($ten === '' || $sdt === '' || ($kieu === 'day_du' && ($email === '' || $loiNhan === ''))) {
        return $kieu === 'day_du'
            ? 'Vui lòng điền đầy đủ các trường bắt buộc.'
            : 'Vui lòng nhập họ và tên và số điện thoại.';
    }
    if (mb_strlen($ten) > 100 || mb_strlen($dichVu) > 200 || mb_strlen($loiNhan) > 2000) {
        return 'Nội dung quá dài, vui lòng rút gọn.';
    }
    if (!preg_match('/^[0-9 +.\-]{9,15}$/', $sdt)) {
        return 'Số điện thoại không hợp lệ.';
    }
    if ($email !== '' && (mb_strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
        return 'Email không hợp lệ.';
    }

    require_once __DIR__ . '/../api/db.php';
    try {
        $pdo = db_pdo(true);

        $khoa = 'lienhe:' . ip_khach();
        if (gioi_han_vuot($pdo, $khoa, 5, 10 * 60)) {
            return 'Bạn đã gửi quá nhiều lần. Vui lòng thử lại sau ít phút hoặc gọi hotline.';
        }

        if ($kieu === 'day_du') {
            $noiDung = $loiNhan;
        } else {
            $noiDung = trim($dichVu . (($dichVu !== '' && $loiNhan !== '') ? ' — ' : '') . $loiNhan);
        }
        $pdo->prepare("INSERT INTO contacts (full_name, email, phone, message) VALUES (?, ?, ?, ?)")
            ->execute([$ten, $email, $sdt, $noiDung]);
        db_gan_ma($pdo, 'contacts', 'contact_code', 'contact_id', 'C', (int)$pdo->lastInsertId());
        gioi_han_ghi($pdo, $khoa);
    } catch (Throwable $e) {
        error_log('form-lien-he: ' . $e->getMessage());
        return 'Chưa gửi được thông tin. Vui lòng thử lại sau hoặc gọi hotline 0938 524 622.';
    }

    lh_chuyen_ok();
}

function lh_chuyen_ok()
{
    // Giữ lại tham số cũ (vd ?id= ở trang chi tiết), thêm gui=ok
    $duongDan = strtok((string)($_SERVER['REQUEST_URI'] ?? ''), '?');
    // Đọc từ địa chỉ gốc: $_GET còn có tham số do bộ định tuyến thêm vào
    parse_str((string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY), $thamSo);
    unset($thamSo['gui']);
    $thamSo['gui'] = 'ok';
    header('Location: ' . $duongDan . '?' . http_build_query($thamSo), true, 303);
    exit;
}
