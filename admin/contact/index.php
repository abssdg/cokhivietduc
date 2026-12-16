<?php
require_once __DIR__ . '/../../lib/db.php';
admin_session();
$daDangNhap = !empty($_SESSION['admin_id']);

// Đổi trạng thái gửi nền từ admin/contact.js (header X-Requested-With: fetch): trả JSON
// { success, message, data } kèm mã lỗi đúng, để giao diện không báo "đã lưu" khi chưa lưu.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['cap'] ?? '') === 'cap'
    && ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
    $traJson = function (int $ma, bool $ok, string $thongBao, ?array $duLieu = null): void {
        http_response_code($ma);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['success' => $ok, 'message' => $thongBao, 'data' => $duLieu], JSON_UNESCAPED_UNICODE);
        exit;
    };
    if (!$daDangNhap) {
        $traJson(401, false, 'Phiên đăng nhập đã hết hạn. Vui lòng tải lại trang và đăng nhập.');
    }
    $trangThai = tham_so($_POST, 'trangThai');
    if (!in_array($trangThai, CONTACT_STATUSES, true)) {
        $traJson(422, false, 'Trạng thái không hợp lệ.');
    }
    $id = (int)($_POST['id'] ?? 0);
    $pdoCap = db_pdo();
    $tim = $pdoCap->prepare("SELECT id FROM FeedBack WHERE id = ?");
    $tim->execute([$id]);
    if (!$tim->fetchColumn()) {
        $traJson(404, false, 'Không tìm thấy khách hàng này (có thể đã bị xóa).');
    }
    $pdoCap->prepare("UPDATE FeedBack SET status = ? WHERE id = ?")
        ->execute([array_search($trangThai, CONTACT_STATUSES, true), $id]);
    $soMoi = (int)$pdoCap->query("SELECT COUNT(*) FROM FeedBack WHERE status = 'new'")->fetchColumn();
    $traJson(200, true, 'Đã cập nhật trạng thái: ' . $trangThai . '.', [
        'id' => $id, 'trangThai' => $trangThai, 'soMoi' => $soMoi,
    ]);
}

// Gửi form thường (khi trình duyệt tắt JavaScript): lưu rồi quay lại danh sách.
// Xử lý cập nhật trạng thái TRƯỚC khi xuất HTML (để redirect không bị "headers already sent")
// Chỉ nhận POST: admin_session() đã kiểm tra nguồn yêu cầu (chống CSRF)
if ($daDangNhap && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['cap'] ?? '') === 'cap') {
    $trangThai = tham_so($_POST, 'trangThai');
    if (in_array($trangThai, CONTACT_STATUSES, true)) {
        $pdoCap = db_pdo();
        $upd = $pdoCap->prepare("UPDATE FeedBack SET status = ? WHERE id = ?");
        $upd->execute([array_search($trangThai, CONTACT_STATUSES, true), (int)($_POST['id'] ?? 0)]);
    }

    $trangHienTai = isset($_POST['trang']) ? max(1, (int)$_POST['trang']) : 1;
    $sapXepHienTai = (isset($_POST['sapXep']) && $_POST['sapXep'] === 'trangThai') ? 'trangThai' : '';
    $huongHienTai = (isset($_POST['huong']) && strtolower(tham_so($_POST, 'huong')) === 'desc') ? 'desc' : 'asc';

    $redirect = '/admin/contact/?trang=' . $trangHienTai;
    if ($sapXepHienTai) {
        $redirect .= '&sapXep=trangThai&huong=' . $huongHienTai;
    }
    header('Location: ' . $redirect);
    exit;
}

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

  // Phân trang: 20 khách hàng mỗi trang
  $soDongMoiTrang = 20;
  $trang = isset($_GET['trang']) ? max(1, (int)$_GET['trang']) : 1;

  // Sắp xếp theo trạng thái: ?sapXep=trangThai&huong=asc|desc
  $sapXep = (isset($_GET['sapXep']) && $_GET['sapXep'] === 'trangThai') ? 'trangThai' : '';
  $huong = (isset($_GET['huong']) && strtolower(tham_so($_GET, 'huong')) === 'desc') ? 'DESC' : 'ASC';
  $orderBy = $sapXep === 'trangThai'
      ? "status $huong, created_at DESC, id DESC"   /* ENUM: 'new' < 'contacted' theo thứ tự khai báo */
      : "created_at DESC, id DESC";               /* mới nhất lên đầu */
  $thamSoSapXep = $sapXep ? '&sapXep=trangThai&huong=' . strtolower($huong) : '';
  $huongMoi = ($sapXep === 'trangThai' && $huong === 'ASC') ? 'desc' : 'asc';
  $urlSapXep = '?trang=1&sapXep=trangThai&huong=' . $huongMoi;
  $nhanSapXep = !$sapXep
      ? 'Sắp xếp theo trạng thái'
      : ($huong === 'ASC'
          ? 'Đang xếp Mới trước — bấm để đảo thứ tự'
          : 'Đang xếp Đã liên hệ trước — bấm để đảo thứ tự');

  $tong = (int)$pdo->query("SELECT COUNT(*) FROM FeedBack")->fetchColumn();
  $soTrang = max(1, (int)ceil($tong / $soDongMoiTrang));
  $trang = min($trang, $soTrang);
  $offset = ($trang - 1) * $soDongMoiTrang;
  $rows = $pdo->query(
      "SELECT * FROM FeedBack ORDER BY $orderBy LIMIT $soDongMoiTrang OFFSET $offset"
  )->fetchAll();
  $tu = $tong ? $offset + 1 : 0;
  $den = min($offset + $soDongMoiTrang, $tong);
  ?>
  <div id="contactList">
  <?php if ($rows): ?>
    <table class="contact-table">
      <thead>
        <tr>
          <th>Mã</th>
          <th>Họ và tên</th>
          <th>Email</th>
          <th>Số điện thoại</th>
          <th>Nội dung</th>
          <th>Thời gian</th>
          <th>
            <span class="th-status">
              Trạng thái
              <a class="sort-status<?= $sapXep ? ' is-active' : '' ?>"
                 href="<?= htmlspecialchars($urlSapXep) ?>"
                 title="<?= htmlspecialchars($nhanSapXep) ?>"
                 aria-label="<?= htmlspecialchars($nhanSapXep) ?>">
                <?php if ($sapXep && $huong === 'ASC'): ?>
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5"/><path d="M6 11l6-6 6 6"/></svg>
                <?php elseif ($sapXep && $huong === 'DESC'): ?>
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14"/><path d="M18 13l-6 6-6-6"/></svg>
                <?php else: ?>
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 9l4-4 4 4"/><path d="M16 15l-4 4-4-4"/></svg>
                <?php endif; ?>
              </a>
            </span>
          </th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= db_ma_hien_thi('C', $r['id']) ?></td>
        <td><?= htmlspecialchars((string)$r['fullname']) ?></td>
        <td><?= htmlspecialchars((string)$r['email']) ?></td>
        <td><?= htmlspecialchars((string)$r['phone_number']) ?></td>
        <td><?php $noiDungKh = feedback_noi_dung($r); ?><?= htmlspecialchars(mb_substr($noiDungKh, 0, 120)) ?><?= mb_strlen($noiDungKh) > 120 ? '…' : '' ?></td>
        <td><?= htmlspecialchars((string)$r['created_at']) ?></td>
        <td>
          <form method="post" action="/admin/contact/" class="form-cap">
            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <input type="hidden" name="trang" value="<?= (int)$trang ?>">
            <?php if ($sapXep): ?>
              <input type="hidden" name="sapXep" value="trangThai">
              <input type="hidden" name="huong" value="<?= strtolower($huong) ?>">
            <?php endif; ?>
            <input type="hidden" name="cap" value="cap">
            <select name="trangThai" aria-label="Trạng thái khách hàng">
              <?php foreach (CONTACT_STATUSES as $maTt => $chuTt): ?>
              <option value="<?= $chuTt ?>" <?= $r['status'] === $maTt ? 'selected' : '' ?>><?= $chuTt ?></option>
              <?php endforeach; ?>
            </select>
            <noscript><button type="submit">Lưu</button></noscript>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>

    <?php
    $batDauTrang = 1;
    $ketThucTrang = $soTrang;
    if ($soTrang > 7) {
        $batDauTrang = max(1, $trang - 2);
        $ketThucTrang = min($soTrang, $batDauTrang + 4);
        $batDauTrang = max(1, $ketThucTrang - 4);
    }
    ?>
    <nav class="pagination" aria-label="Phân trang khách hàng">
      <span class="pg-info">Hiển thị <?= $tu ?>–<?= $den ?> / <?= $tong ?> khách hàng</span>
      <div class="pg-buttons">
        <?php if ($trang > 1): ?>
          <a class="pg-btn pg-prev" href="<?= htmlspecialchars('?trang=' . ($trang - 1) . $thamSoSapXep) ?>" aria-label="Trang trước">‹</a>
        <?php else: ?>
          <span class="pg-btn pg-prev is-disabled" aria-disabled="true">‹</span>
        <?php endif; ?>

        <?php for ($i = $batDauTrang; $i <= $ketThucTrang; $i++): ?>
          <?php if ($i === $trang): ?>
            <span class="pg-btn is-active" aria-current="page"><?= $i ?></span>
          <?php else: ?>
            <a class="pg-btn" href="<?= htmlspecialchars('?trang=' . $i . $thamSoSapXep) ?>"><?= $i ?></a>
          <?php endif; ?>
        <?php endfor; ?>

        <?php if ($trang < $soTrang): ?>
          <a class="pg-btn pg-next" href="<?= htmlspecialchars('?trang=' . ($trang + 1) . $thamSoSapXep) ?>" aria-label="Trang sau">›</a>
        <?php else: ?>
          <span class="pg-btn pg-next is-disabled" aria-disabled="true">›</span>
        <?php endif; ?>
      </div>
    </nav>
  <?php else: ?>
    <p class="empty">Chưa có khách hàng nào.</p>
  <?php endif; ?>
  </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
