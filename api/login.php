<?php
require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['error' => 'Phương thức không được hỗ trợ.'], 405);
}

$pdo = db_pdo();
$data = body_json();
$username = trim(strval($data['username'] ?? ''));
$password = strval($data['password'] ?? '');

$stmt = $pdo->prepare("SELECT * FROM admin_users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    json_out(['error' => 'Tên đăng nhập hoặc mật khẩu không đúng.'], 401);
}

admin_session();
session_regenerate_id(true); // chống session fixation
$_SESSION['admin_id'] = (int)$user['id'];
$_SESSION['admin_user'] = $user['username'];

json_out([
    'ok' => true,
    'user' => $user['username'],
    'isDefault' => password_verify('admin123', $user['password_hash']),
]);
