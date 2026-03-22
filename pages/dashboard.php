<?php
$pageTitle = 'Smart Verification Dashboard';
$pageKey = 'dashboard';
require_once __DIR__ . '/layout_top.php';
?>
<section class="hero-panel reveal-up">
  <div>
    <p class="eyebrow">Final Year Project</p>
    <h1 class="display-6 fw-bold">Smart Voter Verification System using RFID and AI-based Risk Analysis</h1>
    <p class="lead mb-0">Decision support only: this system highlights risks. Final voting approval must always remain human-based.</p>
  </div>
</section>

<section class="row g-4 mt-2">
  <div class="col-lg-3 col-md-6">
    <div class="metric-card stat-card stat-blue reveal-up delay-1">
      <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
      <p>Total Voters</p>
      <h3 id="statTotal">0</h3>
    </div>
  </div>
  <div class="col-lg-3 col-md-6">
    <div class="metric-card stat-card stat-green reveal-up delay-2">
      <div class="stat-icon"><i class="bi bi-patch-check-fill"></i></div>
      <p>Verified Profiles</p>
      <h3 id="statVerified">0</h3>
    </div>
  </div>
  <div class="col-lg-3 col-md-6">
    <div class="metric-card stat-card stat-amber reveal-up delay-3">
      <div class="stat-icon"><i class="bi bi-flag-fill"></i></div>
      <p>Flagged Scans</p>
      <h3 id="statFlagged">0</h3>
    </div>
  </div>
  <div class="col-lg-3 col-md-6">
    <div class="metric-card stat-card stat-cyan reveal-up delay-4">
      <div class="stat-icon"><i class="bi bi-activity"></i></div>
      <p>Today Scans</p>
      <h3 id="statTodayScans">0</h3>
    </div>
  </div>
</section>

<section class="row g-4 mt-1">
  <div class="col-lg-4 col-md-6">
    <div class="metric-card stat-card stat-violet reveal-up delay-2">
      <div class="stat-icon"><i class="bi bi-person-exclamation"></i></div>
      <p>Unknown UID Scans</p>
      <h3 id="statUnknownScans">0</h3>
    </div>
  </div>
  <div class="col-lg-4 col-md-6">
    <div class="metric-card stat-card stat-rose reveal-up delay-3">
      <div class="stat-icon"><i class="bi bi-exclamation-triangle-fill"></i></div>
      <p>High Risk Events</p>
      <h3 id="statHighRisk">0</h3>
    </div>
  </div>
  <div class="col-lg-4 col-md-12">
    <div class="metric-card stat-card stat-indigo reveal-up delay-4">
      <div class="stat-icon"><i class="bi bi-cpu-fill"></i></div>
      <p>Active Model</p>
      <h3>Rule-based AI v1</h3>
    </div>
  </div>
</section>

<section class="row g-4 mt-1">
  <div class="col-lg-5">
    <div class="glass-panel reveal-up delay-2">
      <h5>RFID Scan Simulator</h5>
      <p class="text-muted small">ESP32 will send UID directly to API in production. Use this for testing.</p>
      <form id="scanForm" class="d-flex gap-2">
        <input type="text" id="uidInput" class="form-control" maxlength="32" placeholder="Enter RFID UID (hex)">
        <button type="submit" class="btn btn-signal">Scan</button>
      </form>
      <p class="small mt-2 mb-0">API route: POST ../api.php?action=scan</p>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="glass-panel reveal-up delay-3">
      <h5>Latest Scan Result</h5>
      <div id="latestScanCard" class="latest-scan-empty">No scan yet. Tap RFID card to begin.</div>
    </div>
  </div>
</section>

<section class="glass-panel reveal-up delay-4 mt-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0">Risk Analytics Snapshot</h5>
    <small class="text-muted">Auto-derived from recent scan logs</small>
  </div>
  <div class="analytics-list">
    <div class="analytics-item">
      <div class="label-row"><span>Low Risk</span><span id="riskLowPct">0%</span></div>
      <div class="analytics-track"><div id="riskLowBar" class="analytics-fill fill-low"></div></div>
    </div>
    <div class="analytics-item">
      <div class="label-row"><span>Medium Risk</span><span id="riskMediumPct">0%</span></div>
      <div class="analytics-track"><div id="riskMediumBar" class="analytics-fill fill-medium"></div></div>
    </div>
    <div class="analytics-item">
      <div class="label-row"><span>High Risk</span><span id="riskHighPct">0%</span></div>
      <div class="analytics-track"><div id="riskHighBar" class="analytics-fill fill-high"></div></div>
    </div>
  </div>
</section>

<section class="row g-4 mt-1">
  <div class="col-lg-4">
    <div class="glass-panel reveal-up delay-1 chart-panel">
      <div class="chart-head">
        <h6 class="mb-0">Risk Distribution</h6>
        <small class="text-muted">From live scan logs</small>
      </div>
      <div class="chart-canvas-wrap">
        <canvas id="riskDonutChart"></canvas>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="glass-panel reveal-up delay-2 chart-panel">
      <div class="chart-head">
        <h6 class="mb-0">Scan Activity Trend</h6>
        <small class="text-muted">Last 7 days</small>
      </div>
      <div class="chart-canvas-wrap">
        <canvas id="scanTrendChart"></canvas>
      </div>
    </div>
  </div>
</section>

<section class="row g-4 mt-1 mb-2">
  <div class="col-lg-6">
    <div class="glass-panel reveal-up delay-3 chart-panel">
      <div class="chart-head">
        <h6 class="mb-0">Top Cities by Voters</h6>
        <small class="text-muted">Registry distribution</small>
      </div>
      <div class="chart-canvas-wrap">
        <canvas id="cityBarChart"></canvas>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="glass-panel reveal-up delay-4 chart-panel">
      <div class="chart-head">
        <h6 class="mb-0">Gender Split</h6>
        <small class="text-muted">Voter demographics</small>
      </div>
      <div class="chart-canvas-wrap">
        <canvas id="genderPieChart"></canvas>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
