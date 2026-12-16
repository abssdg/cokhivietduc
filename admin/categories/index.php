<?php
require_once __DIR__ . '/../../lib/db.php';
admin_session();
$daDangNhap = !empty($_SESSION['admin_id']);

function cat_redirect($qs)
{
    // Lỗi được giữ trong session (flash) thay vì đưa nội dung lên URL,
    // để không ai gửi link kèm câu thông báo tuỳ ý vào trang quản trị.
    if (strpos($qs, '?loi=') === 0) {
        $_SESSION['flash_loi'] = urldecode(substr($qs, 5));
        $qs = '?loi=1';
    }
    header('Location: /admin/categories/' . $qs);
    exit;
}

// Xử lý thêm/sửa/xóa/sắp xếp TRƯỚC khi xuất HTML (để redirect không bị "headers already sent")
if ($daDangNhap && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $pdo = db_pdo();
    $hanhDong = tham_so($_POST, 'hanhDong');
    $ten = trim(tham_so($_POST, 'ten'));

    if ($hanhDong === 'them') {
        if ($ten === '') {
            cat_redirect('?loi=' . urlencode('Hãy nhập tên danh mục.'));
        }
        $check = $pdo->prepare("SELECT id FROM Category WHERE name = ?");
        $check->execute([$ten]);
        if ($check->fetch()) {
            cat_redirect('?loi=' . urlencode('Danh mục “' . $ten . '” đã tồn tại.'));
        }
        $anhThem = trim(tham_so($_POST, 'anh'));
        if (!url_an_toan($anhThem)) {
            cat_redirect('?loi=' . urlencode('Đường dẫn ảnh không hợp lệ.'));
        }
        $max = (int)$pdo->query("SELECT COALESCE(MAX(sort_order), 0) FROM Category")->fetchColumn();
        $pdo->prepare("INSERT INTO Category (name, slug, thumbnail, sort_order) VALUES (?, ?, ?, ?)")
            ->execute([$ten, db_slug_rieng($pdo, 'Category', 'id', $ten), db_ten_anh($anhThem, $ten), $max + 10]);
        cat_redirect('?ok=them');
    }

    if ($hanhDong === 'anh') {
        $id = (int)($_POST['id'] ?? 0);
        $anh = trim(tham_so($_POST, 'anh'));
        if (!url_an_toan($anh)) {
            cat_redirect('?loi=' . urlencode('Đường dẫn ảnh không hợp lệ.'));
        }
        $pdo->prepare("UPDATE Category SET thumbnail = ? WHERE id = ?")
            ->execute([db_ten_anh($anh, 'danh-muc'), $id]);
        cat_redirect('?ok=anh');
    }

    if ($hanhDong === 'sua') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT * FROM Category WHERE id = ?");
        $stmt->execute([$id]);
        $cu = $stmt->fetch();
        if (!$cu || $ten === '') {
            cat_redirect('?loi=' . urlencode('Không tìm thấy danh mục hoặc tên trống.'));
        }
        $anhSua = trim(tham_so($_POST, 'anh', (string)($cu['thumbnail'] ?? '')));
        if (!url_an_toan($anhSua)) {
            cat_redirect('?loi=' . urlencode('Đường dẫn ảnh không hợp lệ.'));
        }
        $anhSua = db_ten_anh($anhSua, $ten); // DB chỉ lưu tên file
        if ($ten !== $cu['name']) {
            $check = $pdo->prepare("SELECT id FROM Category WHERE name = ? AND id <> ?");
            $check->execute([$ten, $id]);
            if ($check->fetch()) {
                cat_redirect('?loi=' . urlencode('Tên danh mục đã tồn tại, hãy chọn tên khác.'));
            }
            // Sản phẩm trỏ tới danh mục bằng id (khoá ngoại) nên đổi tên
            // không phải sửa từng sản phẩm; slug đổi theo tên mới.
            try {
                $pdo->prepare("UPDATE Category SET name = ?, slug = ?, thumbnail = ? WHERE id = ?")
                    ->execute([$ten, db_slug_rieng($pdo, 'Category', 'id', $ten, $id), $anhSua, $id]);
            } catch (Throwable $e) {
                cat_redirect('?loi=' . urlencode('Không đổi tên được danh mục.'));
            }
        } elseif ($anhSua !== (string)($cu['thumbnail'] ?? '')) {
            $pdo->prepare("UPDATE Category SET thumbnail = ? WHERE id = ?")
                ->execute([$anhSua, $id]);
        }
        cat_redirect('?ok=sua');
    }

    if ($hanhDong === 'noi_bat') {
        // Bật/tắt nổi bật: danh mục nổi bật hiện ở mục
        // "Dòng sản phẩm nổi bật" trên trang chủ.
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE Category SET is_featured = 1 - is_featured WHERE id = ?")
            ->execute([$id]);
        cat_redirect('?ok=noiBat');
    }

    if ($hanhDong === 'xoa') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT * FROM Category WHERE id = ?");
        $stmt->execute([$id]);
        $cu = $stmt->fetch();
        if (!$cu) {
            cat_redirect('?loi=' . urlencode('Không tìm thấy danh mục.'));
        }
        $cnt = $pdo->prepare("SELECT COUNT(*) FROM Product WHERE category_id = ?");
        $cnt->execute([$id]);
        $so = (int)$cnt->fetchColumn();
        if ($so > 0) {
            cat_redirect('?loi=' . urlencode(
                'Danh mục đang có ' . $so . ' sản phẩm, không xóa được. Hãy chuyển các sản phẩm sang danh mục khác trước.'
            ));
        }
        $pdo->prepare("DELETE FROM Category WHERE id = ?")->execute([$id]);
        cat_redirect('?ok=xoa');
    }

    if ($hanhDong === 'len' || $hanhDong === 'xuong') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT * FROM Category WHERE id = ?");
        $stmt->execute([$id]);
        $cu = $stmt->fetch();
        if ($cu) {
            if ($hanhDong === 'len') {
                $nb = $pdo->prepare(
                    "SELECT * FROM Category
                     WHERE sort_order < ? OR (sort_order = ? AND id < ?)
                     ORDER BY sort_order DESC, id DESC LIMIT 1"
                );
                $nb->execute([$cu['sort_order'], $cu['sort_order'], $id]);
            } else {
                $nb = $pdo->prepare(
                    "SELECT * FROM Category
                     WHERE sort_order > ? OR (sort_order = ? AND id > ?)
                     ORDER BY sort_order ASC, id ASC LIMIT 1"
                );
                $nb->execute([$cu['sort_order'], $cu['sort_order'], $id]);
            }
            $ke = $nb->fetch();
            if ($ke) {
                $pdo->prepare("UPDATE Category SET sort_order = ? WHERE id = ?")
                    ->execute([$ke['sort_order'], $cu['id']]);
                $pdo->prepare("UPDATE Category SET sort_order = ? WHERE id = ?")
                    ->execute([$cu['sort_order'], $ke['id']]);
            }
        }
        cat_redirect('?ok=thuTu');
    }

    cat_redirect('?loi=' . urlencode('Hành động không hợp lệ.'));
}

$tieuDeTrang = 'Danh mục sản phẩm - Quản trị Inox Việt Đức';
$mucDangXem = 'categories';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($daDangNhap): ?>
<section id="tab-categories" class="panel">
    <h2>Danh mục sản phẩm</h2>
    <p class="hint-inline">Thêm, đổi tên hoặc xóa danh mục. Đổi tên sẽ cập nhật luôn các sản phẩm thuộc danh mục đó;
        không xóa được danh mục đang có sản phẩm. Bấm nút sao để đưa danh mục vào mục “Dòng sản phẩm nổi bật” ở trang
        chủ (trang chủ lấy tối đa 5 danh mục nổi bật đầu tiên theo thứ tự sắp xếp; chưa chọn danh mục nào thì lấy 5 danh
        mục đầu tiên).</p>

    <?php
  $thongBaoOk = [
      'them' => 'Đã thêm danh mục mới.',
      'sua' => 'Đã cập nhật danh mục.',
      'xoa' => 'Đã xóa danh mục.',
      'anh' => 'Đã lưu ảnh đại diện danh mục.',
      'thuTu' => 'Đã đổi thứ tự danh mục.',
      'noiBat' => 'Đã cập nhật trạng thái nổi bật của danh mục.',
  ];
  $okKey = tham_so($_GET, 'ok');
  if (isset($thongBaoOk[$okKey])) {
      echo '<p class="cat-success">' . htmlspecialchars($thongBaoOk[$okKey]) . '</p>';
  }
  if (!empty($_SESSION['flash_loi'])) {
      echo '<p class="error">' . htmlspecialchars((string)$_SESSION['flash_loi']) . '</p>';
      unset($_SESSION['flash_loi']);
  }
  ?>

    <div class="cat-add-row">
        <button type="button" id="btnThemDanhMuc" class="btn btn-primary btn-small">+ Thêm danh mục</button>
    </div>

    <?php
  $pdo = db_pdo();
  $rows = $pdo->query(
      "SELECT id, name, thumbnail, is_featured, sort_order
       FROM Category
       ORDER BY sort_order ASC, id ASC"
  )->fetchAll();
  ?>
    <?php if ($rows): ?>
    <table class="contact-table cat-table">
        <thead>
            <tr>
                <th>STT</th>
                <th>Tên danh mục</th>
                <th>Ảnh đại diện</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $i => $r): ?>
            <tr data-id="<?= (int)$r['id'] ?>" data-ten="<?= htmlspecialchars((string)$r['name']) ?>"
                data-anh="<?= htmlspecialchars(db_url_anh($r['thumbnail'])) ?>"
                data-noi-bat="<?= !empty($r['is_featured']) ? '1' : '0' ?>">
                <td><?= $i + 1 ?></td>
                <td>
                    <span class="cat-view-ten"><?= htmlspecialchars((string)$r['name']) ?></span>
                    <?php if (!empty($r['is_featured'])): ?><span class="cat-noi-bat">Nổi bật</span><?php endif; ?>
                </td>
                <td>
                    <?php if (!empty($r['thumbnail'])): ?>
                    <img class="cat-thumb" src="<?= htmlspecialchars(db_url_anh($r['thumbnail'])) ?>" alt="">
                    <?php else: ?>
                    <span class="cat-noimg">Chưa có ảnh</span>
                    <?php endif; ?>
                </td>
                <td>
                    <span class="cat-row-actions">
                        <form method="post" class="cat-star-form">
                            <input type="hidden" name="hanhDong" value="noi_bat">
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button type="submit"
                                class="btn-star cat-star<?= !empty($r['is_featured']) ? ' is-active' : '' ?>"
                                aria-pressed="<?= !empty($r['is_featured']) ? 'true' : 'false' ?>"
                                title="Danh mục nổi bật ở trang chủ" aria-label="Danh mục nổi bật ở trang chủ">
                                <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linejoin="round">
                                    <path
                                        d="M12 17.27 18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z" />
                                </svg>
                            </button>
                        </form>
                        <button type="button" class="btn btn-small cat-btn-sua">Sửa</button>
                        <form method="post" class="form-xoa-danhmuc"
                            data-ten="<?= htmlspecialchars((string)$r['name']) ?>">
                            <input type="hidden" name="hanhDong" value="xoa">
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button type="submit" class="btn btn-small btn-danger">Xóa</button>
                        </form>
                    </span>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p class="empty">Chưa có danh mục nào.</p>
    <?php endif; ?>

    <div id="catModal" class="modal" hidden>
        <div class="modal-card cat-modal-card">
            <h3 id="catModalTitle">Thêm danh mục</h3>
            <form method="post" id="catForm">
                <input type="hidden" name="hanhDong" id="catHanhDong" value="them">
                <input type="hidden" name="id" id="catId" value="">
                <label>Tên danh mục *
                    <input type="text" name="ten" id="catTen" required maxlength="100">
                </label>
                <label>Ảnh đại diện
                    <span class="cat-modal-imgrow">
                        <img id="catPreview" class="cat-thumb" src="" alt="" hidden>
                        <input type="file" id="catFile" accept="image/*" aria-label="Chọn ảnh đại diện">
                    </span>
                    <input type="text" name="anh" id="catAnhUrl" maxlength="500">
                </label>
                <div class="form-actions">
                    <button type="submit" id="catSubmitBtn" class="btn btn-primary">Thêm danh mục</button>
                    <button type="button" id="catCancelBtn" class="btn">Hủy</button>
                </div>
            </form>
        </div>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>