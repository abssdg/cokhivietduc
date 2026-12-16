<?php /** @var bool $daDangNhap  Khai báo ở header.php */ ?>
<?php if ($daDangNhap): ?>
</main>
</div>
</div>
<?php endif; ?>

<div id="confirmModal" class="modal" hidden>
    <div class="modal-card">
        <p id="confirmText"></p>
        <div class="form-actions">
            <button type="button" id="confirmYes" class="btn btn-danger">Đồng ý</button>
            <button type="button" id="confirmNo" class="btn">Hủy</button>
        </div>
    </div>
</div>

<div id="toast" class="toast" hidden></div>

<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js" defer></script>
<script src="/assets/js/site-data.js?v=19" defer></script>
<?php
// common.js dùng chung; phần riêng của mỗi mục nằm ở assets/js/admin/<mục>.js
$dsJs = ['common'];
$muc = $mucDangXem ?? '';
if ($muc !== '' && is_file(__DIR__ . '/../../assets/js/admin/' . $muc . '.js')) {
    $dsJs[] = $muc;
}
foreach ($dsJs as $js): ?>
<script src="/assets/js/admin/<?= htmlspecialchars($js) ?>.js?v=55" defer></script>
<?php endforeach; ?>
</body>

</html>