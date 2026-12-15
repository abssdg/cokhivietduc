<?php
require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['error' => 'Phương thức không được hỗ trợ.'], 405);
}

require_admin();
$pdo = db_pdo();
$data = body_json();
$current = strval($data['currentPassword'] ?? '');
$newPass = strval($data['newPassword'] ?? '');

if ($newPass === 'admin123') {
    json_out(['error' => 'Không được dùng lại mật khẩu mặc định.'], 422);
}
if (strlen($newPass) < 8) {
    json_out(['error' => 'Mật khẩu mới cần ít nhất 8 ký tự.'], 422);
}

$stmt = $pdo->prepare("SELECT * FROM admin_users WHERE admin_user_id = ?");
$stmt->execute([(int)$_SESSION['admin_id']]);
$user = $stmt->fetch();

if (!$user || !password_verify($current, $user['password_hash'])) {
    json_out(['error' => 'Mật khẩu hiện tại không đúng.'], 401);
}

$upd = $pdo->prepare("UPDATE admin_users SET password_hash = ? WHERE admin_user_id = ?");
$upd->execute([password_hash($newPass, PASSWORD_DEFAULT), (int)$user['admin_user_id']]);
$_SESSION['phai_doi_mk'] = false;
session_regenerate_id(true);

json_out(['ok' => true]);
