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

if (strlen($newPass) < 6) {
    json_out(['error' => 'Mật khẩu mới cần ít nhất 6 ký tự.'], 422);
}

$stmt = $pdo->prepare("SELECT * FROM admin_users WHERE id = ?");
$stmt->execute([(int)$_SESSION['admin_id']]);
$user = $stmt->fetch();

if (!$user || !password_verify($current, $user['password_hash'])) {
    json_out(['error' => 'Mật khẩu hiện tại không đúng.'], 401);
}

$upd = $pdo->prepare("UPDATE admin_users SET password_hash = ? WHERE id = ?");
$upd->execute([password_hash($newPass, PASSWORD_DEFAULT), (int)$user['id']]);

json_out(['ok' => true]);
