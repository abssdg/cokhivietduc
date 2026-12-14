<?php
$tieuDeTrang = 'Tổng quan - Quản trị Inox Việt Đức';
$mucDangXem = 'overview';
require __DIR__ . '/includes/header.php';
?>
<?php if ($daDangNhap): ?>
<section id="tab-overview">
  <div class="dash-head">
    <div>
      <h1>Tổng quan</h1>
      <p>Báo cáo hoạt động website Inox Việt Đức</p>
    </div>
    <button type="button" id="btnReloadData" class="reload-btn">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 12a8 8 0 11-2.34-5.66"/><path d="M20 3v5h-5"/></svg>
      Tải lại dữ liệu
    </button>
  </div>

  <div class="kpi-grid">
    <div class="kpi">
      <div class="kpi-top">
        <span class="kpi-icon i-red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M21 8l-9-5-9 5v8l9 5 9-5V8z"/><path d="M3 8l9 5 9-5"/><path d="M12 13v8"/></svg></span>
        <span class="pill" id="trendSP">–</span>
      </div>
      <div class="kpi-num" id="statSP">–</div>
      <div class="kpi-label">Tổng sản phẩm</div>
    </div>
    <div class="kpi">
      <div class="kpi-top">
        <span class="kpi-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4"/><path d="M9.5 12h6M9.5 16h6"/></svg></span>
        <span class="pill" id="trendBV">–</span>
      </div>
      <div class="kpi-num" id="statBV">–</div>
      <div class="kpi-label">Bài viết</div>
    </div>
    <div class="kpi">
      <div class="kpi-top">
        <span class="kpi-icon i-amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M12 2.6l2.9 5.9 6.5.9-4.7 4.5 1.1 6.4L12 17.2l-5.8 3.1 1.1-6.4L2.6 9.4l6.5-.9z"/></svg></span>
        <span class="pill neutral" id="trendNoiBat">–</span>
      </div>
      <div class="kpi-num" id="statNoiBat">–</div>
      <div class="kpi-label">Sản phẩm nổi bật</div>
    </div>
    <div class="kpi">
      <div class="kpi-top">
        <span class="kpi-icon i-green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="8" height="11" rx="1.5"/><rect x="13" y="3" width="8" height="6" rx="1.5"/><rect x="13" y="11" width="8" height="10" rx="1.5"/><rect x="3" y="16" width="8" height="5" rx="1.5"/></svg></span>
        <span class="pill neutral" id="trendDanhMuc">–</span>
      </div>
      <div class="kpi-num" id="statDanhMuc">–</div>
      <div class="kpi-label">Danh mục</div>
    </div>
  </div>

  <div class="chart-row">
    <div class="dash-card chart-line-card">
      <h3>Bài viết tích luỹ theo tháng</h3>
      <p class="card-sub" id="dashLineTong">Đang tải…</p>
      <div id="dashLineChart" class="line-chart"><p class="empty">Đang tải…</p></div>
    </div>
    <div class="dash-card">
      <h3>Sản phẩm theo danh mục</h3>
      <div id="dashPie" class="chart-pie"></div>
      <div id="dashPieLegend" class="chart-legend"></div>
    </div>
    <div class="dash-card">
      <h3>Chuyên mục tin tức</h3>
      <div id="dashDonut" class="chart-pie">
        <span class="donut-hole"><b id="dashDonutTong">–</b><small>bài viết</small></span>
      </div>
      <div id="dashDonutLegend" class="chart-legend"></div>
    </div>
  </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
