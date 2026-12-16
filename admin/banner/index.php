<?php
require_once __DIR__ . '/../../lib/db.php';
admin_session();
$daDangNhap = !empty($_SESSION['admin_id']);

require_once __DIR__ . '/common.php';

/* Icon nhỏ dùng trong trang banner (SVG nội tuyến, không cần thư viện) */
function bn_icon($ten)
{
    $duong = [
        'len' => '<path d="M12 19V5M5 12l7-7 7 7"/>',
        'xuong' => '<path d="M12 5v14M5 12l7 7 7-7"/>',
        'sua' => '<path d="M4 20h4L19 9l-4-4L4 16v4z"/><path d="M14 6l4 4"/>',
        'xoa' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        'link' => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
        'them' => '<path d="M12 5v14M5 12h14"/>',
        'mat' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'anh' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-9 9"/>',
    ][$ten] ?? '';
    return '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $duong . '</svg>';
}

/* Sơ đồ khu banner trên trang chủ: slider bên trái, 3 ô banner phụ bên phải.
   Giúp admin thấy ngay ảnh nào đang hiện ở đâu. */
function bn_ve_so_do($slider, $side)
{
    $e = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
    echo '<div class="bn-layout" aria-label="Bố cục banner trên trang chủ">';
    echo '<div class="bn-layout-main">';
    if ($slider) {
        echo '<img src="' . $e(db_url_anh($slider[0]['image_url'])) . '" alt="">';
        echo '<span class="bn-layout-tag">Slider · ' . count($slider) . ' ảnh</span>';
    } else {
        echo '<span class="bn-layout-empty">Slider trống</span>';
    }
    echo '</div><div class="bn-layout-side">';
    for ($i = 0; $i < BN_SO_BANNER_PHU; $i++) {
        $r = $side[$i] ?? null;
        echo '<div class="bn-layout-cell">' . ($r
            ? '<img src="' . $e(db_url_anh($r['image_url'])) . '" alt=""><span class="bn-layout-tag">Ô ' . ($i + 1) . '</span>'
            : '<span class="bn-layout-empty">Ô ' . ($i + 1) . ' trống</span>') . '</div>';
    }
    echo '</div></div>';
}

/* Một nhóm banner dạng thẻ: tiêu đề, số lượng, gợi ý kích thước, nút thêm,
   rồi danh sách banner. Thứ tự ↑ ↓ chỉ đổi trong nhóm này. */
function bn_ve_bang($rows, $viTri, $tieuDeNhom, $moTaNhom)
{
    $viTri = bn_chuan_hoa_vi_tri($viTri);
    $e = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
    $laPhu = $viTri === 'side';
    $demNhan = $laPhu
        ? min(count($rows), BN_SO_BANNER_PHU) . '/' . BN_SO_BANNER_PHU . ' ô đang dùng'
        : count($rows) . ' ảnh';
    $choThem = !$laPhu || count($rows) < BN_SO_BANNER_PHU;

    echo '<section class="bn-group bn-group-' . $viTri . '">';
    echo '<header class="bn-group-head"><div>'
        . '<h3 class="bn-group-title">' . $e($tieuDeNhom) . ' <span class="bn-badge">' . $e($demNhan) . '</span></h3>'
        . '<p class="bn-group-desc">' . $e($moTaNhom) . '</p></div>'
        . ($choThem ? '<a class="btn btn-primary btn-small" href="/admin/banner/add.php?vi_tri=' . $viTri . '">' . bn_icon('them') . 'Thêm banner</a>' : '')
        . '</header>';
    if ($laPhu && count($rows) > BN_SO_BANNER_PHU) {
        echo '<p class="bn-warn">Có ' . (count($rows) - BN_SO_BANNER_PHU) . ' banner không hiển thị vì trang chủ chỉ có ' . BN_SO_BANNER_PHU . ' ô. Dùng nút ↑ ↓ để đưa banner muốn hiện lên đầu.</p>';
    }

    if (!$rows) {
        echo '<a class="bn-empty" href="/admin/banner/add.php?vi_tri=' . $viTri . '">' . bn_icon('anh')
            . '<b>Chưa có banner nào</b><span>Bấm để thêm banner đầu tiên cho nhóm này</span></a></section>';
        return;
    }

    $tongSlider = $viTri === 'slider' ? count($rows) : 0;
    echo '<ol class="bn-list">';
    foreach ($rows as $i => $r) {
        $id = (int)$r['banner_id'];
        $coTieuDe = (string)$r['title'] !== '';
        $tenHienThi = $coTieuDe ? (string)$r['title'] : 'Banner ' . ($i + 1);
        $dangHien = !$laPhu || $i < BN_SO_BANNER_PHU;
        $laSliderCuoi = $viTri === 'slider' && $tongSlider <= 1;
        $lienKet = (string)$r['link_url'];
        $suaUrl = '/admin/banner/edit.php?id=' . $id;
        echo '<li class="bn-item' . ($dangHien ? '' : ' bn-item-an') . '" data-id="' . $id . '">';
        echo '<span class="bn-pos" title="Vị trí hiển thị">' . ($i + 1) . '</span>';
        echo '<a class="bn-media" href="' . $suaUrl . '" title="Sửa banner"><img src="' . $e(db_url_anh($r['image_url'])) . '" alt="' . $e($tenHienThi) . '" loading="lazy"></a>';
        echo '<div class="bn-info">';
        echo '<a class="bn-name" href="' . $suaUrl . '">' . $e($tenHienThi) . '</a>';
        echo '<div class="bn-meta">'
            . ($dangHien ? '<span class="bn-status bn-status-on">Đang hiển thị</span>' : '<span class="bn-status bn-status-off">Không hiển thị</span>')
            . (!$coTieuDe ? '<span class="bn-status bn-status-warn" title="Tiêu đề dùng làm văn bản thay thế (alt) cho ảnh">Thiếu tiêu đề</span>' : '')
            . '</div>';
        echo '<div class="bn-link">' . bn_icon('link') . ($lienKet !== ''
            ? '<a href="' . $e($lienKet) . '" target="_blank" rel="noopener" title="' . $e($lienKet) . '">' . $e(mb_strimwidth($lienKet, 0, 48, '…')) . '</a>'
            : '<span>Không có liên kết</span>') . '</div>';
        echo '</div>';
        echo '<div class="bn-actions">'
            . '<form method="post"><input type="hidden" name="hanhDong" value="len"><input type="hidden" name="id" value="' . $id . '"><button type="submit" class="btn-icon"' . ($i === 0 ? ' disabled' : '') . ' aria-label="Đưa lên trên" title="Đưa lên trên">' . bn_icon('len') . '</button></form>'
            . '<form method="post"><input type="hidden" name="hanhDong" value="xuong"><input type="hidden" name="id" value="' . $id . '"><button type="submit" class="btn-icon"' . ($i === count($rows) - 1 ? ' disabled' : '') . ' aria-label="Đưa xuống dưới" title="Đưa xuống dưới">' . bn_icon('xuong') . '</button></form>'
            . '<a class="btn-icon" href="' . $suaUrl . '" aria-label="Sửa" title="Sửa">' . bn_icon('sua') . '</a>'
            . '<form method="post" class="form-xoa-banner" data-ten="' . $e($tenHienThi) . '"><input type="hidden" name="hanhDong" value="xoa"><input type="hidden" name="id" value="' . $id . '">'
            . '<button type="submit" class="btn-icon btn-icon-xoa"' . ($laSliderCuoi ? ' disabled title="Slider cần ít nhất 1 ảnh"' : ' title="Xóa"') . ' aria-label="Xóa">' . bn_icon('xoa') . '</button></form>'
            . '</div>';
        echo '</li>';
    }
    echo '</ol></section>';
}

// Xử lý thêm/sửa/xóa/sắp xếp TRƯỚC khi xuất HTML (để redirect không bị "headers already sent")
if ($daDangNhap && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $pdo = db_pdo();
    $hanhDong = tham_so($_POST, 'hanhDong');
    $tieuDe = trim(tham_so($_POST, 'tieu_de'));
    $url = bn_chuan_hoa_url(tham_so($_POST, 'url'));
    $coLienKet = array_key_exists('lien_ket', $_POST);
    $lienKet = trim(tham_so($_POST, 'lien_ket'));
    $viTri = bn_chuan_hoa_vi_tri(tham_so($_POST, 'vi_tri', 'slider'));

    if ($hanhDong === 'them') {
        if ($url === '') {
            bn_redirect('?loi=' . urlencode('Hãy chọn hoặc nhập đường dẫn ảnh banner.'));
        }
        if (!bn_url_hop_le($url) || !bn_url_hop_le($lienKet)) {
            bn_redirect('?loi=' . urlencode('Đường dẫn không hợp lệ.'));
        }
        // Xếp cuối đúng nhóm được chọn (slider/side tính riêng)
        $stmtMax = $pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) FROM banners WHERE position = ?");
        $stmtMax->execute([$viTri]);
        $max = (int)$stmtMax->fetchColumn();
        $pdo->prepare("INSERT INTO banners (title, image_url, link_url, position, sort_order) VALUES (?, ?, ?, ?, ?)")
            ->execute([$tieuDe, db_ten_anh($url, $tieuDe), $lienKet, $viTri, $max + 10]);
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
        $stmtCu = $pdo->prepare("SELECT position, link_url FROM banners WHERE banner_id = ?");
        $stmtCu->execute([$id]);
        $banCu = $stmtCu->fetch();
        if (!$banCu) {
            bn_redirect('?loi=' . urlencode('Không tìm thấy banner cần sửa.'));
        }
        if (!$coLienKet) {
            $lienKet = (string)$banCu['link_url']; // form không gửi ô liên kết: giữ nguyên
        }
        // Không cho chuyển ảnh slider cuối cùng sang nhóm khác (slider sẽ trống)
        if (bn_chuan_hoa_vi_tri($banCu['position'] ?? 'slider') === 'slider' && $viTri !== 'slider'
            && (int)$pdo->query("SELECT COUNT(*) FROM banners WHERE position = 'slider'")->fetchColumn() <= 1) {
            bn_redirect('?loi=' . urlencode('Slider cần ít nhất 1 ảnh, không chuyển ảnh này sang nhóm khác được.'));
        }
        if (bn_chuan_hoa_vi_tri($banCu['position'] ?? 'slider') !== $viTri) {
            // Đổi nhóm: xếp cuối nhóm mới, giữ nguyên thứ tự trong nhóm cũ không đổi
            $stmtMax = $pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) FROM banners WHERE position = ?");
            $stmtMax->execute([$viTri]);
            $max = (int)$stmtMax->fetchColumn();
            $pdo->prepare("UPDATE banners SET title = ?, image_url = ?, link_url = ?, position = ?, sort_order = ? WHERE banner_id = ?")
                ->execute([$tieuDe, db_ten_anh($url, $tieuDe), $lienKet, $viTri, $max + 10, $id]);
        } else {
            $pdo->prepare("UPDATE banners SET title = ?, image_url = ?, link_url = ? WHERE banner_id = ?")
                ->execute([$tieuDe, db_ten_anh($url, $tieuDe), $lienKet, $id]);
        }
        bn_redirect('?ok=sua');
    }

    if ($hanhDong === 'xoa') {
        $id = (int)($_POST['id'] ?? 0);
        $stmtXoa = $pdo->prepare("SELECT position FROM banners WHERE banner_id = ?");
        $stmtXoa->execute([$id]);
        $viTriXoa = $stmtXoa->fetchColumn();
        if ($viTriXoa !== false && bn_chuan_hoa_vi_tri($viTriXoa) === 'slider'
            && (int)$pdo->query("SELECT COUNT(*) FROM banners WHERE position = 'slider'")->fetchColumn() <= 1) {
            bn_redirect('?loi=' . urlencode('Slider cần ít nhất 1 ảnh. Hãy thêm ảnh khác trước khi xóa ảnh này.'));
        }
        $pdo->prepare("DELETE FROM banners WHERE banner_id = ?")->execute([$id]);
        bn_redirect('?ok=xoa');
    }

    if ($hanhDong === 'len' || $hanhDong === 'xuong') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT * FROM banners WHERE banner_id = ?");
        $stmt->execute([$id]);
        $cu = $stmt->fetch();
        if ($cu) {
            // Chỉ đổi thứ tự với banner cùng nhóm (slider/side tách riêng)
            $viTriCu = bn_chuan_hoa_vi_tri($cu['position'] ?? 'slider');
            if ($hanhDong === 'len') {
                $nb = $pdo->prepare(
                    "SELECT * FROM banners
                     WHERE position = ? AND (sort_order < ? OR (sort_order = ? AND banner_id < ?))
                     ORDER BY sort_order DESC, banner_id DESC LIMIT 1"
                );
                $nb->execute([$viTriCu, $cu['sort_order'], $cu['sort_order'], $id]);
            } else {
                $nb = $pdo->prepare(
                    "SELECT * FROM banners
                     WHERE position = ? AND (sort_order > ? OR (sort_order = ? AND banner_id > ?))
                     ORDER BY sort_order ASC, banner_id ASC LIMIT 1"
                );
                $nb->execute([$viTriCu, $cu['sort_order'], $cu['sort_order'], $id]);
            }
            $ke = $nb->fetch();
            if ($ke) {
                $pdo->prepare("UPDATE banners SET sort_order = ? WHERE banner_id = ?")
                    ->execute([$ke['sort_order'], $cu['banner_id']]);
                $pdo->prepare("UPDATE banners SET sort_order = ? WHERE banner_id = ?")
                    ->execute([$cu['sort_order'], $ke['banner_id']]);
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
<section id="tab-banner" class="panel bn-page">
    <div class="bn-page-head">
        <div>
            <h2>Banner trang chủ</h2>
            <p class="hint-inline">Quản lý ảnh slider và 3 banner phụ ở đầu trang chủ.</p>
        </div>
        <a class="btn" href="/" target="_blank" rel="noopener"><?= bn_icon('mat') ?>Xem trang chủ</a>
    </div>

    <?php
  $thongBaoOk = [
      'them' => 'Đã thêm banner mới.',
      'sua' => 'Đã cập nhật banner.',
      'xoa' => 'Đã xóa banner.',
      'thuTu' => 'Đã đổi thứ tự banner.',
  ];
  $okKey = tham_so($_GET, 'ok');
  if (isset($thongBaoOk[$okKey])) {
      echo '<p class="cat-success">' . htmlspecialchars($thongBaoOk[$okKey]) . '</p>';
  }
  bn_hien_loi();

  $pdo = db_pdo();
  $dsSlider = lay_banners($pdo, 'slider');
  $dsSide = lay_banners($pdo, 'side');
  bn_ve_so_do($dsSlider, $dsSide);
  bn_ve_bang(
      $dsSlider,
      'slider',
      'Slider chính',
      'Ảnh lớn bên trái, tự chuyển lần lượt theo thứ tự dưới đây. Kích thước khuyên dùng 1600 × 1000 px (tỉ lệ 8:5).'
  );
  bn_ve_bang(
      $dsSide,
      'side',
      'Banner phụ',
      BN_SO_BANNER_PHU . ' ô xếp dọc ở cột phải, theo thứ tự từ trên xuống. Kích thước khuyên dùng 800 × 330 px.'
  );
  ?>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>