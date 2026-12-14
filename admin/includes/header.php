<?php
require_once __DIR__ . '/../../api/db.php';

admin_session();
$daDangNhap = !empty($_SESSION['admin_id']);
$tieuDeTrang = $tieuDeTrang ?? 'Quản trị - Inox Việt Đức';
$mucDangXem = $mucDangXem ?? '';

if (!function_exists('adminMucActive')) {
    function adminMucActive($muc)
    {
        global $mucDangXem;
        return $mucDangXem === $muc ? ' is-active' : '';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($tieuDeTrang) ?></title>
<link rel="stylesheet" href="/assets/css/colors.css?v=4">
<link rel="stylesheet" href="/assets/css/admin.css?v=18">
</head>
<body>

<?php if (!$daDangNhap): ?>
<!-- ============ ĐĂNG NHẬP ============ -->
<div id="loginView">
  <form id="loginForm" class="login-card" autocomplete="off">
    <img src="/assets/images/logo.png" alt="Inox Việt Đức" class="login-logo">
    <h1>Quản trị website</h1>
    <p class="login-sub">Đăng nhập để quản lí sản phẩm &amp; tin tức</p>

    <label>Tên đăng nhập
      <input type="text" id="loginUser" required placeholder="admin">
    </label>
    <label>Mật khẩu
      <input type="password" id="loginPass" required placeholder="••••••••">
    </label>
    <p id="loginError" class="error" hidden></p>
    <button type="submit" class="btn btn-primary btn-block">Đăng nhập</button>
  </form>
</div>
<?php else: ?>
<?php
$tenMucHienThi = 'Quản trị';
if ($mucDangXem === 'overview') { $tenMucHienThi = 'Tổng quan'; }
elseif ($mucDangXem === 'product') { $tenMucHienThi = 'Sản phẩm'; }
elseif ($mucDangXem === 'news') { $tenMucHienThi = 'Tin tức'; }
elseif ($mucDangXem === 'settings') { $tenMucHienThi = 'Cài đặt &amp; dữ liệu'; }
elseif ($mucDangXem === 'contact') { $tenMucHienThi = 'Khách hàng'; }
?>
<!-- ============ ỨNG DỤNG QUẢN TRỊ (sidebar + topbar) ============ -->
<div class="admin-shell">
  <aside class="sidebar">

    <div class="side-label">Chính</div>
    <nav class="side-nav" aria-label="Mục quản trị">
      <a class="side-link<?= adminMucActive('overview') ?>" href="/admin/">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><rect x="3" y="3" width="8" height="11" rx="1.5"/><rect x="13" y="3" width="8" height="6" rx="1.5"/><rect x="13" y="11" width="8" height="10" rx="1.5"/><rect x="3" y="16" width="8" height="5" rx="1.5"/></svg>
        Tổng quan
      </a>
      <a class="side-link<?= adminMucActive('product') ?>" href="/admin/product/">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M21 8l-9-5-9 5v8l9 5 9-5V8z"/><path d="M3 8l9 5 9-5"/><path d="M12 13v8"/></svg>
        Sản phẩm
      </a>
      <a class="side-link<?= adminMucActive('news') ?>" href="/admin/news/">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4"/><path d="M9.5 12h6M9.5 16h6"/></svg>
        Tin tức
      </a>
    </nav>

    <div class="side-label">Hệ thống</div>
    <nav class="side-nav" aria-label="Mục hệ thống">
      <a class="side-link<?= adminMucActive('settings') ?>" href="/admin/settings/">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h9M17.5 7H20M4 17h3M11.5 17H20"/><circle cx="15" cy="7" r="2.3"/><circle cx="9" cy="17" r="2.3"/></svg>
        Cài đặt &amp; dữ liệu
      </a>
      <a class="side-link<?= adminMucActive('contact') ?>" href="/admin/contact/">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M16 11a4 4 0 11-8 0 4 4 0 018 0z"/><circle cx="9" cy="10" r="3"/><path d="M2 20c0-3.3 3.6-6 7-6s7 2.7 7 6"/></svg>
        Khách hàng
      </a>
      <a class="side-link" href="/page/trangchu.php">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M3 11.5L12 3l9 8.5"/><path d="M5.5 9.5V21h13V9.5"/></svg>
        Xem trang chủ
      </a>
    </nav>

    <div class="sidebar-foot">
      <button type="button" id="btnLogout" class="side-logout">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H6a2 2 0 01-2-2V5a2 2 0 012-2h3"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
        Đăng xuất
      </button>
    </div>
  </aside>

  <div class="admin-main-col">
    <header class="admin-topbar">
      <img src="/assets/images/logo.png" alt="Inox Việt Đức" class="topbar-logo">
      <form class="top-search" action="/admin/product/" method="get" role="search">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.8-3.8"/></svg>
        <input type="search" name="q" placeholder="Tìm sản phẩm…" aria-label="Tìm sản phẩm">
      </form>
      <a class="icon-btn" href="/admin/" aria-label="Thông báo" title="Trang Tổng quan">
        <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M18 9a6 6 0 10-12 0c0 6-2.5 7-2.5 7h17S18 15 18 9z"/><path d="M10 20a2.2 2.2 0 004 0"/></svg>
        <span id="thongBaoBadge" class="dot" hidden>0</span>
      </a>
      <span class="avatar" title="Quản trị viên">AD</span>
    </header>

    <main class="admin-content">
<?php endif; ?>
