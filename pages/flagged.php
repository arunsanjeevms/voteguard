<?php
$pageTitle = 'Flagged Records';
$pageKey = 'flagged';
require_once __DIR__ . '/layout_top.php';
?>
<section class="glass-panel reveal-up">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
    <h4 class="mb-0">Risk Flagged Records</h4>
    <button id="btnDownloadCsv" class="btn btn-outline-light">Download CSV</button>
  </div>

  <div class="row g-2 mt-2">
    <div class="col-md-3"><input id="flagCity" class="form-control" placeholder="City"></div>
    <div class="col-md-3"><input id="flagState" class="form-control" placeholder="State"></div>
    <div class="col-md-2"><select id="flagGender" class="form-select"><option value="">Gender</option><option>Male</option><option>Female</option><option>Other</option></select></div>
    <div class="col-md-3"><input id="flagSearch" class="form-control" placeholder="Search"></div>
    <div class="col-md-1 d-grid"><button id="btnFlagFilter" class="btn btn-signal">Go</button></div>
  </div>
</section>

<section class="glass-panel reveal-up delay-2 mt-4">
  <div class="table-responsive">
    <table class="table table-theme" id="flaggedTable">
      <thead>
        <tr>
          <th>VoterID</th>
          <th>Name</th>
          <th>City</th>
          <th>State</th>
          <th>Gender</th>
          <th>Masked ID</th>
          <th>Risk Score</th>
          <th>Risk Level</th>
          <th>Reasons</th>
        </tr>
      </thead>
      <tbody></tbody>
    </table>
  </div>
</section>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
