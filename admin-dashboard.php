<?php
require_once 'php/auth_check.php';
require_once 'php/config.php';
require_once 'php/db_migration.php';
checkAdminAuth();
$conn = get_db_connection(); // Migration runs here

?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard | CPMS</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    body {
      margin: 0;
      background: #fbfcfd;
      color: #28333a;
      font-family: Arial, sans-serif;
    }

    .admin-shell {
      max-width: 1380px;
      margin: 0 auto;
      padding: 28px 18px 56px;
    }

    .page-header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 16px;
      flex-wrap: wrap;
      margin-bottom: 24px;
    }

    .page-header h1 {
      margin: 0;
      font-size: 32px;
      font-family: 'Nunito', sans-serif;
    }

    .page-header p {
      margin: 8px 0 0;
      color: #6d7881;
    }

    .header-actions {
      display: flex;
      gap: 12px;
      flex-wrap: wrap;
    }

    .panel {
      background: #fff;
      border: 1px solid #e2e8ee;
      border-radius: 24px;
      padding: 22px;
      box-shadow: 0 18px 46px rgba(31, 57, 78, 0.08);
      margin-bottom: 20px;
    }

    .panel h2 {
      margin: 0 0 16px;
      font-size: 22px;
      font-family: 'Nunito', sans-serif;
    }

    .stats-row {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 14px;
      margin-bottom: 20px;
    }

    .stat-card {
      border: 1px solid #dfe7ef;
      border-radius: 18px;
      padding: 18px;
      background: linear-gradient(180deg, #fff, #f8fbff);
    }

    .stat-card strong {
      display: block;
      font-size: 30px;
      color: #213d63;
      margin-bottom: 6px;
    }

    .stat-card span {
      font-size: 13px;
      color: #6d7881;
    }

    .grid-2 {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 18px;
    }

    .grid-3 {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 18px;
    }

    .grid-4 {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 18px;
    }

    .field label {
      display: block;
      font-size: 13px;
      font-weight: 700;
      margin-bottom: 8px;
      color: #344450;
    }

    .field input,
    .field select,
    .field textarea {
      width: 100%;
      box-sizing: border-box;
      padding: 12px 14px;
      border-radius: 14px;
      border: 1px solid #d7e0e8;
      background: #fff;
      color: #28333a;
      font-size: 14px;
    }

    .field textarea {
      min-height: 110px;
      resize: vertical;
    }

    .btn-primary,
    .btn-secondary,
    .btn-danger {
      border-radius: 12px;
      padding: 11px 16px;
      font-weight: 700;
      cursor: pointer;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
    }

    .btn-primary {
      border: none;
      background: #ff6b9d;
      color: #fff;
    }

    .btn-primary:hover {
      background: #ea5086;
    }

    .btn-secondary {
      border: 1px solid #d8e0e8;
      background: #fff;
      color: #31414c;
    }

    .btn-secondary:hover {
      border-color: #ff6b9d;
      color: #b93b6f;
    }

    .btn-danger {
      border: 1px solid #efc9d4;
      background: #fff2f6;
      color: #c64970;
    }

    .toolbar {
      display: flex;
      gap: 12px;
      flex-wrap: wrap;
      margin-bottom: 16px;
    }

    .toolbar>* {
      flex: 1;
      min-width: 160px;
    }

    .table-wrap {
      overflow-x: auto;
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    th,
    td {
      padding: 14px 12px;
      border-bottom: 1px solid #e8edf2;
      text-align: left;
      vertical-align: top;
      font-size: 13px;
    }

    th {
      font-size: 12px;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: #6c7781;
    }

    .badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 7px 11px;
      border-radius: 999px;
      font-size: 12px;
      font-weight: 700;
    }

    .badge-green {
      background: #e7f8f0;
      color: #0f6e56;
    }

    .badge-yellow {
      background: #fff4db;
      color: #936a07;
    }

    .badge-orange {
      background: #fff0e2;
      color: #b45f16;
    }

    .badge-red {
      background: #ffe9e7;
      color: #bf4c34;
    }

    .minor-note {
      font-size: 12px;
      color: #72808a;
      margin-top: 6px;
    }

    .details-card {
      background: #fafcff;
      border: 1px solid #e3e9ef;
      border-radius: 14px;
      padding: 12px;
    }

    .details-card summary {
      cursor: pointer;
      font-weight: 700;
      color: #334452;
    }

    .details-grid {
      display: grid;
      gap: 8px;
      margin-top: 10px;
    }

    .details-row {
      display: flex;
      justify-content: space-between;
      gap: 12px;
      font-size: 12px;
      color: #435564;
    }

    .action-row {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
    }

    .resume-dropdown {
      position: relative;
      display: inline-block;
    }

    .resume-dropdown-content {
      display: none;
      position: absolute;
      background-color: #fff;
      min-width: 160px;
      box-shadow: 0px 8px 16px 0px rgba(0, 0, 0, 0.1);
      z-index: 100;
      border-radius: 8px;
      border: 1px solid #eee;
    }

    .resume-dropdown:hover .resume-dropdown-content {
      display: block;
    }

    .resume-dropdown-content a {
      color: #333;
      padding: 10px 14px;
      text-decoration: none;
      display: block;
      font-size: 12px;
    }

    .resume-dropdown-content a:hover {
      background-color: #f8f9fa;
      color: #ff6b9d;
    }
  </style>
</head>

<body>
  <div class="admin-shell">
    <div class="page-header">
      <div>
        <h1>Admin Dashboard</h1>
        <p>Monitor ATS-driven applications, control drive rules, and download resumes across the platform.</p>
      </div>
      <div class="header-actions">
        <button class="btn-secondary" type="button" id="refreshAdminBtn">Refresh</button>
        <button class="btn-primary" type="button" id="logoutBtn">Logout</button>
      </div>
    </div>

    <div class="stats-row">
      <div class="stat-card"><strong id="totalStudents">0</strong><span>Total Students</span></div>
      <div class="stat-card"><strong id="placedStudents">0</strong><span>Placed Students</span></div>
      <div class="stat-card"><strong id="totalRecruiters">0</strong><span>Recruiters</span></div>
      <div class="stat-card"><strong id="totalDrives">0</strong><span>Active / Recorded Drives</span></div>
    </div>

    <div class="grid-2">
      <section class="panel">
        <h2>Eligibility Rules</h2>
        <div class="grid-2">
          <div class="field"><label for="ruleCgpa">Minimum CGPA</label><input id="ruleCgpa" type="number" min="0"
              max="10" step="0.1"></div>
          <div class="field"><label for="ruleBacklogs">Maximum Backlogs</label><input id="ruleBacklogs" type="number"
              min="0" step="1"></div>
        </div>
        <div class="grid-2" style="margin-top: 18px;">
          <div class="field"><label for="ruleBranches">Eligible Branches</label><input id="ruleBranches" type="text"
              placeholder="Computer Science, Information Technology"></div>
          <div class="field"><label for="ruleActiveBacklog">Allow active backlogs</label><select id="ruleActiveBacklog">
              <option value="0">No</option>
              <option value="1">Yes</option>
            </select></div>
        </div>
        <div class="action-row" style="margin-top: 16px;">
          <button class="btn-primary" type="button" id="saveRulesBtn">Save Rules</button>
        </div>
      </section>

      <section class="panel">
        <h2>Create / Schedule Drive</h2>
        <div class="grid-3">
          <div class="field"><label for="driveRecruiter">Recruiter</label><select id="driveRecruiter"></select></div>
          <div class="field"><label for="driveCompany">Company</label><input id="driveCompany" type="text"
              placeholder="Company name"></div>
          <div class="field"><label for="driveRole">Role</label><input id="driveRole" type="text" placeholder="Role">
          </div>
          <div class="field"><label for="driveDate">Last Date</label><input id="driveDate" type="date"></div>
          <div class="field"><label for="driveCgpa">Minimum CGPA</label><input id="driveCgpa" type="number" min="0"
              max="10" step="0.1"></div>
          <div class="field"><label for="driveCtc">CTC / Stipend</label><input id="driveCtc" type="text"
              placeholder="8 LPA"></div>
          <div class="field"><label for="driveBranches">Branches</label><input id="driveBranches" type="text"
              placeholder="Computer Science, IT"></div>
          <div class="field"><label for="driveBacklog">Backlog Policy</label><select id="driveBacklog">
              <option value="Any">Any</option>
              <option value="No Backlogs">No Backlogs</option>
              <option value="Max 1">Max 1</option>
            </select></div>
          <div class="field"><label for="driveSkills">Required Skills</label><input id="driveSkills" type="text"
              placeholder="React, SQL, Python"></div>
        </div>
        <div class="field" style="margin-top: 18px;"><label for="driveDescription">Description</label><textarea
            id="driveDescription" placeholder="Drive notes or JD"></textarea></div>
        <div class="action-row" style="margin-top: 16px;">
          <button class="btn-primary" type="button" id="createDriveBtn">Create Drive</button>
        </div>
      </section>
    </div>

    <section class="panel">
      <h2>ATS Shortlist Tracker</h2>
      <div class="toolbar">
        <select id="atsCompanyFilter">
          <option value="">All Companies</option>
        </select>
        <select id="atsStatusFilter">
          <option value="">All Status</option>
          <option value="Applied">Applied</option>
          <option value="Shortlisted">Shortlisted</option>
          <option value="Selected">Selected</option>
          <option value="Rejected">Rejected</option>
        </select>
        <input id="atsSearchInput" type="text" placeholder="Search student or roll number">
        <button class="btn-secondary" type="button" id="searchAtsBtn">Search</button>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Student</th>
              <th>Drive</th>
              <th>ATS</th>
              <th>Breakdown</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody id="atsTableBody">
            <tr>
              <td colspan="5">Loading ATS tracker...</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <section class="panel">
      <h2>Student Management & Resume Access</h2>
      <div class="toolbar">
        <input id="studentSearchInput" type="text" placeholder="Search student">
        <select id="studentBranchFilter">
          <option value="">All Branches</option>
          <option value="CS">CS</option>
          <option value="IT">IT</option>
          <option value="EC">EC</option>
          <option value="EE">EE</option>
          <option value="Mech">Mech</option>
          <option value="Civil">Civil</option>
        </select>
        <select id="studentStatusFilter">
          <option value="">All Status</option>
          <option value="Placed">Placed</option>
          <option value="Not Placed">Not Placed</option>
        </select>
        <button class="btn-secondary" type="button" id="searchStudentsBtn">Search</button>
      </div>
      <div class="action-row" style="margin-bottom: 14px;">
        <button class="btn-primary" type="button" id="bulkSelectedBtn">Bulk Download Selected Resumes</button>
        <a class="btn-secondary" href="php/resume_api.php?action=bulk_download" target="_blank">Bulk Download All
          Resumes</a>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th><input type="checkbox" id="selectAllStudents"></th>
              <th>Student</th>
              <th>Academic</th>
              <th>Completion</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody id="studentsTableBody">
            <tr>
              <td colspan="5">Loading students...</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <section class="panel">
      <h2>Recruiters & Drives</h2>
      <div class="grid-2">
        <div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Company</th>
                  <th>HR</th>
                  <th>Status</th>
                  <th>ACTIONS</th>
                </tr>

              </thead>
              <tbody id="recruitersTableBody">
                <tr>
                  <td colspan="3">Loading recruiters...</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
        <div id="drivesList" class="grid-2"></div>
      </div>
    </section>

    <section class="panel" id="adminAccessPanel">
      <h2>Admin Access Control</h2>
      <p class="minor-note">Only the primary admin
        (<?= htmlspecialchars(defined('CPMS_PRIMARY_ADMIN_EMAIL') ? CPMS_PRIMARY_ADMIN_EMAIL : 'admin@uvpce.ac.in') ?>)
        can create or approve other admins.</p>
      <div class="grid-2">
        <div>
          <div class="field"><label for="newAdminEmail">New Admin Email</label><input id="newAdminEmail" type="email"
              placeholder="admin2@uvpce.ac.in"></div>
          <div class="field"><label for="newAdminPassword">Temp Password</label><input id="newAdminPassword"
              type="password" placeholder="Admin@XXXX"></div>
          <div class="action-row" style="margin-top: 12px;">
            <button class="btn-primary" type="button" id="createAdminBtn">Create Pending Admin</button>
          </div>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Email</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody id="adminTableBody">
              <tr>
                <td colspan="3">Loading admin accounts...</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </section>
  </div>

  <script>
    const adminState = {
      students: [],
      recruiters: [],
      ats: [],
      drives: [],
      selectedStudents: new Set(),
      admins: [],
    };

    document.addEventListener('DOMContentLoaded', () => {
      document.getElementById('refreshAdminBtn').addEventListener('click', initialiseAdminDashboard);
      document.getElementById('logoutBtn').addEventListener('click', logoutUser);
      document.getElementById('saveRulesBtn').addEventListener('click', saveRules);
      document.getElementById('createDriveBtn').addEventListener('click', createDrive);
      document.getElementById('searchAtsBtn').addEventListener('click', loadATS);
      document.getElementById('searchStudentsBtn').addEventListener('click', loadStudentsAndRecruiters);
      document.getElementById('bulkSelectedBtn').addEventListener('click', bulkDownloadSelected);
      document.getElementById('selectAllStudents').addEventListener('change', toggleSelectAllStudents);
      const createAdminBtn = document.getElementById('createAdminBtn');
      if (createAdminBtn) {
        createAdminBtn.addEventListener('click', createAdminAccount);
      }
      initialiseAdminDashboard();
    });

    async function initialiseAdminDashboard() {
      await Promise.all([
        loadOverview(),
        loadRules(),
        loadStudentsAndRecruiters(),
        loadATS(),
        loadDrives(),
        loadAdmins(),
      ]);
    }

    async function loadOverview() {
      const response = await fetch('php/admin_api.php?action=overview_stats');
      const result = await response.json();
      if (result.status !== 'success') {
        return;
      }

      document.getElementById('totalStudents').textContent = String(result.students || 0);
      document.getElementById('placedStudents').textContent = String(result.placed || 0);
      document.getElementById('totalRecruiters').textContent = String(result.recruiters || 0);
      document.getElementById('totalDrives').textContent = String(result.drives || 0);
    }

    async function loadRules() {
      const response = await fetch('php/admin_api.php?action=get_rules');
      const result = await response.json();
      if (result.status !== 'success' || !result.data) {
        return;
      }

      document.getElementById('ruleCgpa').value = result.data.min_cgpa || 6;
      document.getElementById('ruleBacklogs').value = result.data.max_backlogs || 0;
      document.getElementById('ruleBranches').value = (result.data.eligible_branches || []).join(', ');
      document.getElementById('ruleActiveBacklog').value = String(Number(result.data.active_backlog_allowed || 0));
    }

    async function saveRules() {
      const payload = {
        min_cgpa: document.getElementById('ruleCgpa').value,
        max_backlogs: document.getElementById('ruleBacklogs').value,
        eligible_branches: parseCsv(document.getElementById('ruleBranches').value),
        active_backlog_allowed: Number(document.getElementById('ruleActiveBacklog').value || 0),
      };
      const response = await fetch('php/admin_api.php?action=save_rules', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });
      const result = await response.json();
      alert(result.message || 'Rule response received.');
    }

    async function adminAction(userId, action) {
      const approved = action === 'approve' ? 1 : 0;

      const response = await fetch(
        'php/admin_api.php?action=approve_recruiter&id=' + userId + '&approved=' + approved
      );

      const result = await response.json();

      if (result.status === 'success') {
        alert('Recruiter ' + (action === 'approve' ? 'approved' : 'rejected') + ' successfully');
        await loadStudentsAndRecruiters();
      } else {
        alert(result.message || 'Action failed');
      }
    }

    function showToast(message, type) {
      var toast = document.createElement('div');

      var bgColor = (type === 'success') ? '#10b981' : '#ef4444';

      toast.style.position = 'fixed';
      toast.style.top = '20px';
      toast.style.right = '20px';
      toast.style.background = bgColor;
      toast.style.color = 'white';
      toast.style.padding = '12px 20px';
      toast.style.borderRadius = '8px';
      toast.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
      toast.style.zIndex = '10000';

      toast.innerText = message;

      document.body.appendChild(toast);

      setTimeout(function () {
        toast.remove();
      }, 4000);
    }

    async function loadStudentsAndRecruiters() {
      const params = new URLSearchParams({
        search: document.getElementById('studentSearchInput').value || '',
        branch: document.getElementById('studentBranchFilter').value || '',
        status: document.getElementById('studentStatusFilter').value || '',
      });
      const response = await fetch('php/admin_api.php?action=list&' + params.toString());
      const resultS = await response.json();
      if (resultS.status !== 'success') {
        return;
      }

      adminState.students = resultS.students || [];
      adminState.recruiters = resultS.recruiters || [];
      renderStudents();
      renderRecruiters();
      populateRecruiterSelect();
    }

    function renderStudents() {
      const tbody = document.getElementById('studentsTableBody');
      if (!adminState.students.length) {
        tbody.innerHTML = '<tr><td colspan="5">No students match the current filter.</td></tr>';
        return;
      }

      tbody.innerHTML = adminState.students.map((student) => `
    <tr>
      <td><input type="checkbox" class="student-select" value="${student.id}" ${adminState.selectedStudents.has(String(student.id)) ? 'checked' : ''}></td>
      <td>
        <strong>${escapeHtml(student.full_name || '')}</strong>
        <div class="minor-note">${escapeHtml(student.roll_number || '')} • ${escapeHtml(student.email || '')}</div>
      </td>
      <td>
        <div>${escapeHtml(student.branch || '')}</div>
        <div class="minor-note">CGPA ${escapeHtml(String(student.cgpa || 0))} • Backlogs ${escapeHtml(String(student.backlogs || 0))}</div>
      </td>
      <td>
        <span class="badge ${badgeClassForCompletion(student.profile_completion_score || 0)}">${student.profile_completion_score || 0}% complete</span>
        <div class="minor-note">${escapeHtml(student.placement_status || 'Available')}</div>
      </td>
      <td>
        <div class="action-row">
          <div class="resume-dropdown">
            <button class="btn-secondary" style="padding: 6px 12px; font-size: 12px;">📄 Resume ▾</button>
            <div class="resume-dropdown-content">
              <a href="php/resume_preview.php?student_id=${student.id}&template=classic" target="_blank">View Classic</a>
              <a href="php/resume_preview.php?student_id=${student.id}&template=modern" target="_blank">View Modern</a>
              <a href="php/resume_preview.php?student_id=${student.id}&template=minimal" target="_blank">View Minimal</a>
              <a href="php/resume_preview.php?student_id=${student.id}&template=executive" target="_blank">View Executive</a>
              <hr style="margin: 4px 0; border: 0; border-top: 1px solid #eee;">
              <a href="php/resume_pdf.php?student_id=${student.id}&template=${student.selected_template || 'classic'}" target="_blank" style="font-weight: bold; color: #ff6b9d;">Download PDF</a>
            </div>
          </div>
        </div>
      </td>
    </tr>
  `).join('');

      document.querySelectorAll('.student-select').forEach((checkbox) => {
        checkbox.addEventListener('change', (event) => {
          if (event.target.checked) {
            adminState.selectedStudents.add(event.target.value);
          } else {
            adminState.selectedStudents.delete(event.target.value);
          }
        });
      });
    }

    function renderRecruiters() {
      const tbody = document.getElementById('recruitersTableBody');
      if (!adminState.recruiters.length) {
        tbody.innerHTML = '<tr><td colspan="3">No recruiters found.</td></tr>';
        return;
      }

      tbody.innerHTML = adminState.recruiters.map((recruiter) => {
        const status = recruiter.status || 'Pending';
        let actions = '';
        if (status === 'Pending') {
          actions = `
        <div class="action-row">
          <button class="btn-primary" onclick="adminAction(${recruiter.user_id}, 'approve')" style="padding: 6px 12px; font-size: 12px;">✅ Approve</button>
          <button class="btn-danger" onclick="adminAction(${recruiter.user_id}, 'reject')" style="padding: 6px 12px; font-size: 12px;">❌ Reject</button>
        </div>
      `;
        } else if (status === 'Approved') {
          actions = '<span class="badge badge-green">Approved</span>';
        } else {
          actions = '<span class="badge badge-red">Rejected</span>';
        }
        return `
    <tr ${status === 'Pending' ? 'style="background-color: #fff4db;"' : ''}>
      <td>
        <strong>${escapeHtml(recruiter.company_name || '')}</strong>
        <div class="minor-note">${escapeHtml(recruiter.email || '')}</div>
      </td>
      <td>${escapeHtml(recruiter.hr_name || '')}</td>
      <td>${escapeHtml(status)}</td>
      <td>${actions}</td>
    </tr>
  `;
      }).join('');
    }

    async function loadAdmins() {
      const table = document.getElementById('adminTableBody');
      if (!table) return;
      const response = await fetch('php/admin_api.php?action=admin_accounts');
      const result = await response.json();
      if (result.status !== 'success') {
        table.innerHTML = `<tr><td colspan="3">${escapeHtml(result.message || 'Unable to load admin accounts.')}</td></tr>`;
        return;
      }
      adminState.admins = result.admins || [];
      renderAdmins();
    }

    function renderAdmins() {
      const table = document.getElementById('adminTableBody');
      if (!table) return;
      if (!adminState.admins.length) {
        table.innerHTML = '<tr><td colspan="3">No admin accounts found.</td></tr>';
        return;
      }
      table.innerHTML = adminState.admins.map((admin) => {
        const status = admin.is_primary ? 'Primary' : (Number(admin.is_approved) === 1 ? 'Approved' : 'Pending');
        const canAction = !admin.is_primary;
        return `
      <tr>
        <td>${escapeHtml(admin.email || '')}</td>
        <td>${escapeHtml(status)}</td>
        <td>
          ${canAction ? `
            <div class="action-row">
              <button class="btn-secondary" type="button" onclick="approveAdmin(${admin.id}, 1)">Approve</button>
              <button class="btn-danger" type="button" onclick="approveAdmin(${admin.id}, 0)">Revoke</button>
              <button class="btn-danger" type="button" onclick="deleteAdmin(${admin.id})">Delete</button>
            </div>
          ` : '<span class="minor-note">Locked</span>'}
        </td>
      </tr>
    `;
      }).join('');
    }

    async function createAdminAccount() {
      const email = document.getElementById('newAdminEmail').value.trim();
      const password = document.getElementById('newAdminPassword').value;
      if (!email || !password) {
        alert('Enter email and password.');
        return;
      }
      const response = await fetch('php/admin_api.php?action=create_admin', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email, password }),
      });
      const result = await response.json();
      alert(result.message || 'Admin response received.');
      if (result.status === 'success') {
        document.getElementById('newAdminEmail').value = '';
        document.getElementById('newAdminPassword').value = '';
        await loadAdmins();
      }
    }

    async function approveAdmin(id, approved) {
      const response = await fetch('php/admin_api.php?action=approve_admin', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id, approved }),
      });
      const result = await response.json();
      alert(result.message || 'Admin update received.');
      if (result.status === 'success') {
        await loadAdmins();
      }
    }

    async function deleteAdmin(id) {
      if (!confirm('Delete this admin account?')) {
        return;
      }
      const response = await fetch('php/admin_api.php?action=delete_admin', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id }),
      });
      const result = await response.json();
      alert(result.message || 'Admin delete received.');
      if (result.status === 'success') {
        await loadAdmins();
      }
    }

    function populateRecruiterSelect() {
      const select = document.getElementById('driveRecruiter');
      select.innerHTML = '<option value="">Select recruiter</option>' + adminState.recruiters.map((recruiter) => `
    <option value="${recruiter.id}" data-company="${escapeHtml(recruiter.company_name || '')}">${escapeHtml(recruiter.company_name || '')}</option>
  `).join('');
    }

    async function createDrive() {
      const recruiterSelect = document.getElementById('driveRecruiter');
      const recruiterId = recruiterSelect.value;
      if (!recruiterId) {
        alert('Select a recruiter first.');
        return;
      }

      const payload = {
        recruiter_id: recruiterId,
        company_name: document.getElementById('driveCompany').value || recruiterSelect.selectedOptions[0].dataset.company || '',
        role_name: document.getElementById('driveRole').value,
        ctc_stipend: document.getElementById('driveCtc').value,
        eligibility_cgpa: document.getElementById('driveCgpa').value,
        last_date: document.getElementById('driveDate').value,
        backlog_policy: document.getElementById('driveBacklog').value,
        branches: parseCsv(document.getElementById('driveBranches').value),
        required_skills: document.getElementById('driveSkills').value,
        job_description: document.getElementById('driveDescription').value,
      };

      const response = await fetch('php/admin_api.php?action=manage_drive', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });
      const result = await response.json();
      alert(result.message || 'Drive response received.');
      if (result.status === 'success') {
        await loadDrives();
      }
    }

    async function loadDrives() {
      const response = await fetch('php/admin_api.php?action=manage_drive');
      const result = await response.json();
      adminState.drives = result.status === 'success' ? (result.data || []) : [];
      renderDrives();
    }

    function renderDrives() {
      const wrap = document.getElementById('drivesList');
      if (!adminState.drives.length) {
        wrap.innerHTML = '<div class="drive-card">No drives available.</div>';
        return;
      }

      wrap.innerHTML = adminState.drives.slice(0, 8).map((drive) => `
    <div class="drive-card">
      <h3>${escapeHtml(drive.company_name || '')}</h3>
      <p>${escapeHtml(drive.role_name || '')}</p>
      <p>CGPA ${escapeHtml(String(drive.eligibility_cgpa || 0))}</p>
      <p>Branches: ${escapeHtml((drive.eligibility_branches || []).join(', ') || 'ALL')} • ${escapeHtml(drive.status || 'Open')}</p>
      <p>Skills: ${escapeHtml((drive.required_skills || []).join(', ') || 'Not set')}</p>
      <div class="action-row" style="margin-top: 10px;">
        <button class="btn-danger" type="button" onclick="deleteDrive(${drive.id})">Delete</button>
      </div>
    </div>
  `).join('');
    }

    async function deleteDrive(driveId) {
      if (!confirm('Delete this drive?')) {
        return;
      }
      const response = await fetch(`php/admin_api.php?action=manage_drive&drive_id=${driveId}`, { method: 'DELETE' });
      const result = await response.json();
      alert(result.message || 'Delete response received.');
      if (result.status === 'success') {
        await loadDrives();
      }
    }

    async function loadATS() {
      const params = new URLSearchParams({
        company: document.getElementById('atsCompanyFilter').value || '',
        status: document.getElementById('atsStatusFilter').value || '',
        search: document.getElementById('atsSearchInput').value || '',
      });
      const response = await fetch('php/admin_api.php?action=ats_tracker&' + params.toString());
      const result = await response.json();
      if (result.status !== 'success') {
        return;
      }

      adminState.ats = result.data || [];
      const companySelect = document.getElementById('atsCompanyFilter');
      const current = companySelect.value;
      companySelect.innerHTML = '<option value="">All Companies</option>' + (result.companies || []).map((company) => `<option value="${escapeHtml(company)}">${escapeHtml(company)}</option>`).join('');
      companySelect.value = current;
      renderATS();
    }

    function renderATS() {
      const tbody = document.getElementById('atsTableBody');
      if (!adminState.ats.length) {
        tbody.innerHTML = '<tr><td colspan="5">No applications match the tracker filters.</td></tr>';
        return;
      }

      tbody.innerHTML = adminState.ats.map((application) => {
        const score = Number(application.ats_score || 0);
        const tone = toneForScore(score);
        const breakdown = application.ats_breakdown || {};
        return `
      <tr>
        <td>
          <strong>${escapeHtml(application.full_name || '')}</strong>
          <div class="minor-note">${escapeHtml(application.roll_number || '')} • ${escapeHtml(application.branch || '')}</div>
        </td>
        <td>
          <div>${escapeHtml(application.company_name || '')}</div>
          <div class="minor-note">${escapeHtml(application.role_name || '')}</div>
          <div class="minor-note">Applied ${formatDate(application.applied_at)}</div>
        </td>
        <td>
          <span class="badge ${badgeClassForScore(score)}">${score}%</span>
          <div class="minor-note">Profile ${escapeHtml(String(application.profile_completion_score || 0))}% complete</div>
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
          </details>
        </td>
        <td>
          <div class="action-row">
            <select onchange="updateApplicationStatus(${application.app_id}, this.value)" style="padding: 6px; font-size: 12px;">
              <option value="">Change status</option>
              <option value="Applied">Applied</option>
              <option value="Shortlisted">Shortlisted</option>
              <option value="Selected">Selected</option>
              <option value="Rejected">Rejected</option>
            </select>
            <div class="resume-dropdown">
                <button class="btn-secondary" style="padding: 6px 12px; font-size: 12px;">📄 Resume ▾</button>
                <div class="resume-dropdown-content">
                  <a href="php/resume_preview.php?student_id=${application.student_id}&template=classic" target="_blank">View Classic</a>
                  <a href="php/resume_preview.php?student_id=${application.student_id}&template=modern" target="_blank">View Modern</a>
                  <a href="php/resume_pdf.php?student_id=${application.student_id}&template=${application.selected_template || 'classic'}" target="_blank" style="font-weight: bold; color: #ff6b9d;">Download PDF</a>
                </div>
            </div>
          </div>
        </td>
      </tr>
    `;
      }).join('');
    }

    async function updateApplicationStatus(appId, status) {
      if (!status) {
        return;
      }
      const response = await fetch('php/admin_api.php?action=update_status', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ app_id: appId, status }),
      });
      const result = await response.json();
      alert(result.message || 'Status response received.');
      if (result.status === 'success') {
        await loadATS();
      }
    }

    function toggleSelectAllStudents(event) {
      const checked = event.target.checked;
      document.querySelectorAll('.student-select').forEach((checkbox) => {
        checkbox.checked = checked;
        if (checked) {
          adminState.selectedStudents.add(checkbox.value);
        } else {
          adminState.selectedStudents.delete(checkbox.value);
        }
      });
    }

    function bulkDownloadSelected() {
      if (!adminState.selectedStudents.size) {
        alert('Select at least one student first.');
        return;
      }
      const ids = Array.from(adminState.selectedStudents).join(',');
      window.open(`php/resume_api.php?action=bulk_download&student_ids=${encodeURIComponent(ids)}`, '_blank');
    }

    async function logoutUser() {
      await fetch('php/logout.php');
      window.location.href = 'login.php';
    }

    function parseCsv(value) {
      return String(value || '')
        .split(',')
        .map((item) => item.trim())
        .filter(Boolean);
    }

    function formatDate(value) {
      if (!value) return 'N/A';
      const date = new Date(value);
      if (Number.isNaN(date.getTime())) return String(value);
      return date.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
    }

    function toneForScore(score) {
      if (score >= 90) return 'green';
      if (score >= 70) return 'yellow';
      if (score >= 50) return 'orange';
      return 'red';
    }

    function badgeClassForScore(score) {
      return `badge-${toneForScore(score)}`;
    }

    function badgeClassForCompletion(score) {
      if (score >= 90) return 'badge-green';
      if (score >= 50) return 'badge-orange';
      return 'badge-red';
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