<?php
/* Hàm dùng chung cho các trang banner (index.php, add.php, edit.php) */
if (realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) { http_response_code(404); exit; }

require_once __DIR__ . '/../../lib/db.php';

// Số banner phụ thực sự hiển thị trên trang chủ (xem page/trangchu.php)
const BN_SO_BANNER_PHU = 3;

function bn_redirect($qs)
{
    // Lỗi được giữ trong session (flash) thay vì đưa nội dung lên URL,
    // để không ai gửi link kèm câu thông báo tuỳ ý vào trang quản trị.
    if (strpos($qs, '?loi=') === 0) {
        $_SESSION['flash_loi'] = urldecode(substr($qs, 5));
        // Lỗi khi gửi từ trang thêm/sửa: quay lại đúng trang đó, giữ nội dung đã nhập
        $quayLai = tham_so($_POST, 'quay_lai');
        if ($quayLai === 'them' || $quayLai === 'sua') {
            $_SESSION['bn_nhap_cu'] = [
                'tieu_de' => tham_so($_POST, 'tieu_de'),
                'url' => tham_so($_POST, 'url'),
                'lien_ket' => tham_so($_POST, 'lien_ket'),
                'vi_tri' => bn_chuan_hoa_vi_tri(tham_so($_POST, 'vi_tri')),
            ];
            header('Location: /admin/banner/' . ($quayLai === 'sua'
                ? 'edit.php?id=' . (int)tham_so($_POST, 'id')
                : 'add.php?vi_tri=' . bn_chuan_hoa_vi_tri(tham_so($_POST, 'vi_tri'))));
            exit;
        }
        $qs = '?loi=1';
    }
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
        ? 'Banner phụ bên phải'
        : 'Slider chính';
}

/* Hiện câu lỗi đã lưu tạm trong session (nếu có) rồi xoá */
function bn_hien_loi()
{
    if (!empty($_SESSION['flash_loi'])) {
        echo '<p class="error">' . htmlspecialchars((string)$_SESSION['flash_loi']) . '</p>';
        unset($_SESSION['flash_loi']);
    }
}

/* Kích thước khuyên dùng theo vị trí (cũng dùng ở admin/banner.js để kiểm tra ảnh) */
const BN_KICH_THUOC = ['slider' => [1600, 1000], 'side' => [800, 330]];

/* Đầu trang thêm/sửa: đường dẫn quay lại + tiêu đề */
function bn_dau_trang($tieuDe, $moTa)
{
    ?>
    <nav class="bn-crumb" aria-label="Đường dẫn"><a href="/admin/banner/">Banner trang chủ</a><span aria-hidden="true">›</span><span><?= htmlspecialchars($tieuDe) ?></span></nav>
    <div class="bn-page-head">
        <div>
            <h2><?= htmlspecialchars($tieuDe) ?></h2>
            <p class="hint-inline"><?= htmlspecialchars($moTa) ?></p>
        </div>
    </div>
    <?php
}

/* Form thêm/sửa banner dùng chung cho add.php và edit.php.
   $bn = dòng banner đang sửa (null khi thêm mới). */
function bn_ve_form($bn, $viTriMacDinh, $soAnhSlider)
{
    $laSua = $bn !== null;
    $cu = $_SESSION['bn_nhap_cu'] ?? null;
    unset($_SESSION['bn_nhap_cu']);
    $gt = [
        'tieu_de' => (string)($cu['tieu_de'] ?? ($bn['title'] ?? '')),
        'url' => (string)($cu['url'] ?? db_url_anh($bn['image_url'] ?? '')),
        'lien_ket' => (string)($cu['lien_ket'] ?? ($bn['link_url'] ?? '')),
        'vi_tri' => bn_chuan_hoa_vi_tri($cu['vi_tri'] ?? ($bn['position'] ?? $viTriMacDinh)),
    ];
    $e = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
    $laSliderCuoi = $laSua && bn_chuan_hoa_vi_tri($bn['position'] ?? 'slider') === 'slider' && $soAnhSlider <= 1;
    $kt = BN_KICH_THUOC[$gt['vi_tri']];
    $luaChon = [
        'slider' => ['Slider chính', 'Ảnh lớn bên trái, tự chuyển', '1600 × 1000 px'],
        'side' => ['Banner phụ', BN_SO_BANNER_PHU . ' ô nhỏ ở cột phải', '800 × 330 px'],
    ];
    ?>
    <form method="post" action="/admin/banner/" id="bnForm" class="bn-editor" data-vi-tri="<?= $gt['vi_tri'] ?>"
          data-kt-slider="<?= implode('x', BN_KICH_THUOC['slider']) ?>" data-kt-side="<?= implode('x', BN_KICH_THUOC['side']) ?>">
        <input type="hidden" name="hanhDong" value="<?= $laSua ? 'sua' : 'them' ?>">
        <input type="hidden" name="quay_lai" value="<?= $laSua ? 'sua' : 'them' ?>">
        <?php if ($laSua): ?><input type="hidden" name="id" value="<?= (int)$bn['banner_id'] ?>"><?php endif; ?>

        <div class="bn-editor-grid">
            <div class="bn-card bn-card-media">
                <div class="bn-card-head">
                    <h3>Ảnh banner <span class="bn-req" aria-hidden="true">*</span></h3>
                    <span class="bn-chip" id="bnSizeHint">Khuyên dùng <?= $kt[0] ?> × <?= $kt[1] ?> px</span>
                </div>
                <label class="bn-drop<?= $gt['url'] === '' ? ' is-empty' : '' ?>" id="bnDrop" for="bnFile">
                    <img id="bnPreview" src="<?= $e($gt['url']) ?>" alt=""<?= $gt['url'] === '' ? ' hidden' : '' ?>>
                    <span class="bn-drop-empty">
                        <svg viewBox="0 0 24 24" width="36" height="36" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4M7 9l5-5 5 5"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>
                        <b>Kéo thả ảnh vào đây</b>
                        <span>hoặc <u>chọn từ máy</u> · JPG, PNG, WebP, GIF · tối đa 5MB</span>
                    </span>
                    <span class="bn-drop-change">Đổi ảnh</span>
                    <span class="bn-drop-loading" aria-hidden="true"><i></i>Đang tải ảnh lên…</span>
                </label>
                <input type="file" id="bnFile" class="bn-file" accept="image/jpeg,image/png,image/webp,image/gif" aria-label="Chọn ảnh banner">
                <p class="bn-img-info" id="bnImgInfo" aria-live="polite"></p>
                <label class="bn-field">
                    <span class="bn-label">Hoặc dùng đường dẫn ảnh có sẵn</span>
                    <input type="text" name="url" id="bnUrl" maxlength="500" value="<?= $e($gt['url']) ?>" placeholder="/uploads/anh-banner.webp" required>
                </label>
            </div>

            <div class="bn-side-col">
                <fieldset class="bn-card">
                    <legend class="bn-card-head"><h3>Vị trí hiển thị</h3></legend>
                    <div class="bn-pos-opts">
                        <?php foreach ($luaChon as $v => [$ten, $moTa, $kich]):
                            $khoa = $laSliderCuoi && $v === 'side'; ?>
                        <label class="bn-pos-opt<?= $khoa ? ' is-disabled' : '' ?>">
                            <input type="radio" name="vi_tri" value="<?= $v ?>"<?= $gt['vi_tri'] === $v ? ' checked' : '' ?><?= $khoa ? ' disabled' : '' ?>>
                            <span class="bn-pos-art bn-pos-art-<?= $v ?>" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
                            <span class="bn-pos-text"><b><?= $e($ten) ?></b><small><?= $e($moTa) ?> · <?= $e($kich) ?></small></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($laSliderCuoi): ?><p class="bn-note">Đây là ảnh slider duy nhất nên không chuyển sang banner phụ được.</p><?php endif; ?>
                </fieldset>

                <div class="bn-card">
                    <div class="bn-card-head"><h3>Thông tin</h3></div>
                    <label class="bn-field">
                        <span class="bn-label">Tiêu đề <span class="bn-count" id="bnTieuDeDem"><?= mb_strlen($gt['tieu_de']) ?>/150</span></span>
                        <input type="text" name="tieu_de" id="bnTieuDe" maxlength="150" value="<?= $e($gt['tieu_de']) ?>" placeholder="VD: Cột cờ inox 304 giá xưởng">
                        <small class="bn-hint">Dùng làm văn bản thay thế (alt) cho ảnh và đặt tên file khi tải ảnh lên, tốt cho SEO.</small>
                    </label>
                    <label class="bn-field">
                        <span class="bn-label">Liên kết khi bấm vào</span>
                        <input type="text" name="lien_ket" id="bnLienKet" maxlength="500" value="<?= $e($gt['lien_ket']) ?>" placeholder="/danh-muc/cot-co-inox hoặc https://...">
                        <small class="bn-hint">Không bắt buộc. Để trống nếu banner chỉ để hiển thị.</small>
                    </label>
                </div>
            </div>
        </div>

        <div class="bn-actionbar">
            <span class="bn-actionbar-note" id="bnTrangThai"><?= $laSua ? 'Chưa có thay đổi' : 'Banner mới sẽ được xếp cuối nhóm đã chọn' ?></span>
            <a href="/admin/banner/" class="btn">Hủy</a>
            <button type="submit" id="bnSubmitBtn" class="btn btn-primary"><?= $laSua ? 'Lưu thay đổi' : 'Thêm banner' ?></button>
        </div>
    </form>
    <?php if ($laSua): ?>
    <div class="bn-card bn-danger">
        <div>
            <h3>Xóa banner</h3>
            <p><?= $laSliderCuoi ? 'Slider cần ít nhất 1 ảnh. Hãy thêm ảnh khác trước khi xóa ảnh này.' : 'Banner sẽ bị gỡ khỏi trang chủ. Hành động này không thể hoàn tác.' ?></p>
        </div>
        <form method="post" action="/admin/banner/" class="form-xoa-banner" data-ten="<?= $e($gt['tieu_de'] !== '' ? $gt['tieu_de'] : 'banner này') ?>">
            <input type="hidden" name="hanhDong" value="xoa">
            <input type="hidden" name="id" value="<?= (int)$bn['banner_id'] ?>">
            <button type="submit" class="btn btn-danger-solid"<?= $laSliderCuoi ? ' disabled' : '' ?>>Xóa banner</button>
        </form>
    </div>
    <?php endif; ?>
    <?php
}
