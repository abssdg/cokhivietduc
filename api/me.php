<?php
require __DIR__ . '/db.php';

$pdo = db_pdo();
admin_session();

$row = null;
if (!empty($_SESSION['admin_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE id = ?");
    $stmt->execute([(int)$_SESSION['admin_id']]);
    $row = $stmt->fetch();
    if (!$row) {
        unset($_SESSION['admin_id'], $_SESSION['admin_user']);
    }
}

if (!$row) {
    $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE username = 'admin'");
    $stmt->execute();
    $row = $stmt->fetch();
}

json_out([
    'loggedIn' => !empty($_SESSION['admin_id']) && $row !== false,
    'user' => $row ? $row['username'] : null,
    'isDefault' => $row ? password_verify('admin123', $row['password_hash']) : false,
]);
