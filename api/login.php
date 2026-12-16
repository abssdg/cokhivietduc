<?php
require_once __DIR__ . '/../lib/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['error' => 'Phương thức không được hỗ trợ.'], 405);
}

$pdo = db_pdo();
admin_session(); // kiểm tra nguồn yêu cầu (chống CSRF) trước khi xử lý

// Chống dò mật khẩu: tối đa 5 lần sai / 15 phút cho mỗi IP
$khoaGioiHan = 'login:' . ip_khach();
if (gioi_han_vuot($pdo, $khoaGioiHan, 5, 15 * 60)) {
    json_out(['error' => 'Bạn đã nhập sai quá nhiều lần. Vui lòng thử lại sau 15 phút.'], 429);
}

$data = body_json();
$username = trim(strval($data['username'] ?? ''));
$password = strval($data['password'] ?? '');

$stmt = $pdo->prepare("SELECT * FROM User WHERE username = ? AND role = " . USER_ROLE_ADMIN);
$stmt->execute([$username]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    gioi_han_ghi($pdo, $khoaGioiHan);
    json_out(['error' => 'Tên đăng nhập hoặc mật khẩu không đúng.'], 401);
}

gioi_han_xoa($pdo, $khoaGioiHan);
session_regenerate_id(true); // chống session fixation
$laMacDinh = password_verify('admin123', $user['password']);
$_SESSION['admin_id'] = (int)$user['id'];
$_SESSION['admin_user'] = $user['username'];
$_SESSION['phai_doi_mk'] = $laMacDinh;

json_out([
    'ok' => true,
    'user' => $user['username'],
    'isDefault' => $laMacDinh,
]);
