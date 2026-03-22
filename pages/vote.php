<?php
$pageTitle = 'Vote Booth Verification';
$pageKey = 'vote';
require_once __DIR__ . '/layout_top.php';
?>
<section class="hero-panel reveal-up">
  <div>
    <p class="eyebrow">Voting Booth Mode</p>
    <h1 class="display-6 fw-bold">Face Presence + RFID Verification</h1>
    <p class="lead mb-0">Camera confirms face presence. Then voter taps RFID card. System returns advisory eligibility from database checks.</p>
  </div>
</section>

<section class="row g-4 mt-2">
  <div class="col-lg-7">
    <div class="glass-panel reveal-up delay-1 vote-camera-panel">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <h5 class="mb-0">Face Recognition Preview</h5>
        <span class="live-indicator"><span class="live-dot"></span>Camera Live</span>
      </div>
      <div class="face-stage" id="faceStage">
        <video id="voteCamera" autoplay muted playsinline></video>
        <div class="scan-frame"></div>
        <div class="scan-line"></div>
        <div class="dot-grid" id="dotGrid"></div>
      </div>
      <p class="small text-muted mb-0 mt-2">Allow camera permission. Animated dot matrix simulates facial landmark analysis.</p>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="glass-panel reveal-up delay-2 vote-status-panel">
      <h5>RFID Tap & Eligibility</h5>
      <div class="vote-steps mt-3">
        <div class="step-item active" id="stepFace">1. Face detected</div>
        <div class="step-item" id="stepTap">2. Tap RFID card</div>
        <div class="step-item" id="stepResult">3. Advisory eligibility shown</div>
      </div>

      <div id="voteCarousel" class="carousel slide vote-carousel mt-3" data-bs-interval="false" data-bs-touch="false" data-bs-wrap="false">
        <div class="carousel-inner">
          <div class="carousel-item active">
            <div class="vote-prompt">Step 1: Detecting face presence from camera feed...</div>
            <div class="latest-scan-empty mt-3">Please keep your face inside the scanning frame.</div>
          </div>

          <div class="carousel-item">
            <div id="votePrompt" class="vote-prompt">Step 2: Tap RFID card to continue.</div>
            <div class="latest-scan-empty mt-3">Waiting for RFID tap from device...</div>
          </div>

          <div class="carousel-item">
            <div id="voteResultCard" class="latest-scan-empty">No card scanned yet.</div>

            <div class="mt-3">
              <h6 class="mb-2">Candidate List</h6>
              <div id="candidateList" class="candidate-list">
                <div class="latest-scan-empty">Tap RFID card to unlock voting options.</div>
              </div>
            </div>

            <div class="mt-3">
              <h6 class="mb-2">Vote Receipt</h6>
              <div id="voteReceipt" class="latest-scan-empty">No vote cast yet.</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
