<?php
declare(strict_types=1);

require_once __DIR__ . '/php/auth_check.php';
checkStudentAuth();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Companies | CPMS</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    body { margin:0; background:#f5f7fb; font-family: Arial, sans-serif; color:#1f2d3d; }
    .wrap { max-width: 1100px; margin: 0 auto; padding: 28px 18px 60px; }
    .header { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:18px; }
    .header h1 { margin:0; font-size: 28px; font-family:'Nunito',sans-serif; }
    .card { background:#fff; border:1px solid #e2e8f0; border-radius:16px; padding:18px; }
    .job { border-bottom:1px solid #eef2f6; padding:14px 0; display:grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap:12px; align-items:center; }
    .job:last-child { border-bottom:none; }
    .job h3 { margin:0 0 6px; font-size:16px; }
    .muted { color:#64748b; font-size:12px; }
    .badge { display:inline-flex; align-items:center; gap:6px; border-radius:999px; padding:6px 10px; font-size:11px; font-weight:700; }
    .badge.green { background:#e7f8f1; color:#0f6e56; }
    .badge.orange { background:#fff2df; color:#a86114; }
    .badge.red { background:#ffe9e6; color:#c84b31; }
    .btn { border:none; background:#1d9e75; color:#fff; padding:8px 14px; border-radius:10px; font-weight:700; cursor:pointer; }
    .btn.secondary { background:#fff; border:1px solid #c8ddd5; color:#184034; }
    @media (max-width: 860px) { .job { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
  <div class="wrap">
    <div class="header">
      <h1>Available Companies</h1>
      <div>
        <a class="btn secondary" href="student-dashboard.php">Back to Dashboard</a>
      </div>
    </div>
    <div class="card" id="jobsWrap">Loading job drives...</div>
  </div>

<script src="js/main.js"></script>
<script>
async function loadJobs() {
  const response = await fetch('php/api_student.php?action=get_jobs');
  const result = await response.json();
  const wrap = document.getElementById('jobsWrap');
  if (result.status !== 'success') {
    wrap.textContent = result.message || 'Unable to load companies.';
    return;
  }
  const jobs = result.data || [];
  if (!jobs.length) {
    wrap.textContent = 'No active job drives are available right now.';
    return;
  }
  wrap.innerHTML = jobs.map((job) => {
    const eligibility = job.eligibility || {};
    const eligible = job.can_apply;
    const disabled = job.already_applied || !eligible;
    const badgeTone = eligible ? 'green' : (eligibility.eligible ? 'orange' : 'red');
    const badgeText = eligible ? 'Eligible' : (eligibility.eligible ? 'Complete Profile' : 'Not Eligible');
    return `
      <div class="job">
        <div>
          <h3>${escapeHtml(job.company_name || '')}</h3>
          <div class="muted">${escapeHtml(job.role_name || '')} • ${escapeHtml(job.job_type || '')}</div>
          <div class="muted">Last date: ${escapeHtml(job.last_date || 'N/A')}</div>
        </div>
        <div>
          <div class="badge ${badgeTone}">${badgeText}</div>
          <div class="muted">Min CGPA ${escapeHtml(String(job.eligibility_cgpa || 0))}</div>
        </div>
        <div class="muted">
          Backlogs: ${escapeHtml(job.backlog_policy || 'Any')}<br>
          ATS: ${escapeHtml(String((job.ats && job.ats.score) || 0))}%
        </div>
        <div>
          <button class="btn ${disabled ? 'secondary' : ''}" type="button" ${disabled ? 'disabled' : ''} onclick="applyDrive(${Number(job.id)})">
            ${job.already_applied ? 'Applied' : 'Apply'}
          </button>
          <div class="muted" style="margin-top:8px;">${escapeHtml(job.apply_message || '')}</div>
        </div>
      </div>
    `;
  }).join('');
}

function escapeHtml(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

async function applyDrive(driveId) {
  if (!driveId) return;
  const response = await fetch('php/api_student.php?action=apply', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ drive_id: driveId }),
  });
  const result = await response.json();
  if (result.status === 'success') {
    showToast(result.message || 'Applied successfully.', 'success');
    await loadJobs();
    return;
  }
  showToast(result.message || 'Unable to apply.', 'error');
}

loadJobs();
</script>
</body>
</html>
