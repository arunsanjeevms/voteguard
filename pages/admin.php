<?php
$pageTitle = 'Admin Panel';
$pageKey = 'admin';
require_once __DIR__ . '/layout_top.php';
?>
<section class="glass-panel reveal-up">
  <h4>Admin: Add Voter Record</h4>
  <p class="text-muted small">Use this to manage voter profiles and attach RFID UID mapping.</p>

  <form id="adminForm" class="row g-3 mt-1">
    <div class="col-md-6"><input required name="name" class="form-control" placeholder="Full Name"></div>
    <div class="col-md-2"><input required type="number" name="age" class="form-control" placeholder="Age"></div>
    <div class="col-md-4"><input required name="gender" class="form-control" placeholder="Gender"></div>
    <div class="col-md-6"><input required name="address" class="form-control" placeholder="Address"></div>
    <div class="col-md-3"><input required name="city" class="form-control" placeholder="City"></div>
    <div class="col-md-3"><input required name="state" class="form-control" placeholder="State"></div>
    <div class="col-md-4"><input required name="full_id" class="form-control" placeholder="Government ID"></div>
    <div class="col-md-4"><input required name="rfid_uid" class="form-control" placeholder="RFID UID (hex)"></div>
    <div class="col-md-4"><input name="photo_url" class="form-control" placeholder="Photo URL"></div>
    <div class="col-md-4"><input required type="date" name="last_updated" class="form-control"></div>
    <div class="col-md-4"><select name="is_verified" class="form-select"><option value="0">Not Verified</option><option value="1">Verified</option></select></div>
    <div class="col-md-4 d-grid"><button class="btn btn-signal" type="submit">Save Voter</button></div>
  </form>

  <div id="adminResult" class="small mt-3"></div>
</section>

<section class="glass-panel reveal-up delay-2 mt-4">
  <h4>Map Scanned UID to Existing Voter</h4>
  <p class="text-muted small">Use this after scanning a card to bind the UID with a voter profile.</p>

  <form id="mapForm" class="row g-3 mt-1">
    <div class="col-md-4"><input required type="number" name="voter_id" class="form-control" placeholder="Voter ID"></div>
    <div class="col-md-5"><input required name="uid" id="mapUidInput" class="form-control" placeholder="Scanned UID (hex)"></div>
    <div class="col-md-3 d-grid"><button class="btn btn-signal" type="submit">Map UID</button></div>
  </form>

  <div class="d-flex flex-wrap gap-2 mt-2">
    <button id="btnUseLatestUid" class="btn btn-outline-primary btn-sm" type="button">Use Latest Scanned UID</button>
  </div>

  <div id="mapResult" class="small mt-3"></div>
</section>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
