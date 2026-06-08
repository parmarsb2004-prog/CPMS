<?php
require_once 'php/auth_check.php';
checkRecruiterAuth();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Recruiter Dashboard | CPMS</title>
<link rel="stylesheet" href="css/style.css">
<style>
body { margin: 0; background: #fff9f5; color: #2c2c2a; font-family: Arial, sans-serif; }
.recruiter-shell { max-width: 1320px; margin: 0 auto; padding: 28px 18px 56px; }
.page-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap; margin-bottom: 24px; }
.page-header h1 { margin: 0; font-size: 32px; font-family: 'Nunito', sans-serif; }
.page-header p { margin: 8px 0 0; color: #7a6c62; }
.header-actions { display: flex; gap: 12px; flex-wrap: wrap; }
.panel { background: #fff; border: 1px solid #f0ded2; border-radius: 24px; padding: 22px; box-shadow: 0 20px 50px rgba(255, 140, 66, 0.08); margin-bottom: 20px; }
.panel h2 { margin: 0 0 16px; font-size: 22px; font-family: 'Nunito', sans-serif; }
.stats-row { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 20px; }
.stat-card { border: 1px solid #f0ded2; background: linear-gradient(180deg, #fff, #fff8f3); border-radius: 18px; padding: 18px; }
.stat-card strong { display: block; font-size: 30px; color: #b85f14; margin-bottom: 6px; }
.stat-card span { font-size: 13px; color: #7e6d62; }
.grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
.grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; }
.grid-4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 18px; }
.field label { display: block; font-size: 13px; font-weight: 700; margin-bottom: 8px; color: #5c4131; }
.field input, .field select, .field textarea { width: 100%; box-sizing: border-box; padding: 12px 14px; border-radius: 14px; border: 1px solid #ead5c8; background: #fff; color: #2c2c2a; font-size: 14px; }
.field textarea { min-height: 110px; resize: vertical; }
.btn-primary, .btn-secondary, .btn-danger { border-radius: 12px; padding: 11px 16px; font-weight: 700; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 8px; }
.btn-primary { border: none; background: #ff8c42; color: #fff; }
.btn-primary:hover { background: #e67528; }
.btn-secondary { border: 1px solid #e1cdbf; background: #fff; color: #5e4132; }
.btn-secondary:hover { border-color: #ff8c42; color: #b85f14; }
.btn-danger { border: 1px solid #efc5bb; background: #fff2ee; color: #c14c34; }
.checkbox-grid { display: flex; flex-wrap: wrap; gap: 10px; }
.checkbox-grid label { display: inline-flex; align-items: center; gap: 8px; border-radius: 999px; padding: 9px 12px; background: #fff8f3; border: 1px solid #efddd1; font-size: 13px; }
.result-line { display: flex; justify-content: space-between; gap: 12px; align-items: center; flex-wrap: wrap; margin-bottom: 14px; color: #6d6157; }
.table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; }
th, td { padding: 14px 12px; border-bottom: 1px solid #f4e4da; text-align: left; vertical-align: top; font-size: 13px; }
th { font-size: 12px; text-transform: uppercase; letter-spacing: 0.04em; color: #856c5d; }
.badge { display: inline-flex; align-items: center; gap: 6px; border-radius: 999px; padding: 7px 11px; font-size: 12px; font-weight: 700; }
.badge-green { background: #e5f7ef; color: #0f6e56; }
.badge-yellow { background: #fff3da; color: #9b6b08; }
.badge-orange { background: #fff0e2; color: #b45f16; }
.badge-red { background: #ffe9e5; color: #c34d35; }
.skill-pills { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
.skill-pill { padding: 6px 10px; border-radius: 999px; background: #fff5ed; color: #9b5a16; font-size: 12px; }
.skill-pill.good { background: #ecf8f2; color: #0f6e56; }
.details-card { background: #fffbf9; border: 1px solid #f3e1d7; border-radius: 14px; padding: 12px; margin-top: 8px; }
.details-card summary { cursor: pointer; font-weight: 700; color: #654938; }
.details-grid { display: grid; gap: 8px; margin-top: 10px; }
.details-row { display: flex; justify-content: space-between; gap: 12px; color: #654938; font-size: 12px; }
.action-row { display: flex; gap: 8px; flex-wrap: wrap; }
.minor-note { font-size: 12px; color: #7a6c62; margin-top: 10px; }
@media (max-width: 1100px) {
  .grid-2, .grid-3, .grid-4, .stats-row { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 760px) {
  .grid-2, .grid-3, .grid-4, .stats-row { grid-template-columns: 1fr; }
}
</style>
</head>
<body>
<div class="recruiter-shell">
  <div class="page-header">
    <div>
      <h1 id="recruiterHeading">Recruiter Dashboard</h1>
      <p id="recruiterSubheading">Post drives, filter candidates live, and shortlist by ATS score.</p>
    </div>
    <div class="header-actions">
      <button class="btn-secondary" type="button" id="refreshRecruiterBtn">Refresh</button>
      <button class="btn-primary" type="button" id="logoutBtn">Logout</button>
    </div>
  </div>

  <div class="stats-row">
    <div class="stat-card"><strong id="statApplicants">0</strong><span>Total Applicants</span></div>
    <div class="stat-card"><strong id="statShortlisted">0</strong><span>Shortlisted</span></div>
    <div class="stat-card"><strong id="statSelected">0</strong><span>Selected</span></div>
    <div class="stat-card"><strong id="statAvgAts">0%</strong><span>Average ATS Score</span></div>
  </div>

  <section class="panel">
    <h2>Post New Drive</h2>
    <form id="postDriveForm">
      <div class="grid-3">
        <div class="field"><label for="role_name">Role Name</label><input id="role_name" name="role_name" type="text" required></div>
        <div class="field"><label for="job_type">Job Type</label><select id="job_type" name="job_type"><option value="Job">Full-time Job</option><option value="Internship">Internship</option></select></div>
        <div class="field"><label for="ctc_stipend">CTC / Stipend</label><input id="ctc_stipend" name="ctc_stipend" type="text" placeholder="6 LPA or 25k/month" required></div>
        <div class="field"><label for="last_date">Last Date</label><input id="last_date" name="last_date" type="date" required></div>
        <div class="field"><label for="eligibility_cgpa">Minimum CGPA</label><input id="eligibility_cgpa" name="eligibility_cgpa" type="number" min="0" max="10" step="0.1" value="6.0"></div>
        <div class="field"><label for="backlog_policy">Backlog Policy</label><select id="backlog_policy" name="backlog_policy"><option value="No Backlogs">No Backlogs</option><option value="Max 1">Max 1</option><option value="Any">Any</option></select></div>
      </div>
<div class="field" style="margin-top: 18px;">
        <label>Eligible Branches <small>(leave unchecked = Open to ALL)</small></label>
        <div style="display:flex; gap:8px; margin-bottom:12px;">
          <button type="button" class="btn-secondary" style="padding:6px 12px; font-size:12px;" onclick="toggleBranches(true)">Select All</button>
          <button type="button" class="btn-secondary" style="padding:6px 12px; font-size:12px;" onclick="toggleBranches(false)">Select None</button>
        </div>
        <div class="checkbox-grid" id="branchCheckboxes">
          <label><input type="checkbox" name="branches[]" value="Computer Science" checked> Computer Science</label>
          <label><input type="checkbox" name="branches[]" value="Information Technology" checked> Information Technology</label>
          <label><input type="checkbox" name="branches[]" value="Mechanical Engineering"> Mechanical Engineering</label>
          <label><input type="checkbox" name="branches[]" value="Civil Engineering"> Civil Engineering</label>
          <label><input type="checkbox" name="branches[]" value="Electrical Engineering"> Electrical Engineering</label>
          <label><input type="checkbox" name="branches[]" value="Electronics Engineering" checked> Electronics Engineering</label>
        </div>
        <div id="branchPreview" class="minor-note" style="margin-top:8px;"></div>
      </div>
      <div class="grid-2" style="margin-top: 18px;">
        <div class="field"><label for="required_skills">Required Skills</label><textarea id="required_skills" name="required_skills" placeholder="React, Node.js, SQL"></textarea></div>
        <div class="field"><label for="job_description">Job Description</label><textarea id="job_description" name="job_description" placeholder="Describe the drive, expected skills, and role details."></textarea></div>
      </div>
      <div class="action-row" style="margin-top: 16px;">
        <button class="btn-primary" type="submit">Post Drive</button>
        <button class="btn-secondary" type="reset">Clear</button>
      </div>
    </form>
  </section>

  <section class="panel">
    <h2>Smart Shortlist Filter</h2>
    <div class="grid-4">
      <div class="field"><label for="filterDriveId">Drive Context</label><select id="filterDriveId"></select></div>
      <div class="field"><label for="filterCgpaMin">Minimum CGPA</label><input id="filterCgpaMin" type="number" min="0" max="10" step="0.1" value="6.0"></div>
      <div class="field"><label for="filterBacklogs">Backlog Policy</label><select id="filterBacklogs"><option value="0">No Backlogs</option><option value="1">Max 1</option><option value="any">Any</option></select></div>
      <div class="field"><label for="filterSkills">Skills</label><input id="filterSkills" type="text" placeholder="Python, SQL, React"></div>
    </div>
    <div class="field" style="margin-top: 18px;">
      <label>Branch Filters</label>
      <div class="checkbox-grid" id="branchFilters">
        <label><input type="checkbox" value="CS" checked> CS</label>
        <label><input type="checkbox" value="IT" checked> IT</label>
        <label><input type="checkbox" value="EC" checked> EC</label>
        <label><input type="checkbox" value="EE"> EE</label>
        <label><input type="checkbox" value="Mech"> Mech</label>
        <label><input type="checkbox" value="Civil"> Civil</label>
      </div>
    </div>
    <div class="result-line">
      <div id="filterResultText">Use the smart filter to see ATS-ranked student matches.</div>
      <button class="btn-secondary" type="button" id="clearFilterBtn">Clear Filters</button>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Student</th>
            <th>Academic</th>
            <th>ATS Score</th>
            <th>Skill Match</th>
          </tr>
        </thead>
        <tbody id="filteredStudentsBody">
          <tr><td colspan="4">No filter results yet.</td></tr>
        </tbody>
      </table>
    </div>
  </section>

  <section class="panel">
    <h2>Applicants by ATS</h2>
    <div class="grid-4">
      <div class="field"><label for="applicantDriveFilter">Drive</label><select id="applicantDriveFilter"></select></div>
      <div class="field"><label for="applicantStatusFilter">Status</label><select id="applicantStatusFilter"><option value="">All</option><option value="Applied">Applied</option><option value="Shortlisted">Shortlisted</option><option value="Selected">Selected</option><option value="Rejected">Rejected</option></select></div>
      <div class="field"><label for="applicantMinAts">Minimum ATS</label><input id="applicantMinAts" type="number" min="0" max="100" step="1" value="0"></div>
      <div class="field"><label for="applicantSort">Sort</label><select id="applicantSort"><option value="ats_desc">ATS High to Low</option><option value="applied_desc">Newest Applications</option></select></div>
    </div>
    <div class="result-line">
      <div id="applicantResultText">Applicants are automatically sorted by ATS score.</div>
      <button class="btn-secondary" type="button" id="refreshApplicantsBtn">Reload Applicants</button>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Applicant</th>
            <th>Drive</th>
            <th>ATS</th>
            <th>Breakdown</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody id="applicantsBody">
          <tr><td colspan="5">Loading applicants...</td></tr>
        </tbody>
      </table>
    </div>
  </section>

  <section class="panel">
    <h2>Schedule Interview</h2>
    <form id="scheduleForm">
      <div class="grid-4">
        <div class="field"><label for="scheduleAppId">Applicant</label><select id="scheduleAppId"></select></div>
        <div class="field"><label for="scheduleDate">Date</label><input id="scheduleDate" type="date" required></div>
        <div class="field"><label for="scheduleTime">Time</label><input id="scheduleTime" type="time" required></div>
        <div class="field"><label for="scheduleMode">Mode</label><select id="scheduleMode"><option value="Online">Online</option><option value="Offline">Offline</option></select></div>
      </div>
      <div class="grid-2" style="margin-top: 18px;">
        <div class="field"><label for="scheduleLink">Meeting Link / Venue</label><input id="scheduleLink" type="text" placeholder="https://meet.google.com/... or campus venue"></div>
        <div class="field"><label for="scheduleRound">Round</label><select id="scheduleRound"><option value="Aptitude">Aptitude</option><option value="Technical">Technical</option><option value="HR">HR</option></select></div>
      </div>
      <div class="field" style="margin-top: 18px;"><label for="scheduleNotes">Notes</label><textarea id="scheduleNotes" placeholder="Instructions for the student"></textarea></div>
      <div class="action-row" style="margin-top: 16px;">
        <button class="btn-primary" type="submit">Schedule Interview</button>
      </div>
      <div class="minor-note">Interview scheduling updates the application round and notifies the student.</div>
    </form>
  </section>
</div>

<script>
const recruiterState = {
  recruiter: null,
  drives: [],
  filteredStudents: [],
  applicants: [],
};

const ATS_BADGE_CLASS = {
  green: 'badge-green',
  yellow: 'badge-yellow',
  orange: 'badge-orange',
  red: 'badge-red',
};

document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('postDriveForm').addEventListener('submit', submitDrive);
  // Branch selector controls
  document.querySelectorAll('#branchCheckboxes input').forEach(cb => cb.addEventListener('change', updateBranchPreview));
  document.getElementById('refreshRecruiterBtn').addEventListener('click', initialiseRecruiterDashboard);
  document.getElementById('refreshApplicantsBtn').addEventListener('click', loadApplicants);
  document.getElementById('clearFilterBtn').addEventListener('click', resetStudentFilters);
  document.getElementById('logoutBtn').addEventListener('click', logoutUser);
  document.getElementById('scheduleForm').addEventListener('submit', submitSchedule);

  ['filterDriveId', 'filterCgpaMin', 'filterBacklogs', 'filterSkills'].forEach((id) => {
    document.getElementById(id).addEventListener('input', debounceFilterStudents);
    document.getElementById(id).addEventListener('change', debounceFilterStudents);
  });
  document.querySelectorAll('#branchFilters input').forEach((input) => {
    input.addEventListener('change', debounceFilterStudents);
  });
  ['applicantDriveFilter', 'applicantStatusFilter', 'applicantMinAts', 'applicantSort'].forEach((id) => {
    document.getElementById(id).addEventListener('change', loadApplicants);
  });

  initialiseRecruiterDashboard();
});

async function initialiseRecruiterDashboard() {
  await Promise.all([loadRecruiterProfile(), loadDrives(), loadApplicants()]);
  await filterStudents();
}

async function loadRecruiterProfile() {
  const response = await fetch('php/api_recruiter.php?action=get_profile');
  const result = await response.json();
  if (result.status !== 'success') {
    if (result.message === 'Unauthorized') {
      window.location.href = 'login.php';
    }
    return;
  }

  recruiterState.recruiter = result.data;
  document.getElementById('recruiterHeading').textContent = `${result.data.company_name || 'Recruiter'} Dashboard`;
  document.getElementById('recruiterSubheading').textContent = `${result.data.hr_name || 'HR'} • ${result.data.hr_designation || 'Recruiter'} • Smart ATS shortlist is active`;
}

async function loadDrives() {
  const response = await fetch('php/api_recruiter.php?action=get_my_drives');
  const result = await response.json();
  recruiterState.drives = result.status === 'success' ? (result.data || []) : [];
  populateDriveSelects();
}

function populateDriveSelects() {
  const options = ['<option value="">All / manual filter</option>']
    .concat(recruiterState.drives.map((drive) => `<option value="${drive.id}">${escapeHtml(drive.role_name)} • ${escapeHtml(drive.status)}</option>`))
    .join('');
  document.getElementById('filterDriveId').innerHTML = options;
  document.getElementById('applicantDriveFilter').innerHTML = options;
}

function toggleBranches(all) {
  document.querySelectorAll('#branchCheckboxes input').forEach(cb => cb.checked = all);
  updateBranchPreview();
}

function updateBranchPreview() {
  const checked = Array.from(document.querySelectorAll('#branchCheckboxes input:checked')).map(cb => cb.value);
  const preview = document.getElementById('branchPreview');
  if (checked.length === 0) {
    preview.textContent = '✅ Open to ALL branches';
    preview.style.color = '#10b981';
  } else {
    preview.textContent = \`Open for: \${checked.join(', ')}\`;
    preview.style.color = '#6d6157';
  }
}

async function submitDrive(event) {
  event.preventDefault();
  const form = event.currentTarget;
  const branches = Array.from(form.querySelectorAll('input[name="branches[]"]:checked')).map((input) => input.value); // empty = ALL ✅
  const payload = {
    role_name: form.role_name.value.trim(),
    job_type: form.job_type.value,
    ctc_stipend: form.ctc_stipend.value.trim(),
    last_date: form.last_date.value,
    eligibility_cgpa: form.eligibility_cgpa.value,
    backlog_policy: form.backlog_policy.value,
    job_description: form.job_description.value.trim(),
    required_skills: form.required_skills.value,
    branches,
  };

  const response = await fetch('php/api_recruiter.php?action=post_job', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload),
  });
  const result = await response.json();
  alert(result.message || 'Drive response received.');
  if (result.status === 'success') {
    form.reset();
    await loadDrives();
    await loadApplicants();
  }
}

let filterTimer = null;
function debounceFilterStudents() {
  window.clearTimeout(filterTimer);
  filterTimer = window.setTimeout(filterStudents, 250);
}

async function filterStudents() {
  const branches = Array.from(document.querySelectorAll('#branchFilters input:checked')).map((input) => input.value);
  const params = new URLSearchParams({
    action: 'filter_students',
    drive_id: document.getElementById('filterDriveId').value || '',
    cgpa_min: document.getElementById('filterCgpaMin').value || '0',
    backlogs: document.getElementById('filterBacklogs').value || 'any',
    branches: branches.join(','),
    skills: document.getElementById('filterSkills').value || '',
  });

  const response = await fetch('php/api_recruiter.php?' + params.toString());
  const result = await response.json();
  recruiterState.filteredStudents = result.status === 'success' ? (result.data || []) : [];
  document.getElementById('filterResultText').textContent = `${result.count || 0} students match your criteria. Results are auto-sorted by ATS score.`;
  renderFilteredStudents();
}

function renderFilteredStudents() {
  const tbody = document.getElementById('filteredStudentsBody');
  if (!recruiterState.filteredStudents.length) {
    tbody.innerHTML = '<tr><td colspan="4">No students match your current filter.</td></tr>';
    return;
  }

  tbody.innerHTML = recruiterState.filteredStudents.map((student) => {
    const badgeTone = determineBadgeTone(student.ats_score || 0);
    return `
      <tr>
        <td>
          <strong>${escapeHtml(student.full_name || '')}</strong>
          <div class="minor-note">${escapeHtml(student.roll_number || '')} • ${escapeHtml(student.email || '')}</div>
        </td>
        <td>
          <div>${escapeHtml(student.branch || '')}</div>
          <div class="minor-note">CGPA ${escapeHtml(String(student.cgpa || '0'))} • Backlogs ${escapeHtml(String(student.backlogs || 0))}</div>
          <div class="minor-note">Profile ${escapeHtml(String(student.profile_completion.score || 0))}% complete</div>
        </td>
        <td>
          <span class="badge ${ATS_BADGE_CLASS[badgeTone]}">${student.ats_score || 0}%</span>
          <div class="minor-note">${labelForScore(student.ats_score || 0)}</div>
        </td>
        <td>
          <div class="skill-pills">
            ${(student.matched_skills || []).map((skill) => `<span class="skill-pill good">${escapeHtml(skill)}</span>`).join('') || '<span class="minor-note">No matched skills</span>'}
          </div>
          <div class="skill-pills">
            ${(student.missing_skills || []).map((skill) => `<span class="skill-pill">Add ${escapeHtml(skill)}</span>`).join('')}
          </div>
        </td>
      </tr>
    `;
  }).join('');
}

function resetStudentFilters() {
  document.getElementById('filterDriveId').value = '';
  document.getElementById('filterCgpaMin').value = '6.0';
  document.getElementById('filterBacklogs').value = '0';
  document.getElementById('filterSkills').value = '';
  document.querySelectorAll('#branchFilters input').forEach((input) => {
    input.checked = ['CS', 'IT', 'EC'].includes(input.value);
  });
  filterStudents();
}

async function loadApplicants() {
  const params = new URLSearchParams({
    action: 'get_applicants',
    drive_id: document.getElementById('applicantDriveFilter').value || '',
    status: document.getElementById('applicantStatusFilter').value || '',
    min_ats: document.getElementById('applicantMinAts').value || '0',
    sort: document.getElementById('applicantSort').value || 'ats_desc',
  });
  const response = await fetch('php/api_recruiter.php?' + params.toString());
  const result = await response.json();
  recruiterState.applicants = result.status === 'success' ? (result.data || []) : [];
  document.getElementById('applicantResultText').textContent = `${recruiterState.applicants.length} applicants loaded. Sort and ATS filter update in real time.`;
  renderApplicants();
  populateScheduleSelect();
  renderStats();
}

function renderApplicants() {
  const tbody = document.getElementById('applicantsBody');
  if (!recruiterState.applicants.length) {
    tbody.innerHTML = '<tr><td colspan="5">No applicants match the current filters.</td></tr>';
    return;
  }

  tbody.innerHTML = recruiterState.applicants.map((applicant) => {
    const score = Number(applicant.ats_score || 0);
    const tone = determineBadgeTone(score);
    const breakdown = applicant.ats_breakdown || {};
    return `
      <tr>
        <td>
          <strong>${escapeHtml(applicant.full_name || '')}</strong>
          <div class="minor-note">${escapeHtml(applicant.roll_number || '')} • ${escapeHtml(applicant.branch || '')}</div>
          <div class="minor-note">${escapeHtml(applicant.email || '')}</div>
        </td>
        <td>
          <div>${escapeHtml(applicant.company_name || '')}</div>
          <div class="minor-note">${escapeHtml(applicant.role_name || '')}</div>
          <div class="minor-note">Status: ${escapeHtml(applicant.status || 'Applied')}</div>
        </td>
        <td>
          <span class="badge ${ATS_BADGE_CLASS[tone]}">${score}% • ${labelForScore(score)}</span>
          <div class="minor-note">Profile ${escapeHtml(String(applicant.profile_completion_score || 0))}% complete</div>
        </td>
        <td>
          <details class="details-card">
            <summary>View breakdown</summary>
            <div class="details-grid">
              <div class="details-row"><span>CGPA</span><strong>${Number(breakdown.cgpa || 0)} / 25</strong></div>
              <div class="details-row"><span>Skills</span><strong>${Number(breakdown.skills || 0)} / 35</strong></div>
              <div class="details-row"><span>Backlogs</span><strong>${Number(breakdown.backlogs || 0)} / 15</strong></div>
              <div class="details-row"><span>Branch</span><strong>${Number(breakdown.branch || 0)} / 15</strong></div>
              <div class="details-row"><span>Profile</span><strong>${Number(breakdown.profile || 0)} / 10</strong></div>
            </div>
            <div class="skill-pills">${(applicant.skills || []).slice(0, 6).map((skill) => `<span class="skill-pill good">${escapeHtml(skill)}</span>`).join('')}</div>
          </details>
        </td>
        <td>
          <div class="action-row">
            <button class="btn-secondary" type="button" onclick="updateApplicantStatus(${Number(applicant.app_id)}, 'Shortlisted')">Shortlist</button>
            <button class="btn-primary" type="button" onclick="updateApplicantStatus(${Number(applicant.app_id)}, 'Selected')">Select</button>
            <button class="btn-danger" type="button" onclick="updateApplicantStatus(${Number(applicant.app_id)}, 'Rejected')">Reject</button>
            <a class="btn-secondary" href="php/resume_api.php?action=download&student_id=${Number(applicant.student_id)}" target="_blank">Download Resume</a>
          </div>
        </td>
      </tr>
    `;
  }).join('');
}

function renderStats() {
  const applicants = recruiterState.applicants;
  const shortlisted = applicants.filter((item) => item.status === 'Shortlisted').length;
  const selected = applicants.filter((item) => item.status === 'Selected').length;
  const average = applicants.length
    ? Math.round(applicants.reduce((sum, item) => sum + Number(item.ats_score || 0), 0) / applicants.length)
    : 0;
  document.getElementById('statApplicants').textContent = String(applicants.length);
  document.getElementById('statShortlisted').textContent = String(shortlisted);
  document.getElementById('statSelected').textContent = String(selected);
  document.getElementById('statAvgAts').textContent = `${average}%`;
}

function populateScheduleSelect() {
  const select = document.getElementById('scheduleAppId');
  select.innerHTML = '<option value="">Select applicant</option>' + recruiterState.applicants.map((applicant) => `
    <option value="${applicant.app_id}">${escapeHtml(applicant.full_name)} • ${escapeHtml(applicant.role_name)} • ${escapeHtml(applicant.status)}</option>
  `).join('');
}

async function updateApplicantStatus(appId, status) {
  const response = await fetch('php/api_recruiter.php?action=shortlist_student', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ application_id: appId, status }),
  });
  const result = await response.json();
  alert(result.message || 'Status updated.');
  if (result.status === 'success') {
    await loadApplicants();
  }
}

async function submitSchedule(event) {
  event.preventDefault();
  const payload = {
    application_id: Number(document.getElementById('scheduleAppId').value || 0),
    date: document.getElementById('scheduleDate').value,
    time: document.getElementById('scheduleTime').value,
    mode: document.getElementById('scheduleMode').value,
    link: document.getElementById('scheduleLink').value.trim(),
    round: document.getElementById('scheduleRound').value,
    notes: document.getElementById('scheduleNotes').value.trim(),
  };

  const response = await fetch('php/api_recruiter.php?action=schedule_interview', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload),
  });
  const result = await response.json();
  alert(result.message || 'Interview response received.');
  if (result.status === 'success') {
    event.currentTarget.reset();
    await loadApplicants();
  }
}

async function logoutUser() {
  await fetch('php/logout.php');
  window.location.href = 'login.php';
}

function determineBadgeTone(score) {
  if (score >= 90) return 'green';
  if (score >= 70) return 'yellow';
  if (score >= 50) return 'orange';
  return 'red';
}

function labelForScore(score) {
  if (score >= 90) return 'Excellent Match';
  if (score >= 70) return 'Good Match';
  if (score >= 50) return 'Fair Match';
  return 'Low Match';
}

function escapeHtml(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}
</script>
</body>
</html>
