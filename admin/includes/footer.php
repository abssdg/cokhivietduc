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
<script src="/assets/js/site-data.js?v=15" defer></script>
<script src="/assets/js/admin.js?v=46" defer></script>
</body>
</html>
