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
  <title>My Applications | CPMS</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    body { margin:0; background:#f7fafc; font-family: Arial, sans-serif; color:#1f2d3d; }
    .wrap { max-width: 1100px; margin: 0 auto; padding: 28px 18px 60px; }
    .header { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:18px; }
    .header h1 { margin:0; font-size: 28px; font-family:'Nunito',sans-serif; }
    .card { background:#fff; border:1px solid #e2e8f0; border-radius:16px; padding:18px; }
    table { width:100%; border-collapse: collapse; }
    th, td { padding: 12px 10px; border-bottom: 1px solid #eef2f6; text-align:left; font-size:12px; }
    th { color:#6b7280; text-transform: uppercase; letter-spacing: .04em; font-size:11px; }
    .badge { display:inline-flex; align-items:center; border-radius:999px; padding:4px 10px; font-size:11px; font-weight:700; }
    .badge.green { background:#e7f8f1; color:#0f6e56; }
    .badge.orange { background:#fff2df; color:#a86114; }
    .badge.red { background:#ffe9e6; color:#c84b31; }
    .badge.blue { background:#ebf5fb; color:#2471a3; }
  </style>
</head>
<body>
  <div class="wrap">
    <div class="header">
      <h1>My Applications</h1>
      <div>
        <a class="btn btn-secondary" href="student-dashboard.php">Back to Dashboard</a>
      </div>
    </div>
    <div class="card">
      <table>
        <thead>
          <tr>
            <th>Company</th>
            <th>Role</th>
            <th>Status</th>
            <th>Applied On</th>
            <th>ATS</th>
          </tr>
        </thead>
        <tbody id="appsBody">
          <tr><td colspan="5">Loading applications...</td></tr>
        </tbody>
      </table>
    </div>
  </div>

<script src="js/main.js"></script>
<script>
function badgeForStatus(status) {
  const key = String(status || '').toLowerCase();
  if (key === 'shortlisted' || key === 'selected') return 'green';
  if (key === 'rejected') return 'red';
  if (key === 'applied') return 'blue';
  return 'orange';
}

function escapeHtml(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

async function loadApplications() {
  const response = await fetch('php/api_student.php?action=get_applications');
  const result = await response.json();
  const tbody = document.getElementById('appsBody');
  if (result.status !== 'success') {
    tbody.innerHTML = `<tr><td colspan="5">${escapeHtml(result.message || 'Unable to load applications.')}</td></tr>`;
    return;
  }
  const apps = result.data || [];
  if (!apps || apps.length === 0) {
    tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;padding:20px;color:#888;">You have not applied to any companies yet. <a href="companies.php">Browse Companies →</a></td></tr>';
    return;
  }
  tbody.innerHTML = apps.map((app) => `
    <tr>
      <td><strong>${escapeHtml(app.company_name || '')}</strong></td>
      <td>${escapeHtml(app.role_name || '')}</td>
      <td><span class="badge ${badgeForStatus(app.status)}">${escapeHtml(app.status || '')}</span></td>
      <td>${escapeHtml(app.applied_at || '')}</td>
      <td>${escapeHtml(String(app.ats_score || 0))}%</td>
    </tr>
  `).join('');
}

loadApplications();
</script>
</body>
</html>
