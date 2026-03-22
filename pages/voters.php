<?php
$pageTitle = 'Voter Registry';
$pageKey = 'voters';
require_once __DIR__ . '/layout_top.php';
?>
<section class="glass-panel reveal-up">
  <h4>Voter Registry</h4>
  <div class="row g-2 mt-2">
    <div class="col-md-3"><input id="filterCity" class="form-control" placeholder="City"></div>
    <div class="col-md-3"><input id="filterState" class="form-control" placeholder="State"></div>
    <div class="col-md-2"><select id="filterGender" class="form-select"><option value="">Gender</option><option>Male</option><option>Female</option><option>Other</option></select></div>
    <div class="col-md-3"><input id="filterSearch" class="form-control" placeholder="Search name / UID / ID"></div>
    <div class="col-md-1 d-grid"><button id="btnVoterFilter" class="btn btn-signal">Go</button></div>
  </div>
</section>

<section class="glass-panel reveal-up delay-2 mt-4">
  <div class="table-responsive">
    <table class="table table-theme" id="votersTable">
      <thead>
        <tr>
          <th>Photo</th>
          <th>VoterID</th>
          <th>Name</th>
          <th>Age</th>
          <th>Address</th>
          <th>Masked ID</th>
          <th>RFID UID</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody></tbody>
    </table>
  </div>
</section>

<div class="modal fade" id="editVoterModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Voter</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="editVoterForm">
        <div class="modal-body">
          <input type="hidden" name="voter_id" id="edit_voter_id">
          <div class="row g-3">
            <div class="col-md-6"><input required name="name" id="edit_name" class="form-control" placeholder="Full Name"></div>
            <div class="col-md-2"><input required type="number" name="age" id="edit_age" class="form-control" placeholder="Age"></div>
            <div class="col-md-4"><input required name="gender" id="edit_gender" class="form-control" placeholder="Gender"></div>
            <div class="col-md-6"><input required name="address" id="edit_address" class="form-control" placeholder="Address"></div>
            <div class="col-md-3"><input required name="city" id="edit_city" class="form-control" placeholder="City"></div>
            <div class="col-md-3"><input required name="state" id="edit_state" class="form-control" placeholder="State"></div>
            <div class="col-md-4"><input name="full_id" id="edit_full_id" class="form-control" placeholder="New Full ID (optional)"></div>
            <div class="col-md-4"><input required name="rfid_uid" id="edit_rfid_uid" class="form-control" placeholder="RFID UID"></div>
            <div class="col-md-4"><input name="photo_url" id="edit_photo_url" class="form-control" placeholder="Photo URL"></div>
            <div class="col-md-4"><input required type="date" name="last_updated" id="edit_last_updated" class="form-control"></div>
            <div class="col-md-4">
              <select name="is_verified" id="edit_is_verified" class="form-select">
                <option value="0">Not Verified</option>
                <option value="1">Verified</option>
              </select>
            </div>
          </div>
          <div id="editVoterResult" class="small mt-3"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-signal">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
