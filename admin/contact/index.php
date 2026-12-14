<?php
$tieuDeTrang = 'Khách hàng - Quản trị Inox Việt Đức';
$mucDangXem = 'contact';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($daDangNhap): ?>
<section id="tab-contact" class="panel">
  <h2>Khách hàng gửi thông tin</h2>
  <p class="hint-inline">Danh sách các thông tin khách hàng gửi qua form Liên hệ.</p>
  <?php
  $pdo = db_pdo();
  // Cập nhật trạng thái qua form (GET) trên chính trang
  if (isset($_GET['cap']) && $_GET['cap'] === 'cap'
      && isset($_GET['id'], $_GET['trangThai'])) {
      $upd = $pdo->prepare("UPDATE khachHang SET trangThai = ? WHERE id = ?");
      $upd->execute([trim($_GET['trangThai']), (int)$_GET['id']]);
  }
  $rows = $pdo->query("SELECT * FROM khachHang ORDER BY id ASC")->fetchAll();
  ?>
  <div id="contactList">
  <?php if ($rows): ?>
    <table class="contact-table">
      <thead>
        <tr>
          <th>#</th>
          <th>Họ và tên</th>
          <th>Email</th>
          <th>Số điện thoại</th>
          <th>Nội dung</th>
          <th>Thời gian</th>
          <th>Trạng thái</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= (int)$r['id'] ?></td>
        <td><?= htmlspecialchars((string)$r['ten']) ?></td>
        <td><?= htmlspecialchars((string)$r['email']) ?></td>
        <td><?= htmlspecialchars((string)$r['sdt']) ?></td>
        <td><?= htmlspecialchars(mb_substr((string)$r['noi_dung'], 0, 120)) ?><?= mb_strlen((string)$r['noi_dung']) > 120 ? '…' : '' ?></td>
        <td><?= htmlspecialchars((string)$r['created_at']) ?></td>
        <td>
          <form method="get" action="/admin/contact/" class="form-cap">
            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <select name="trangThai">
              <option value="Mới" <?= ((string)($r['trangThai'] ?? 'Mới')) === 'Mới' ? 'selected' : '' ?>>Mới</option>
              <option value="Đã liên hệ" <?= ((string)($r['trangThai'] ?? 'Mới')) === 'Đã liên hệ' ? 'selected' : '' ?>>Đã liên hệ</option>
            </select>
            <button type="submit" name="cap" value="cap">Cập nhật</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php else: ?>
    <p class="empty">Chưa có khách hàng nào.</p>
  <?php endif; ?>
  </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
