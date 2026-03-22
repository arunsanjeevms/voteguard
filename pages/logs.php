<?php
$pageTitle = 'Scan Logs';
$pageKey = 'logs';
require_once __DIR__ . '/layout_top.php';
?>
<section class="glass-panel reveal-up">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
      <h4 class="mb-1">RFID Scan Logs</h4>
      <p class="text-muted small mb-0">Includes optional Already Verified signal and timestamp for auditing.</p>
    </div>
    <div class="d-flex align-items-center gap-2">
      <span class="live-indicator"><span class="live-dot"></span>Live Refresh ON</span>
      <small class="text-muted" id="lastLogsUpdate">Last update: --</small>
    </div>
  </div>
</section>

<section class="glass-panel reveal-up delay-2 mt-4">
  <div class="table-responsive">
    <table class="table table-theme" id="logsTable">
      <thead>
        <tr>
          <th>ScanID</th>
          <th>Time</th>
          <th>UID</th>
          <th>Name</th>
          <th>Risk</th>
          <th>Already Verified</th>
          <th>Reasons</th>
        </tr>
      </thead>
      <tbody></tbody>
    </table>
  </div>
</section>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
