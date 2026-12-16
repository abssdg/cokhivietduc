<?php
require_once __DIR__ . '/../lib/db.php';

$pdo = db_pdo();
admin_session();

$row = null;
if (!empty($_SESSION['admin_id'])) {
    $stmt = $pdo->prepare("SELECT username, password FROM User WHERE id = ? AND role = " . USER_ROLE_ADMIN);
    $stmt->execute([(int)$_SESSION['admin_id']]);
    $row = $stmt->fetch();
    if (!$row) {
        unset($_SESSION['admin_id'], $_SESSION['admin_user']);
    }
}

// Chưa đăng nhập: không tiết lộ tên tài khoản hay trạng thái mật khẩu mặc định
if (!$row) {
    json_out([
        'loggedIn' => false,
        'user' => null,
        'isDefault' => false,
    ]);
}

json_out([
    'loggedIn' => true,
    'user' => $row['username'],
    'isDefault' => password_verify('admin123', $row['password']),
]);
