const API_BASE = '../api.php';
const tableInstances = {};
let audioContextRef = null;
const dashboardCharts = {};

function upsertChart(key, config) {
  if (!window.Chart) return;
  if (dashboardCharts[key]) {
    dashboardCharts[key].destroy();
  }
  const canvas = document.getElementById(key);
  if (!canvas) return;
  dashboardCharts[key] = new Chart(canvas, config);
}

function normalizeDateString(dateValue) {
  const d = new Date(dateValue);
  if (Number.isNaN(d.getTime())) return null;
  return d.toISOString().slice(0, 10);
}

function buildLastSevenDaysSeries(rows) {
  const days = [];
  const counts = {};
  for (let i = 6; i >= 0; i -= 1) {
    const date = new Date();
    date.setDate(date.getDate() - i);
    const key = date.toISOString().slice(0, 10);
    days.push(key);
    counts[key] = 0;
  }

  rows.forEach((r) => {
    const key = normalizeDateString(r.scanned_at);
    if (key && counts[key] !== undefined) {
      counts[key] += 1;
    }
  });

  return {
    labels: days.map((d) => {
      const x = new Date(`${d}T00:00:00`);
      return x.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
    }),
    values: days.map((d) => counts[d]),
  };
}

function playScanBeep() {
  try {
    const AudioCtx = window.AudioContext || window.webkitAudioContext;
    if (!AudioCtx) return;

    if (!audioContextRef) {
      audioContextRef = new AudioCtx();
    }

    if (audioContextRef.state === 'suspended') {
      audioContextRef.resume();
    }

    const now = audioContextRef.currentTime;
    const oscillator = audioContextRef.createOscillator();
    const gain = audioContextRef.createGain();

    oscillator.type = 'sine';
    oscillator.frequency.setValueAtTime(880, now);

    gain.gain.setValueAtTime(0.0001, now);
    gain.gain.exponentialRampToValueAtTime(0.12, now + 0.02);
    gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.16);

    oscillator.connect(gain);
    gain.connect(audioContextRef.destination);
    oscillator.start(now);
    oscillator.stop(now + 0.17);
  } catch (err) {
    // Ignore beep errors to avoid interrupting logs updates.
  }
}

function playSuccessTone() {
  try {
    const AudioCtx = window.AudioContext || window.webkitAudioContext;
    if (!AudioCtx) return;
    if (!audioContextRef) audioContextRef = new AudioCtx();
    if (audioContextRef.state === 'suspended') audioContextRef.resume();

    const now = audioContextRef.currentTime;
    const o1 = audioContextRef.createOscillator();
    const o2 = audioContextRef.createOscillator();
    const g = audioContextRef.createGain();

    o1.type = 'triangle';
    o2.type = 'triangle';
    o1.frequency.setValueAtTime(660, now);
    o2.frequency.setValueAtTime(990, now + 0.07);

    g.gain.setValueAtTime(0.0001, now);
    g.gain.exponentialRampToValueAtTime(0.1, now + 0.03);
    g.gain.exponentialRampToValueAtTime(0.0001, now + 0.25);

    o1.connect(g);
    o2.connect(g);
    g.connect(audioContextRef.destination);
    o1.start(now);
    o1.stop(now + 0.15);
    o2.start(now + 0.08);
    o2.stop(now + 0.25);
  } catch (err) {
    // Ignore tone errors.
  }
}

function showNotify(type, message) {
  const host = document.getElementById('notifyStack');
  if (!host) return;

  const kind = ['success', 'error', 'info'].includes(type) ? type : 'info';
  const title = kind === 'success' ? 'Success' : kind === 'error' ? 'Error' : 'Info';

  const item = document.createElement('div');
  item.className = `notify-item notify-${kind}`;
  item.innerHTML = `
    <span class="notify-dot" aria-hidden="true"></span>
    <div class="notify-content">
      <div class="notify-title">${title}</div>
      <div class="notify-message">${escapeHtml(message)}</div>
    </div>
  `;

  host.prepend(item);
  while (host.children.length > 5) {
    host.removeChild(host.lastElementChild);
  }

  setTimeout(() => {
    item.classList.add('hide');
    setTimeout(() => {
      if (item.parentElement) {
        item.parentElement.removeChild(item);
      }
    }, 260);
  }, 2200);
}

function escapeHtml(text) {
  if (text === null || text === undefined) return '';
  return String(text)
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#39;');
}

function notifySuccess(message) {
  showNotify('success', message);
}

function notifyError(message) {
  showNotify('error', message);
}

function setupSidebarToggle() {
  const btn = document.getElementById('sidebarToggle');
  const sidebar = document.getElementById('sidebar');
  if (!btn || !sidebar) return;

  btn.addEventListener('click', () => {
    sidebar.classList.toggle('open');
  });
}

function riskBadge(level) {
  const norm = (level || '').toUpperCase();
  if (norm === 'HIGH') return '<span class="badge badge-risk-high">HIGH</span>';
  if (norm === 'MEDIUM') return '<span class="badge badge-risk-medium">MEDIUM</span>';
  return '<span class="badge badge-risk-low">LOW</span>';
}

function updateDataTable(selector, paging = true) {
  if (!window.jQuery || !jQuery.fn.DataTable) return;
  const key = selector;

  if (tableInstances[key]) {
    tableInstances[key].destroy();
    tableInstances[key] = null;
  }

  tableInstances[key] = jQuery(selector).DataTable({
    responsive: true,
    paging,
    searching: true,
    order: [[0, 'desc']],
    language: {
      search: 'Search:',
      lengthMenu: 'Show _MENU_',
    },
  });
}

async function apiGet(action, params = {}) {
  const url = new URL(API_BASE, window.location.href);
  url.searchParams.set('action', action);
  url.searchParams.set('_ts', String(Date.now()));
  Object.entries(params).forEach(([k, v]) => {
    if (v !== undefined && v !== null && String(v).trim() !== '') {
      url.searchParams.set(k, v);
    }
  });

  const res = await fetch(url, { cache: 'no-store' });
  return res.json();
}

async function apiPost(action, payload) {
  const url = `${API_BASE}?action=${encodeURIComponent(action)}`;
  const res = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload),
  });
  return res.json();
}

function buildLatestCard(data) {
  if (!data || !data.ok) {
    return '<div class="latest-scan-empty">Unable to fetch latest result.</div>';
  }

  if (!data.voter) {
    return `
      <div class="p-2">
        <h6 class="mb-1">Unknown RFID UID: ${escapeHtml(data.uid)}</h6>
        <p class="mb-1">${riskBadge(data.risk?.level || 'MEDIUM')} Score: ${escapeHtml(data.risk?.score || 1)}</p>
        <p class="mb-0 small text-warning">${escapeHtml((data.risk?.issues || []).join(' | '))}</p>
      </div>
    `;
  }

  const voter = data.voter;
  const issues = (data.risk?.issues || []).join(' | ');
  const verifiedTag = data.already_verified
    ? '<span class="badge text-bg-info">Already Verified</span>'
    : '<span class="badge text-bg-secondary">First Verification</span>';

  return `
    <div class="scan-card">
      <img src="${escapeHtml(voter.photo_url || 'https://placehold.co/160x160?text=Voter')}" alt="Voter Photo">
      <div>
        <h5 class="mb-1">${escapeHtml(voter.name)} ${verifiedTag}</h5>
        <p class="mb-1 small">UID: ${escapeHtml(data.uid)} | ID: ${escapeHtml(voter.masked_id || voter.partial_id || 'XXXX')}</p>
        <p class="mb-1">${riskBadge(data.risk?.level)} Score: ${escapeHtml(data.risk?.score || 0)}</p>
        <p class="mb-1 small text-warning">${escapeHtml(issues || 'No risk issue')}</p>
        <p class="mb-0 small">Decision Note: ${escapeHtml(data.decision_note || '')}</p>
      </div>
    </div>
  `;
}

function setRiskAnalytics(logRows) {
  const total = Math.max(1, logRows.length);
  const low = logRows.filter((r) => String(r.risk_level || '').toUpperCase() === 'LOW').length;
  const medium = logRows.filter((r) => String(r.risk_level || '').toUpperCase() === 'MEDIUM').length;
  const high = logRows.filter((r) => String(r.risk_level || '').toUpperCase() === 'HIGH').length;

  const lowPct = Math.round((low / total) * 100);
  const mediumPct = Math.round((medium / total) * 100);
  const highPct = Math.round((high / total) * 100);

  const lowBar = document.getElementById('riskLowBar');
  const mediumBar = document.getElementById('riskMediumBar');
  const highBar = document.getElementById('riskHighBar');

  const lowText = document.getElementById('riskLowPct');
  const mediumText = document.getElementById('riskMediumPct');
  const highText = document.getElementById('riskHighPct');

  if (lowBar) lowBar.style.width = `${lowPct}%`;
  if (mediumBar) mediumBar.style.width = `${mediumPct}%`;
  if (highBar) highBar.style.width = `${highPct}%`;

  if (lowText) lowText.textContent = `${lowPct}%`;
  if (mediumText) mediumText.textContent = `${mediumPct}%`;
  if (highText) highText.textContent = `${highPct}%`;
}

async function loadDashboard() {
  try {
    const [stats, logs, voters] = await Promise.all([
      apiGet('stats'),
      apiGet('logs'),
      apiGet('voters'),
    ]);

    if (stats.ok) {
      document.getElementById('statTotal').textContent = stats.stats.total_voters;
      document.getElementById('statVerified').textContent = stats.stats.verified_count;
      document.getElementById('statFlagged').textContent = stats.stats.flagged_scans;
    }

    if (logs.ok) {
      const logRows = logs.records || [];
      setRiskAnalytics(logRows);

      const lowCount = logRows.filter((r) => String(r.risk_level || '').toUpperCase() === 'LOW').length;
      const mediumCount = logRows.filter((r) => String(r.risk_level || '').toUpperCase() === 'MEDIUM').length;
      const highCount = logRows.filter((r) => String(r.risk_level || '').toUpperCase() === 'HIGH').length;

      const today = new Date().toISOString().slice(0, 10);
      const todayScans = logRows.filter((r) => normalizeDateString(r.scanned_at) === today).length;
      const unknownScans = logRows.filter((r) => !r.name || String(r.name).trim() === '').length;

      const statToday = document.getElementById('statTodayScans');
      const statUnknown = document.getElementById('statUnknownScans');
      const statHighRisk = document.getElementById('statHighRisk');
      if (statToday) statToday.textContent = String(todayScans);
      if (statUnknown) statUnknown.textContent = String(unknownScans);
      if (statHighRisk) statHighRisk.textContent = String(highCount);

      upsertChart('riskDonutChart', {
        type: 'doughnut',
        data: {
          labels: ['Low', 'Medium', 'High'],
          datasets: [{
            data: [lowCount, mediumCount, highCount],
            backgroundColor: ['#22c55e', '#f59e0b', '#ef4444'],
            borderColor: '#ffffff',
            borderWidth: 3,
          }],
        },
        options: {
          plugins: { legend: { position: 'bottom' } },
          maintainAspectRatio: false,
        },
      });

      const trend = buildLastSevenDaysSeries(logRows);
      upsertChart('scanTrendChart', {
        type: 'line',
        data: {
          labels: trend.labels,
          datasets: [{
            label: 'Scans',
            data: trend.values,
            borderColor: '#1479d5',
            backgroundColor: 'rgba(20,121,213,0.14)',
            fill: true,
            tension: 0.3,
            pointRadius: 3,
          }],
        },
        options: {
          maintainAspectRatio: false,
          scales: {
            y: { beginAtZero: true, ticks: { precision: 0 } },
          },
        },
      });
    }

    if (voters.ok) {
      const voterRows = voters.records || [];

      const cityMap = {};
      voterRows.forEach((v) => {
        const city = (v.city || 'Unknown').trim() || 'Unknown';
        cityMap[city] = (cityMap[city] || 0) + 1;
      });
      const cityPairs = Object.entries(cityMap).sort((a, b) => b[1] - a[1]).slice(0, 6);

      upsertChart('cityBarChart', {
        type: 'bar',
        data: {
          labels: cityPairs.map(([name]) => name),
          datasets: [{
            label: 'Voters',
            data: cityPairs.map(([, count]) => count),
            backgroundColor: ['#60a5fa', '#93c5fd', '#38bdf8', '#7dd3fc', '#22d3ee', '#67e8f9'],
            borderRadius: 8,
          }],
        },
        options: {
          maintainAspectRatio: false,
          scales: {
            y: { beginAtZero: true, ticks: { precision: 0 } },
          },
          plugins: {
            legend: { display: false },
          },
        },
      });

      const genderMap = {};
      voterRows.forEach((v) => {
        const g = (v.gender || 'Unknown').trim() || 'Unknown';
        genderMap[g] = (genderMap[g] || 0) + 1;
      });

      upsertChart('genderPieChart', {
        type: 'pie',
        data: {
          labels: Object.keys(genderMap),
          datasets: [{
            data: Object.values(genderMap),
            backgroundColor: ['#0ea5e9', '#14b8a6', '#f59e0b', '#94a3b8', '#ef4444'],
            borderColor: '#ffffff',
            borderWidth: 2,
          }],
        },
        options: {
          plugins: { legend: { position: 'bottom' } },
          maintainAspectRatio: false,
        },
      });
    }
  } catch (err) {
    notifyError('Unable to load dashboard analytics');
  }

  const form = document.getElementById('scanForm');
  const output = document.getElementById('latestScanCard');

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const uid = document.getElementById('uidInput').value.trim();
    if (!uid) {
      notifyError('Enter a UID to scan');
      return;
    }

    output.innerHTML = '<div class="latest-scan-empty">Processing scan...</div>';
    try {
      const result = await apiPost('scan', { uid });
      output.innerHTML = buildLatestCard(result);
      if (result.ok) {
        notifySuccess(`Scan processed for UID ${uid}`);
      } else {
        notifyError(result.message || 'Scan failed');
      }
    } catch (err) {
      notifyError('Scan request failed');
      output.innerHTML = '<div class="latest-scan-empty">Scan failed. Try again.</div>';
    }
  });
}

async function loadVotePage() {
  const videoEl = document.getElementById('voteCamera');
  const dotGrid = document.getElementById('dotGrid');
  const votePrompt = document.getElementById('votePrompt');
  const voteResultCard = document.getElementById('voteResultCard');
  const candidateList = document.getElementById('candidateList');
  const voteReceipt = document.getElementById('voteReceipt');
  const voteCarouselEl = document.getElementById('voteCarousel');
  const voteCarousel = voteCarouselEl ? new bootstrap.Carousel(voteCarouselEl, { interval: false, touch: false, wrap: false }) : null;
  const stepFace = document.getElementById('stepFace');
  const stepTap = document.getElementById('stepTap');
  const stepResult = document.getElementById('stepResult');

  let currentUid = '';
  let currentEligibilityStatus = '';
  let candidates = [];

  function renderCandidates(records, enabled) {
    if (!candidateList) return;
    if (!records || records.length === 0) {
      candidateList.innerHTML = '<div class="latest-scan-empty">No candidates configured.</div>';
      return;
    }

    candidateList.innerHTML = records.map((c) => `
      <div class="candidate-card">
        <div>
          <div class="d-flex align-items-center gap-2 mb-1">
            <strong>${escapeHtml(c.candidate_name)}</strong>
            <span class="candidate-symbol"><i class="bi ${escapeHtml(c.symbol_icon || 'bi-award')}"></i>${escapeHtml(c.symbol_name)}</span>
          </div>
          <div class="candidate-meta">${escapeHtml(c.party_name)}</div>
        </div>
        <button class="btn btn-signal btn-sm btn-cast-vote" data-candidate-id="${escapeHtml(c.candidate_id)}" ${enabled ? '' : 'disabled'}>Vote</button>
      </div>
    `).join('');
  }

  function renderReceipt(vote) {
    if (!voteReceipt) return;
    if (!vote) {
      voteReceipt.innerHTML = 'No vote cast yet.';
      return;
    }

    voteReceipt.innerHTML = `
      <div class="receipt-card">
        <div><strong>Candidate:</strong> ${escapeHtml(vote.candidate_name)}</div>
        <div><strong>Party:</strong> ${escapeHtml(vote.party_name)}</div>
        <div><strong>Symbol:</strong> ${escapeHtml(vote.symbol_name)}</div>
        <div><strong>Voted At:</strong> ${escapeHtml(vote.voted_at)}</div>
      </div>
    `;
  }

  function setStep(activeIndex) {
    [stepFace, stepTap, stepResult].forEach((el, idx) => {
      if (!el) return;
      el.classList.toggle('active', idx <= activeIndex);
    });
  }

  function showScreen(index) {
    if (!voteCarousel) return;
    voteCarousel.to(index);
  }

  function createDotMatrix() {
    if (!dotGrid) return;
    dotGrid.innerHTML = '';
    for (let i = 0; i < 48; i += 1) {
      const dot = document.createElement('span');
      dot.className = 'face-dot';
      dot.style.left = `${30 + Math.random() * 40}%`;
      dot.style.top = `${20 + Math.random() * 58}%`;
      dot.style.animationDelay = `${Math.random() * 1.8}s`;
      dotGrid.appendChild(dot);
    }
  }

  async function startCamera() {
    if (!videoEl || !navigator.mediaDevices?.getUserMedia) {
      votePrompt.textContent = 'Camera API not available in this browser.';
      return;
    }

    try {
      const stream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 720 } },
        audio: false,
      });
      videoEl.srcObject = stream;
      createDotMatrix();
      setStep(0);
      showScreen(0);
      setTimeout(() => {
        showScreen(1);
      }, 700);
      votePrompt.textContent = 'Face recognized. Please tap RFID card now.';
      setStep(1);
    } catch (err) {
      votePrompt.textContent = 'Camera permission denied. Allow camera and reload vote tab.';
      notifyError('Camera access denied');
    }
  }

  function renderEligibilityCard(data) {
    const e = data.eligibility || {};
    const status = String(e.status || 'REVIEW').toUpperCase();
    let cls = 'review';
    if (status === 'LIKELY_ELIGIBLE') cls = 'ok';
    if (status === 'INELIGIBLE' || status === 'NOT_FOUND') cls = 'no';

    if (!data.voter) {
      return `
        <div>
          <span class="eligibility-chip ${cls}">${escapeHtml(e.label || 'Record Not Found')}</span>
          <p class="mt-2 mb-1"><strong>UID:</strong> ${escapeHtml(data.uid || '')}</p>
          <p class="mb-1 small">${escapeHtml(e.advisory || '')}</p>
          <p class="mb-0 small text-muted">${escapeHtml(data.decision_note || '')}</p>
        </div>
      `;
    }

    const risk = data.risk || { score: 0, level: 'LOW', issues: [] };
    return `
      <div>
        <span class="eligibility-chip ${cls}">${escapeHtml(e.label || 'Manual Review Needed')}</span>
        <h6 class="mt-2 mb-1">${escapeHtml(data.voter.name || 'Unknown')}</h6>
        <p class="mb-1 small"><strong>UID:</strong> ${escapeHtml(data.uid || '')} | <strong>ID:</strong> ${escapeHtml(data.voter.masked_id || data.voter.partial_id || 'XXXX')}</p>
        <p class="mb-1 small"><strong>Risk:</strong> ${escapeHtml(risk.level || 'LOW')} (${escapeHtml(risk.score || 0)})</p>
        <p class="mb-1 small">${escapeHtml(e.advisory || '')}</p>
        <p class="mb-0 small text-muted">${escapeHtml(data.decision_note || '')}</p>
      </div>
    `;
  }

  async function loadCandidatesIfNeeded() {
    if (candidates.length > 0) return;
    const res = await apiGet('vote_candidates');
    candidates = res.records || [];
  }

  let lastTopScanId = null;
  async function pollForTap() {
    try {
      const logs = await apiGet('logs');
      const rows = logs.records || [];
      if (rows.length === 0) return;

      const top = rows[0];
      if (lastTopScanId === null) {
        lastTopScanId = top.scan_id;
        return;
      }

      if (top.scan_id === lastTopScanId) {
        return;
      }

      lastTopScanId = top.scan_id;
      playScanBeep();
      votePrompt.textContent = `RFID tapped: ${top.rfid_uid}. Checking eligibility...`;
      showScreen(1);

      const check = await apiGet('vote_check', { uid: top.rfid_uid });
      voteResultCard.innerHTML = renderEligibilityCard(check);
      setStep(2);
      showScreen(2);
      playSuccessTone();
      notifySuccess(`RFID ${top.rfid_uid} checked`);

      currentUid = top.rfid_uid;
      currentEligibilityStatus = String(check?.eligibility?.status || 'REVIEW').toUpperCase();

      await loadCandidatesIfNeeded();

      if (currentEligibilityStatus === 'LIKELY_ELIGIBLE') {
        votePrompt.textContent = 'Ready to vote. Choose a candidate below.';
        renderCandidates(candidates, true);
        renderReceipt(null);
      } else if (currentEligibilityStatus === 'ALREADY_VOTED') {
        votePrompt.textContent = 'Already voted. Duplicate vote not allowed.';
        renderCandidates(candidates, false);
        renderReceipt(check.vote_record || null);
      } else {
        votePrompt.textContent = 'Not ready to vote. Please contact officer for review.';
        renderCandidates(candidates, false);
        renderReceipt(null);
      }

      setTimeout(() => {
        if (currentEligibilityStatus !== 'LIKELY_ELIGIBLE') {
          votePrompt.textContent = 'Tap next RFID card for verification.';
          showScreen(1);
          setStep(1);
        }
      }, 1800);
    } catch (err) {
      notifyError('Vote check polling failed');
    }
  }

  if (candidateList) {
    candidateList.addEventListener('click', async (event) => {
      const btn = event.target.closest('.btn-cast-vote');
      if (!btn) return;

      if (!currentUid || currentEligibilityStatus !== 'LIKELY_ELIGIBLE') {
        notifyError('Voter is not ready for vote casting');
        return;
      }

      const candidateId = Number(btn.getAttribute('data-candidate-id') || 0);
      if (!candidateId) {
        notifyError('Invalid candidate selection');
        return;
      }

      try {
        const voteRes = await apiPost('cast_vote', { uid: currentUid, candidate_id: candidateId });
        if (voteRes.ok) {
          currentEligibilityStatus = 'ALREADY_VOTED';
          votePrompt.textContent = 'Vote submitted successfully.';
          renderCandidates(candidates, false);
          renderReceipt(voteRes.vote || null);
          notifySuccess('Vote cast successfully');
          playSuccessTone();
        } else {
          if (voteRes.already_voted) {
            currentEligibilityStatus = 'ALREADY_VOTED';
            votePrompt.textContent = 'Already voted. Duplicate vote blocked.';
            renderCandidates(candidates, false);
            renderReceipt(voteRes.vote || null);
            notifyError('Already voted');
          } else {
            notifyError(voteRes.message || 'Vote casting failed');
          }
        }
      } catch (err) {
        notifyError('Vote submit failed');
      }
    });
  }

  await startCamera();
  await loadCandidatesIfNeeded();
  renderCandidates(candidates, false);
  renderReceipt(null);
  showScreen(0);
  setInterval(pollForTap, 2200);
}

async function loadVoters() {
  const tableBody = document.querySelector('#votersTable tbody');
  const editForm = document.getElementById('editVoterForm');
  const editResult = document.getElementById('editVoterResult');
  const editModalEl = document.getElementById('editVoterModal');
  const editModal = editModalEl ? new bootstrap.Modal(editModalEl) : null;

  async function fetchAndRender() {
    try {
      const filters = {
        city: document.getElementById('filterCity').value,
        state: document.getElementById('filterState').value,
        gender: document.getElementById('filterGender').value,
        search: document.getElementById('filterSearch').value,
      };

      const data = await apiGet('voters', filters);
      const rows = data.records || [];

      tableBody.innerHTML = rows.map((r) => `
        <tr>
          <td><img src="${escapeHtml(r.photo_url || 'https://placehold.co/100x100?text=Voter')}" alt="Photo"></td>
          <td>${escapeHtml(r.voter_id)}</td>
          <td>${escapeHtml(r.name)}</td>
          <td>${escapeHtml(r.age)}</td>
          <td>${escapeHtml(r.address)}, ${escapeHtml(r.city)}, ${escapeHtml(r.state)}</td>
          <td>${escapeHtml(r.masked_id || r.partial_id || 'XXXX')}</td>
          <td>${escapeHtml(r.rfid_uid)}</td>
          <td>${r.is_verified == 1 ? '<span class="badge text-bg-success">Verified</span>' : '<span class="badge text-bg-warning">Pending</span>'}</td>
          <td class="d-flex gap-2">
            <button class="btn btn-sm btn-outline-primary btn-edit-voter" data-voter-id="${escapeHtml(r.voter_id)}" type="button">Edit</button>
            <button class="btn btn-sm btn-outline-danger btn-delete-voter" data-voter-id="${escapeHtml(r.voter_id)}" data-voter-name="${escapeHtml(r.name)}" type="button">Delete</button>
          </td>
        </tr>
      `).join('');

      updateDataTable('#votersTable');
      notifySuccess(`Loaded ${rows.length} voter records`);
    } catch (err) {
      notifyError('Unable to load voter table');
    }
  }

  document.getElementById('btnVoterFilter').addEventListener('click', fetchAndRender);

  tableBody.addEventListener('click', async (event) => {
    const editBtn = event.target.closest('.btn-edit-voter');
    if (editBtn) {
      const voterId = editBtn.getAttribute('data-voter-id');
      try {
        const response = await apiGet('voter', { voter_id: voterId });
        if (!response.ok || !response.record) {
          notifyError(response.message || 'Unable to load voter');
          return;
        }

        const r = response.record;
        document.getElementById('edit_voter_id').value = r.voter_id;
        document.getElementById('edit_name').value = r.name || '';
        document.getElementById('edit_age').value = r.age || '';
        document.getElementById('edit_gender').value = r.gender || '';
        document.getElementById('edit_address').value = r.address || '';
        document.getElementById('edit_city').value = r.city || '';
        document.getElementById('edit_state').value = r.state || '';
        document.getElementById('edit_full_id').value = '';
        document.getElementById('edit_rfid_uid').value = r.rfid_uid || '';
        document.getElementById('edit_photo_url').value = r.photo_url || '';
        document.getElementById('edit_last_updated').value = r.last_updated || '';
        document.getElementById('edit_is_verified').value = String(r.is_verified || 0);
        if (editResult) editResult.innerHTML = '';

        if (editModal) {
          editModal.show();
        }
      } catch (err) {
        notifyError('Unable to load voter details');
      }
      return;
    }

    const deleteBtn = event.target.closest('.btn-delete-voter');
    if (deleteBtn) {
      const voterId = deleteBtn.getAttribute('data-voter-id');
      const voterName = deleteBtn.getAttribute('data-voter-name') || '';

      const confirmed = window.confirm(`Delete voter ${voterName} (#${voterId})? This cannot be undone.`);
      if (!confirmed) {
        return;
      }

      try {
        const response = await apiPost('delete_voter', { voter_id: voterId });
        if (response.ok) {
          notifySuccess(`Deleted voter #${voterId}`);
          await fetchAndRender();
        } else {
          notifyError(response.message || 'Failed to delete voter');
        }
      } catch (err) {
        notifyError('Delete request failed');
      }
    }
  });

  if (editForm) {
    editForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      try {
        const payload = Object.fromEntries(new FormData(editForm).entries());
        const response = await apiPost('update_voter', payload);
        if (response.ok) {
          if (editResult) {
            editResult.innerHTML = '<span class="text-success">Voter updated successfully</span>';
          }
          notifySuccess(`Updated voter #${response.voter_id}`);
          await fetchAndRender();
          if (editModal) {
            editModal.hide();
          }
        } else {
          if (editResult) {
            editResult.innerHTML = `<span class="text-danger">${escapeHtml(response.message || 'Failed to update voter')}</span>`;
          }
          notifyError(response.message || 'Failed to update voter');
        }
      } catch (err) {
        if (editResult) {
          editResult.innerHTML = '<span class="text-danger">Update request failed</span>';
        }
        notifyError('Update request failed');
      }
    });
  }

  fetchAndRender();
}

async function loadFlagged() {
  const tableBody = document.querySelector('#flaggedTable tbody');

  async function fetchAndRender() {
    try {
      const filters = {
        city: document.getElementById('flagCity').value,
        state: document.getElementById('flagState').value,
        gender: document.getElementById('flagGender').value,
        search: document.getElementById('flagSearch').value,
      };

      const data = await apiGet('flagged', filters);
      const rows = data.records || [];

      tableBody.innerHTML = rows.map((r) => `
        <tr>
          <td>${escapeHtml(r.voter_id)}</td>
          <td>${escapeHtml(r.name)}</td>
          <td>${escapeHtml(r.city)}</td>
          <td>${escapeHtml(r.state)}</td>
          <td>${escapeHtml(r.gender)}</td>
          <td>${escapeHtml(r.masked_id || r.partial_id || 'XXXX')}</td>
          <td>${escapeHtml(r.risk_score)}</td>
          <td>${riskBadge(r.risk_level)}</td>
          <td>${escapeHtml((r.risk_issues || []).join(' | '))}</td>
        </tr>
      `).join('');

      updateDataTable('#flaggedTable');
      notifySuccess(`Loaded ${rows.length} flagged records`);
    } catch (err) {
      notifyError('Unable to load flagged table');
    }
  }

  document.getElementById('btnFlagFilter').addEventListener('click', fetchAndRender);
  document.getElementById('btnDownloadCsv').addEventListener('click', () => {
    const city = document.getElementById('flagCity').value;
    const state = document.getElementById('flagState').value;
    const gender = document.getElementById('flagGender').value;
    const search = document.getElementById('flagSearch').value;

    const url = `${API_BASE}?action=export_csv&city=${encodeURIComponent(city)}&state=${encodeURIComponent(state)}&gender=${encodeURIComponent(gender)}&search=${encodeURIComponent(search)}`;
    window.location.href = url;
    notifySuccess('CSV download started');
  });

  fetchAndRender();
}

async function loadLogs() {
  const tableKey = '#logsTable';
  const updatedAt = document.getElementById('lastLogsUpdate');
  let lastTopScanId = null;

  function rowCells(r) {
    return [
      escapeHtml(r.scan_id),
      escapeHtml(r.scanned_at),
      escapeHtml(r.rfid_uid),
      escapeHtml(r.name || 'Unknown'),
      riskBadge(r.risk_level),
      r.already_verified == 1 ? '<span class="badge text-bg-info">Yes</span>' : '<span class="badge text-bg-secondary">No</span>',
      escapeHtml((r.risk_issues || []).join(' | ')),
    ];
  }

  function refreshLogsTable(rows) {
    if (tableInstances[tableKey]) {
      const dt = tableInstances[tableKey];
      dt.clear();
      rows.forEach((r) => dt.row.add(rowCells(r)));
      dt.draw(false);
      return;
    }

    const tableBody = document.querySelector('#logsTable tbody');
    tableBody.innerHTML = rows.map((r) => `
      <tr>
        <td>${escapeHtml(r.scan_id)}</td>
        <td>${escapeHtml(r.scanned_at)}</td>
        <td>${escapeHtml(r.rfid_uid)}</td>
        <td>${escapeHtml(r.name || 'Unknown')}</td>
        <td>${riskBadge(r.risk_level)}</td>
        <td>${r.already_verified == 1 ? '<span class="badge text-bg-info">Yes</span>' : '<span class="badge text-bg-secondary">No</span>'}</td>
        <td>${escapeHtml((r.risk_issues || []).join(' | '))}</td>
      </tr>
    `).join('');

    updateDataTable(tableKey);
  }

  async function fetchAndRender(initial = false) {
    try {
      const data = await apiGet('logs');
      const rows = data.records || [];

      refreshLogsTable(rows);

      if (rows.length > 0) {
        const currentTopId = rows[0].scan_id;
        const hasNewRows = lastTopScanId !== null && currentTopId !== lastTopScanId;
        lastTopScanId = currentTopId;

        if (hasNewRows) {
          notifySuccess('New scan detected. Logs updated in real time.');
          playScanBeep();
        }
      }

      if (initial && rows.length === 0) {
        updateDataTable(tableKey);
      }

      if (updatedAt) {
        updatedAt.textContent = `Last update: ${new Date().toLocaleTimeString()}`;
      }
    } catch (err) {
      notifyError('Live log refresh failed');
    }
  }

  await fetchAndRender(true);
  setInterval(fetchAndRender, 2500);
}

function setupAdmin() {
  const form = document.getElementById('adminForm');
  const result = document.getElementById('adminResult');
  const mapForm = document.getElementById('mapForm');
  const mapResult = document.getElementById('mapResult');
  const mapUidInput = document.getElementById('mapUidInput');
  const btnUseLatestUid = document.getElementById('btnUseLatestUid');

  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    try {
      const payload = Object.fromEntries(new FormData(form).entries());
      const response = await apiPost('upsert_voter', payload);

      if (response.ok) {
        result.innerHTML = `<span class="text-success">Saved voter with ID ${escapeHtml(response.voter_id)}</span>`;
        notifySuccess(`Voter record ${response.voter_id} saved`);
        form.reset();
      } else {
        result.innerHTML = `<span class="text-danger">${escapeHtml(response.message || 'Failed to save voter')}</span>`;
        notifyError(response.message || 'Failed to save voter');
      }
    } catch (err) {
      result.innerHTML = '<span class="text-danger">Failed to save voter</span>';
      notifyError('Admin save request failed');
    }
  });

  if (mapForm) {
    mapForm.addEventListener('submit', async (e) => {
      e.preventDefault();

      try {
        const payload = Object.fromEntries(new FormData(mapForm).entries());
        const response = await apiPost('map_voter_uid', payload);

        if (response.ok) {
          mapResult.innerHTML = `<span class="text-success">Mapped UID ${escapeHtml(response.uid)} to voter #${escapeHtml(response.voter_id)}</span>`;
          notifySuccess(`Mapped UID to voter ${response.voter_id}`);
          mapForm.reset();
        } else {
          mapResult.innerHTML = `<span class="text-danger">${escapeHtml(response.message || 'Failed to map UID')}</span>`;
          notifyError(response.message || 'Failed to map UID');
        }
      } catch (err) {
        mapResult.innerHTML = '<span class="text-danger">Mapping request failed</span>';
        notifyError('Mapping request failed');
      }
    });
  }

  if (btnUseLatestUid && mapUidInput) {
    btnUseLatestUid.addEventListener('click', async () => {
      try {
        const logs = await apiGet('logs');
        const latestUid = logs?.records?.[0]?.rfid_uid || '';
        if (!latestUid) {
          notifyError('No recent scans found');
          return;
        }

        mapUidInput.value = latestUid;
        notifySuccess(`Loaded latest UID ${latestUid}`);
      } catch (err) {
        notifyError('Unable to fetch latest scanned UID');
      }
    });
  }
}

document.addEventListener('DOMContentLoaded', () => {
  setupSidebarToggle();

  const page = document.body.dataset.page || '';

  if (page === 'dashboard') loadDashboard();
  if (page === 'vote') loadVotePage();
  if (page === 'voters') loadVoters();
  if (page === 'flagged') loadFlagged();
  if (page === 'logs') loadLogs();
  if (page === 'admin') setupAdmin();
});
