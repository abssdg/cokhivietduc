<?php
require_once __DIR__ . '/../../api/db.php';
admin_session();
$daDangNhap = !empty($_SESSION['admin_id']);

function bn_redirect($qs)
{
    header('Location: /admin/banner/' . $qs);
    exit;
}

function bn_chuan_hoa_url($url)
{
    $url = trim((string)$url);
    if (strpos($url, '../assets/') === 0) {
        $url = '/' . substr($url, 3);
    }
    return $url;
}

function bn_url_hop_le($url)
{
    return url_an_toan($url);
}

/* Vị trí banner: 'slider' (ảnh lớn) hoặc 'side' (3 banner cột phải).
   Giá trị khác đều quy về 'slider'. */
function bn_chuan_hoa_vi_tri($viTri)
{
    return trim((string)$viTri) === 'side' ? 'side' : 'slider';
}

function bn_ten_vi_tri($viTri)
{
    return bn_chuan_hoa_vi_tri($viTri) === 'side'
        ? '3 banner tiếp theo'
        : 'Ảnh slider';
}

/* Vẽ tiêu đề + nút thêm + bảng banner của đúng một nhóm.
   Thứ tự ↑ ↓ chỉ đổi trong nhóm này, không ảnh hưởng nhóm kia. */
function bn_ve_bang($rows, $viTri, $tieuDeNhom, $moTaNhom)
{
    $viTri = bn_chuan_hoa_vi_tri($viTri);
    echo '<div class="bn-group">';
    echo '<h3 class="bn-group-title">' . htmlspecialchars($tieuDeNhom) . '</h3>';
    echo '<p class="hint-inline bn-group-desc">' . htmlspecialchars($moTaNhom) . '</p>';
    echo '<div class="cat-add-row"><button type="button" class="btn btn-primary btn-small bn-btn-them" data-vi-tri="' . htmlspecialchars($viTri) . '">+ Thêm banner</button></div>';

    if (!$rows) {
        echo '<p class="empty">Chưa có banner nào trong nhóm này.</p>';
        echo '</div>';
        return;
    }

    echo '<table class="contact-table cat-table">';
    echo '<thead><tr><th>#</th><th>Ảnh banner</th><th>Tiêu đề</th><th>Liên kết</th><th>Thao tác</th></tr></thead>';
    echo '<tbody>';
    foreach ($rows as $i => $r) {
        $tenHienThi = (string)$r['tieu_de'] !== '' ? (string)$r['tieu_de'] : 'Banner ' . ($i + 1);
        echo '<tr data-id="' . (int)$r['id'] . '"'
            . ' data-tieu-de="' . htmlspecialchars((string)$r['tieu_de']) . '"'
            . ' data-url="' . htmlspecialchars((string)$r['url']) . '"'
            . ' data-lien-ket="' . htmlspecialchars((string)$r['lien_ket']) . '"'
            . ' data-vi-tri="' . htmlspecialchars(bn_chuan_hoa_vi_tri($r['vi_tri'] ?? $viTri)) . '">';
        echo '<td>' . ($i + 1) . '</td>';
        echo '<td><img class="cat-thumb bn-thumb" src="' . htmlspecialchars((string)$r['url']) . '" alt=""></td>';
        echo '<td><span class="cat-view-ten">' . htmlspecialchars($tenHienThi) . '</span></td>';
        echo '<td>' . htmlspecialchars((string)$r['lien_ket'] !== '' ? (string)$r['lien_ket'] : '—') . '</td>';
        echo '<td><span class="cat-row-actions">'
            . '<form method="post"><input type="hidden" name="hanhDong" value="len"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><button type="submit" class="btn btn-small"' . ($i === 0 ? ' disabled' : '') . ' aria-label="Lên trên" title="Lên trên">↑</button></form>'
            . '<form method="post"><input type="hidden" name="hanhDong" value="xuong"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><button type="submit" class="btn btn-small"' . ($i === count($rows) - 1 ? ' disabled' : '') . ' aria-label="Xuống dưới" title="Xuống dưới">↓</button></form>'
            . '<button type="button" class="btn btn-small bn-btn-sua">Sửa</button>'
            . '<form method="post" class="form-xoa-banner" data-ten="' . htmlspecialchars($tenHienThi) . '"><input type="hidden" name="hanhDong" value="xoa"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><button type="submit" class="btn btn-small btn-danger">Xóa</button></form>'
            . '</span></td>';
        echo '</tr>';
    }
    echo '</tbody></table>';
    echo '</div>';
}

// Xử lý thêm/sửa/xóa/sắp xếp TRƯỚC khi xuất HTML (để redirect không bị "headers already sent")
if ($daDangNhap && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $pdo = db_pdo();
    $hanhDong = (string)($_POST['hanhDong'] ?? '');
    $tieuDe = trim((string)($_POST['tieu_de'] ?? ''));
    $url = bn_chuan_hoa_url($_POST['url'] ?? '');
    $lienKet = trim((string)($_POST['lien_ket'] ?? ''));
    $viTri = bn_chuan_hoa_vi_tri($_POST['vi_tri'] ?? 'slider');

    if ($hanhDong === 'them') {
        if ($url === '') {
            bn_redirect('?loi=' . urlencode('Hãy chọn hoặc nhập đường dẫn ảnh banner.'));
        }
        if (!bn_url_hop_le($url) || !bn_url_hop_le($lienKet)) {
            bn_redirect('?loi=' . urlencode('Đường dẫn không hợp lệ.'));
        }
        // Xếp cuối đúng nhóm được chọn (slider/side tính riêng)
        $stmtMax = $pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) FROM site_banners WHERE vi_tri = ?");
        $stmtMax->execute([$viTri]);
        $max = (int)$stmtMax->fetchColumn();
        $pdo->prepare("INSERT INTO site_banners (tieu_de, url, lien_ket, vi_tri, sort_order) VALUES (?, ?, ?, ?, ?)")
            ->execute([$tieuDe, $url, $lienKet, $viTri, $max + 10]);
        bn_redirect('?ok=them');
    }

    if ($hanhDong === 'sua') {
        $id = (int)($_POST['id'] ?? 0);
        if ($url === '') {
            bn_redirect('?loi=' . urlencode('Hãy chọn hoặc nhập đường dẫn ảnh banner.'));
        }
        if (!bn_url_hop_le($url) || !bn_url_hop_le($lienKet)) {
            bn_redirect('?loi=' . urlencode('Đường dẫn không hợp lệ.'));
        }
        $stmtCu = $pdo->prepare("SELECT vi_tri FROM site_banners WHERE id = ?");
        $stmtCu->execute([$id]);
        $banCu = $stmtCu->fetch();
        if (!$banCu) {
            bn_redirect('?loi=' . urlencode('Không tìm thấy banner cần sửa.'));
        }
        if (bn_chuan_hoa_vi_tri($banCu['vi_tri'] ?? 'slider') !== $viTri) {
            // Đổi nhóm: xếp cuối nhóm mới, giữ nguyên thứ tự trong nhóm cũ không đổi
            $stmtMax = $pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) FROM site_banners WHERE vi_tri = ?");
            $stmtMax->execute([$viTri]);
            $max = (int)$stmtMax->fetchColumn();
            $pdo->prepare("UPDATE site_banners SET tieu_de = ?, url = ?, lien_ket = ?, vi_tri = ?, sort_order = ? WHERE id = ?")
                ->execute([$tieuDe, $url, $lienKet, $viTri, $max + 10, $id]);
        } else {
            $pdo->prepare("UPDATE site_banners SET tieu_de = ?, url = ?, lien_ket = ? WHERE id = ?")
                ->execute([$tieuDe, $url, $lienKet, $id]);
        }
        bn_redirect('?ok=sua');
    }

    if ($hanhDong === 'xoa') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM site_banners WHERE id = ?")->execute([$id]);
        bn_redirect('?ok=xoa');
    }

    if ($hanhDong === 'len' || $hanhDong === 'xuong') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT * FROM site_banners WHERE id = ?");
        $stmt->execute([$id]);
        $cu = $stmt->fetch();
        if ($cu) {
            // Chỉ đổi thứ tự với banner cùng nhóm (slider/side tách riêng)
            $viTriCu = bn_chuan_hoa_vi_tri($cu['vi_tri'] ?? 'slider');
            if ($hanhDong === 'len') {
                $nb = $pdo->prepare(
                    "SELECT * FROM site_banners
                     WHERE vi_tri = ? AND (sort_order < ? OR (sort_order = ? AND id < ?))
                     ORDER BY sort_order DESC, id DESC LIMIT 1"
                );
                $nb->execute([$viTriCu, $cu['sort_order'], $cu['sort_order'], $id]);
            } else {
                $nb = $pdo->prepare(
                    "SELECT * FROM site_banners
                     WHERE vi_tri = ? AND (sort_order > ? OR (sort_order = ? AND id > ?))
                     ORDER BY sort_order ASC, id ASC LIMIT 1"
                );
                $nb->execute([$viTriCu, $cu['sort_order'], $cu['sort_order'], $id]);
            }
            $ke = $nb->fetch();
            if ($ke) {
                $pdo->prepare("UPDATE site_banners SET sort_order = ? WHERE id = ?")
                    ->execute([$ke['sort_order'], $cu['id']]);
                $pdo->prepare("UPDATE site_banners SET sort_order = ? WHERE id = ?")
                    ->execute([$cu['sort_order'], $ke['id']]);
            }
        }
        bn_redirect('?ok=thuTu');
    }

    bn_redirect('?loi=' . urlencode('Hành động không hợp lệ.'));
}

$tieuDeTrang = 'Banner trang chủ - Quản trị Inox Việt Đức';
$mucDangXem = 'banner';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($daDangNhap): ?>
<section id="tab-banner" class="panel">
    <h2>Banner trang chủ</h2>

    <?php
  $thongBaoOk = [
      'them' => 'Đã thêm banner mới.',
      'sua' => 'Đã cập nhật banner.',
      'xoa' => 'Đã xóa banner.',
      'thuTu' => 'Đã đổi thứ tự banner.',
  ];
  $okKey = (string)($_GET['ok'] ?? '');
  if (isset($thongBaoOk[$okKey])) {
      echo '<p class="cat-success">' . htmlspecialchars($thongBaoOk[$okKey]) . '</p>';
  }
  if (!empty($_GET['loi'])) {
      echo '<p class="error">' . htmlspecialchars((string)$_GET['loi']) . '</p>';
  }
  ?>

    <?php
  $pdo = db_pdo();
  bn_ve_bang(
      lay_banners($pdo, 'slider'),
      'slider',
      'Ảnh slider ',
      'Các ảnh này lần lượt hiện trong slider lớn ở đầu trang chủ.'
  );
  bn_ve_bang(
      lay_banners($pdo, 'side'),
      'side',
      '3 banner tiếp theo',
      'Ba ảnh đầu tiên của nhóm này hiện ở cột ảnh bên phải slider.'
  );
  ?>

    <div id="bnModal" class="modal" hidden>
        <div class="modal-card cat-modal-card">
            <h3 id="bnModalTitle">Thêm banner</h3>
            <form method="post" id="bnForm">
                <input type="hidden" name="hanhDong" id="bnHanhDong" value="them">
                <input type="hidden" name="id" id="bnId" value="">
                <label>Vị trí hiển thị *
                    <select name="vi_tri" id="bnViTri" class="bn-vi-tri">
                        <option value="slider">Ảnh slider (banner lớn)</option>
                        <option value="side">3 banner tiếp theo (cột phải)</option>
                    </select>
                </label>
                <label>Tiêu đề
                    <input type="text" name="tieu_de" id="bnTieuDe" maxlength="150">
                </label>
                <label>Ảnh banner *
                    <span class="cat-modal-imgrow">
                        <img id="bnPreview" class="cat-thumb" src="" alt="" hidden>
                        <input type="file" id="bnFile" accept="image/*" aria-label="Chọn ảnh banner">
                    </span>
                    <input type="text" name="url" id="bnUrl" maxlength="500" placeholder="/uploads/anh-banner.png">
                </label>
                <!-- <label>Liên kết khi bấm vào 
          <input type="text" name="lien_ket" id="bnLienKet" maxlength="500" placeholder="sanpham.php?cat=...">
        </label> -->
                <div class="form-actions">
                    <button type="submit" id="bnSubmitBtn" class="btn btn-primary">Thêm banner</button>
                    <button type="button" id="bnCancelBtn" class="btn">Hủy</button>
                </div>
            </form>
        </div>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>