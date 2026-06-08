require_once 'php/auth_check.php';
require_once 'php/config.php';
require_once 'php/db_migration.php';
checkStudentAuth();
$conn = get_db_connection();

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Profile Setup | CPMS</title>
<link rel="stylesheet" href="css/style.css">
<style>
body { margin: 0; font-family: Arial, sans-serif; background: linear-gradient(180deg, #f0faf5 0%, #f7fbf9 100%); color: #17332b; }
.setup-shell { max-width: 1200px; margin: 0 auto; padding: 28px 18px 48px; display: grid; grid-template-columns: 280px 1fr; gap: 20px; }
.setup-side, .setup-main { background: #fff; border: 1px solid #d7ece4; border-radius: 24px; box-shadow: 0 20px 50px rgba(29, 158, 117, 0.08); }
.setup-side { padding: 24px; position: sticky; top: 20px; height: fit-content; }
.setup-main { padding: 26px; }
.brand-mark { width: 58px; height: 58px; border-radius: 16px; background: linear-gradient(135deg, #1d9e75, #54c2a1); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 20px; margin-bottom: 16px; }
.setup-side h1 { margin: 0 0 8px; font-size: 28px; font-family: 'Nunito', sans-serif; }
.setup-side p { margin: 0 0 16px; color: #5f7b71; line-height: 1.6; }
.setup-nav { display: grid; gap: 10px; margin-top: 18px; }
.setup-nav a, .setup-nav button { display: flex; align-items: center; gap: 10px; padding: 12px 14px; border-radius: 14px; background: #f6fbf8; border: 1px solid #dcefe8; color: #184034; text-decoration: none; font-weight: 700; cursor: pointer; }
.setup-nav a:hover, .setup-nav button:hover { border-color: #1d9e75; color: #0f6e56; }
.lock-banner { border-radius: 18px; padding: 16px 18px; margin-bottom: 20px; display: none; }
.lock-banner.show { display: block; }
.lock-banner.red { background: #ffe8e4; color: #b84b36; border: 1px solid #ffc9bf; }
.lock-banner.orange { background: #fff3e2; color: #b06b13; border: 1px solid #ffe1b3; }
.lock-banner.green { background: #e7f8f1; color: #0f6e56; border: 1px solid #c1eadb; }
.progress-wrap { background: #f8fcfa; border: 1px solid #e2efea; border-radius: 18px; padding: 18px; margin-bottom: 22px; }
.progress-top { display: flex; justify-content: space-between; gap: 12px; align-items: center; flex-wrap: wrap; margin-bottom: 12px; }
.progress-top h2 { margin: 0; font-size: 20px; font-family: 'Nunito', sans-serif; }
.progress-pill { display: inline-flex; align-items: center; gap: 8px; border-radius: 999px; padding: 8px 14px; font-size: 13px; font-weight: 700; }
.progress-pill.red { background: #ffe8e4; color: #b84b36; }
.progress-pill.orange { background: #fff3e2; color: #b06b13; }
.progress-pill.green { background: #e7f8f1; color: #0f6e56; }
.progress-bar { width: 100%; height: 12px; background: #d9ebe5; border-radius: 999px; overflow: hidden; }
.progress-fill { height: 100%; width: 0%; background: linear-gradient(90deg, #d65c47, #f0a128); transition: width 0.3s ease, background 0.3s ease; }
.step-tabs { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 22px; }
.step-tab { border: 1px solid #d7ece4; border-radius: 18px; padding: 14px; background: #f8fcfa; }
.step-tab strong { display: block; font-size: 14px; margin-bottom: 4px; }
.step-tab span { font-size: 12px; color: #6b857c; }
.step-tab.active { border-color: #1d9e75; background: #ecf8f3; }
.step-panel { display: none; }
.step-panel.active { display: block; }
.grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
.grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
.form-block { margin-bottom: 18px; }
.form-block label { display: block; font-weight: 700; font-size: 13px; margin-bottom: 8px; color: #23473d; }
.form-block input, .form-block select, .form-block textarea { width: 100%; border-radius: 14px; border: 1px solid #cfe3db; background: #fff; padding: 12px 14px; font-size: 14px; color: #17332b; box-sizing: border-box; }
.form-block textarea { min-height: 110px; resize: vertical; }
.section-card { border: 1px solid #e3efea; border-radius: 18px; padding: 18px; background: #fbfefd; margin-bottom: 16px; }
.section-card h3 { margin: 0 0 6px; font-size: 18px; font-family: 'Nunito', sans-serif; }
.section-card p { margin: 0 0 16px; color: #698278; font-size: 13px; }
.project-card { border: 1px dashed #c8ddd5; border-radius: 16px; padding: 16px; margin-bottom: 14px; background: #fff; }
.project-top { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 12px; }
.mini-btn { border: 1px solid #c8ddd5; background: #fff; color: #23473d; border-radius: 12px; padding: 9px 14px; font-weight: 700; cursor: pointer; }
.mini-btn:hover { border-color: #1d9e75; color: #0f6e56; }
.primary-btn { border: none; background: #1d9e75; color: #fff; border-radius: 12px; padding: 12px 18px; font-weight: 700; cursor: pointer; }
.primary-btn:hover { background: #0f6e56; }
.footer-actions { display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-top: 24px; }
.footer-actions .right-actions { display: flex; gap: 10px; flex-wrap: wrap; }
.review-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
.review-card { border: 1px solid #e2efea; border-radius: 18px; padding: 18px; background: #fbfefd; }
.review-card h4 { margin: 0 0 10px; font-size: 16px; font-family: 'Nunito', sans-serif; }
.review-item { padding: 8px 0; border-bottom: 1px solid #ebf3ef; font-size: 14px; color: #33564b; }
.review-item:last-child { border-bottom: none; }
.helper-text { font-size: 12px; color: #71867e; margin-top: 8px; }
.photo-preview { width: 84px; height: 84px; border-radius: 20px; object-fit: cover; border: 3px solid #dcefe8; background: #f4faf7; display: none; }
.photo-preview.show { display: block; }
@media (max-width: 1024px) {
  .setup-shell { grid-template-columns: 1fr; }
  .setup-side { position: static; }
}
@media (max-width: 768px) {
  .grid-2, .grid-3, .review-grid, .step-tabs { grid-template-columns: 1fr; }
  .setup-main { padding: 20px; }
}
</style>
</head>
<body>
<div class="setup-shell">
  <aside class="setup-side">
    <div class="brand-mark">CP</div>
    <h1>Profile Setup</h1>
    <p>Complete your student profile once to improve visibility and unlock company applications after you reach 80% completion.</p>
    <div class="setup-nav">
      <a href="#step1" onclick="goToStep(0); return false;">1. Personal Info</a>
      <a href="#step2" onclick="goToStep(1); return false;">2. Academic Info</a>
      <a href="#step3" onclick="goToStep(2); return false;">3. Skills & Links</a>
      <a href="#step4" onclick="goToStep(3); return false;">4. Review & Submit</a>
      <a href="student-dashboard.php">Dashboard</a>
      <button type="button" onclick="logoutUser()">Logout</button>
    </div>
  </aside>

  <main class="setup-main">
    <div class="lock-banner red" id="lockBanner"></div>

    <div class="progress-wrap">
      <div class="progress-top">
        <h2>Completion Progress</h2>
        <div class="progress-pill red" id="progressPill">0% • Profile Incomplete</div>
      </div>
      <div class="progress-bar">
        <div class="progress-fill" id="progressFill"></div>
      </div>
      <div class="helper-text" id="progressHelper">All student features are available. Reach 80% profile completion to unlock company applications.</div>
    </div>

    <div class="step-tabs">
      <div class="step-tab active" id="stepTab0"><strong>Step 1</strong><span>Personal details and address</span></div>
      <div class="step-tab" id="stepTab1"><strong>Step 2</strong><span>Academic information and scores</span></div>
      <div class="step-tab" id="stepTab2"><strong>Step 3</strong><span>Skills, links, projects, achievements</span></div>
      <div class="step-tab" id="stepTab3"><strong>Step 4</strong><span>Review everything before submit</span></div>
    </div>

    <form id="profileSetupForm" method="POST" enctype="multipart/form-data">
      <section class="step-panel active" id="stepPanel0">
        <div class="section-card">
          <h3>Personal Information</h3>
          <p>These fields drive your student identity, communication, and application eligibility.</p>
          <div class="grid-2">
            <div class="form-block"><label for="full_name">Full Name</label><input id="full_name" name="full_name" type="text" required></div>
            <div class="form-block"><label for="phone">Phone Number</label><input id="phone" name="phone" type="tel" placeholder="10 digit number" required></div>
            <div class="form-block"><label for="date_of_birth">Date of Birth</label><input id="date_of_birth" name="date_of_birth" type="date" required></div>
            <div class="form-block"><label for="gender">Gender</label><select id="gender" name="gender" required><option value="">Select gender</option><option value="Male">Male</option><option value="Female">Female</option><option value="Other">Other</option><option value="Prefer not to say">Prefer not to say</option></select></div>
          </div>
          <div class="grid-3">
            <div class="form-block"><label for="city">City</label><input id="city" name="city" type="text" required></div>
            <div class="form-block"><label for="state">State</label><input id="state" name="state" type="text" required></div>
            <div class="form-block"><label for="pincode">Pincode</label><input id="pincode" name="pincode" type="text" required></div>
          </div>
          <div class="grid-2">
            <div class="form-block"><label for="profile_photo">Profile Photo</label><input id="profile_photo" name="profile_photo" type="file" accept="image/*"></div>
            <div class="form-block">
              <label>Current Photo</label>
              <img id="photoPreview" class="photo-preview" alt="Profile preview">
              <div class="helper-text">Upload a clear headshot to complete your profile gate.</div>
            </div>
          </div>
        </div>
      </section>

      <section class="step-panel" id="stepPanel1">
        <div class="section-card">
          <h3>Academic Information</h3>
          <p>This is the data recruiters and ATS rules will check before shortlisting.</p>
          <div class="grid-2">
            <div class="form-block"><label for="college">College Name</label><input id="college" name="college" type="text" required></div>
            <div class="form-block"><label for="branch">Branch / Department</label><input id="branch" name="branch" type="text" required></div>
            <div class="form-block"><label for="year">Current Year</label><select id="year" name="year" required><option value="">Select year</option><option value="1">1st Year</option><option value="2">2nd Year</option><option value="3">3rd Year</option><option value="4">4th Year</option></select></div>
            <div class="form-block"><label for="semester">Current Semester</label><select id="semester" name="semester"><option value="">Select semester</option><option value="1">1</option><option value="2">2</option><option value="3">3</option><option value="4">4</option><option value="5">5</option><option value="6">6</option><option value="7">7</option><option value="8">8</option></select></div>
            <div class="form-block"><label for="roll_number">Roll Number</label><input id="roll_number" name="roll_number" type="text" required></div>
            <div class="form-block"><label for="cgpa">CGPA</label><input id="cgpa" name="cgpa" type="number" min="0" max="10" step="0.01" required></div>
            <div class="form-block"><label for="tenth_percent">10th Percentage</label><input id="tenth_percent" name="tenth_percent" type="number" min="0" max="100" step="0.01" required></div>
            <div class="form-block"><label for="twelfth_percent">12th Percentage</label><input id="twelfth_percent" name="twelfth_percent" type="number" min="0" max="100" step="0.01" required></div>
            <div class="form-block"><label for="backlogs">Number of Backlogs</label><input id="backlogs" name="backlogs" type="number" min="0" step="1" required></div>
          </div>
        </div>
      </section>

      <section class="step-panel" id="stepPanel2">
        <div class="section-card">
          <h3>Skills, Links, Projects, Achievements</h3>
          <p>Add the details that power ATS matching and the AI resume builder. Use commas or one item per line where mentioned.</p>
          <div class="grid-2">
            <div class="form-block"><label for="skills">Skills</label><textarea id="skills" name="skills" placeholder="Java, Python, React, SQL"></textarea></div>
            <div class="form-block"><label for="profile_summary">Professional Summary</label><textarea id="profile_summary" name="profile_summary" placeholder="Short summary for your AI resume."></textarea></div>
            <div class="form-block"><label for="linkedin_url">LinkedIn URL</label><input id="linkedin_url" name="linkedin_url" type="url" placeholder="https://linkedin.com/in/your-name"></div>
            <div class="form-block"><label for="github_url">GitHub URL</label><input id="github_url" name="github_url" type="url" placeholder="https://github.com/username"></div>
            <div class="form-block"><label for="portfolio_url">Portfolio URL</label><input id="portfolio_url" name="portfolio_url" type="url" placeholder="https://your-portfolio.com"></div>
            <div class="form-block"><label for="placement_status">Availability</label><select id="placement_status" name="placement_status"><option value="Available">Available</option><option value="Not Available">Not Available</option><option value="Placed">Placed</option></select></div>
          </div>
          <div class="grid-3">
            <div class="form-block"><label for="achievements">Achievements</label><textarea id="achievements" name="achievements" placeholder="One achievement per line (or type NOPE)"></textarea></div>
            <div class="form-block"><label for="certifications">Certifications</label><textarea id="certifications" name="certifications" placeholder="One certification per line"></textarea></div>
            <div class="form-block"><label for="extra_curricular">Extra-curricular</label><textarea id="extra_curricular" name="extra_curricular" placeholder="One activity per line (or type NOPE)"></textarea></div>
          </div>
        </div>
        <div class="section-card">
          <div class="project-top">
            <div>
              <h3>Projects</h3>
              <p>Projects are required for profile completion. If you do not have any, type NOPE in each project field.</p>
            </div>
            <button class="mini-btn" type="button" id="addProjectBtn">Add Project</button>
          </div>
          <div id="projectsContainer"></div>
        </div>
      </section>

      <section class="step-panel" id="stepPanel3">
        <div class="section-card">
          <h3>Review & Submit</h3>
          <p>Review your information once before we save it and recalculate your profile gate and ATS data.</p>
          <div class="review-grid">
            <div class="review-card">
              <h4>Personal</h4>
              <div id="reviewPersonal"></div>
            </div>
            <div class="review-card">
              <h4>Academic</h4>
              <div id="reviewAcademic"></div>
            </div>
            <div class="review-card">
              <h4>Skills & Links</h4>
              <div id="reviewSkills"></div>
            </div>
            <div class="review-card">
              <h4>Projects & Achievements</h4>
              <div id="reviewProjects"></div>
            </div>
          </div>
        </div>
      </section>

      <div class="footer-actions">
        <button class="mini-btn" type="button" id="prevStepBtn">← Previous</button>
        <div class="right-actions">
          <button class="mini-btn" type="button" id="saveDraftBtn">Save Draft</button>
          <button class="mini-btn" type="button" id="nextStepBtn">Next Step →</button>
          <button class="primary-btn" type="submit" id="submitProfileBtn" style="display: none;">Submit Profile</button>
        </div>
      </div>
    </form>
  </main>
</div>

<script>
const lockedMode = new URLSearchParams(window.location.search).get('locked') === '1';
const PROFILE_UNLOCK_THRESHOLD = 80;
const stepPanels = Array.from(document.querySelectorAll('.step-panel'));
const stepTabs = Array.from(document.querySelectorAll('.step-tab'));
const form = document.getElementById('profileSetupForm');
const projectsContainer = document.getElementById('projectsContainer');
let currentStep = 0;
let profileCompletion = null;
let existingProfilePhoto = '';

document.addEventListener('DOMContentLoaded', async () => {
  document.getElementById('nextStepBtn').addEventListener('click', () => goToStep(currentStep + 1));
  document.getElementById('prevStepBtn').addEventListener('click', () => goToStep(currentStep - 1));
  document.getElementById('saveDraftBtn').addEventListener('click', () => submitProfile(false));
  document.getElementById('addProjectBtn').addEventListener('click', () => addProjectCard());
  document.getElementById('profile_photo').addEventListener('change', handlePhotoPreview);
  form.addEventListener('input', () => {
    updateProgressFromForm();
    if (currentStep === 3) renderReview();
  });
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    submitProfile(true);
  });

  await loadProfile();
  if (!projectsContainer.children.length) {
    addProjectCard();
  }
  updateStepUi();
  updateProgressFromForm();
});

async function loadProfile() {
  const response = await fetch('php/get_profile.php');
  const result = await response.json();
  if (result.status !== 'success') {
    if (result.message === 'Unauthorized') {
      window.location.href = 'login.php';
    }
    return;
  }

  const data = result.data || {};
  profileCompletion = data.profile_completion || null;

  setFieldValue('full_name', data.full_name || '');
  setFieldValue('phone', data.phone || '');
  setFieldValue('date_of_birth', data.date_of_birth || '');
  setFieldValue('gender', data.gender || '');
  setFieldValue('city', data.city || '');
  setFieldValue('state', data.state || '');
  setFieldValue('pincode', data.pincode || '');
  setFieldValue('college', data.college || 'UVPCE');
  setFieldValue('branch', data.branch || '');
  setFieldValue('year', data.year || '');
  setFieldValue('semester', data.semester || '');
  setFieldValue('roll_number', data.roll_number || '');
  setFieldValue('cgpa', data.cgpa || '');
  setFieldValue('tenth_percent', data.tenth_percent || '');
  setFieldValue('twelfth_percent', data.twelfth_percent || '');
  setFieldValue('backlogs', data.backlogs ?? 0);
  setFieldValue('skills', Array.isArray(data.skills) ? data.skills.join(', ') : '');
  setFieldValue('profile_summary', data.profile_summary || '');
  setFieldValue('linkedin_url', data.linkedin_url || '');
  setFieldValue('github_url', data.github_url || '');
  setFieldValue('portfolio_url', data.portfolio_url || '');
  setFieldValue('placement_status', data.placement_status || 'Available');
  setFieldValue('achievements', Array.isArray(data.achievements) ? data.achievements.join('\n') : '');
  setFieldValue('certifications', Array.isArray(data.certifications) ? data.certifications.join('\n') : '');
  setFieldValue('extra_curricular', Array.isArray(data.extra_curricular) ? data.extra_curricular.join('\n') : '');

  projectsContainer.innerHTML = '';
  const projects = Array.isArray(data.projects) ? data.projects : [];
  if (projects.length) {
    projects.forEach((project) => addProjectCard(project));
  }

  existingProfilePhoto = data.profile_photo || '';
  if (existingProfilePhoto) {
    const preview = document.getElementById('photoPreview');
    preview.src = existingProfilePhoto;
    preview.classList.add('show');
  }

  applyCompletionState(profileCompletion);
}

function goToStep(stepIndex) {
  currentStep = Math.max(0, Math.min(stepPanels.length - 1, stepIndex));
  updateStepUi();
  if (currentStep === 3) {
    renderReview();
  }
}

function updateStepUi() {
  stepPanels.forEach((panel, index) => panel.classList.toggle('active', index === currentStep));
  stepTabs.forEach((tab, index) => tab.classList.toggle('active', index === currentStep));
  document.getElementById('prevStepBtn').style.visibility = currentStep === 0 ? 'hidden' : 'visible';
  document.getElementById('nextStepBtn').style.display = currentStep === stepPanels.length - 1 ? 'none' : 'inline-flex';
  document.getElementById('submitProfileBtn').style.display = currentStep === stepPanels.length - 1 ? 'inline-flex' : 'none';
}

function isNope(value) {
  return String(value || '').trim().toLowerCase() === 'nope';
}

function hasText(value) {
  return String(value || '').trim() !== '';
}

function validUrl(value) {
  const text = String(value || '').trim();
  if (!text || isNope(text)) {
    return false;
  }
  try {
    const url = new URL(text);
    return url.protocol === 'http:' || url.protocol === 'https:';
  } catch (error) {
    return false;
  }
}

function validUrlOrNope(value) {
  return isNope(value) || hasText(value);
}

function updateProgressFromForm() {
  const formData = collectFormSnapshot();
  const projectCards = formData.projects;
  const projectsComplete = projectCards.length > 0 && projectCards.every((project) => (
    hasText(project.title)
    && hasText(project.description)
    && hasText(project.techStack)
    && validUrlOrNope(project.link)
  ));
  const fields = [
    hasText(formData.full_name),
    /^\d{10}$/.test((formData.phone || '').replace(/\D+/g, '')),
    hasText(formData.date_of_birth),
    hasText(formData.gender),
    hasText(formData.city),
    hasText(formData.state),
    /^\d{6}$/.test((formData.pincode || '').replace(/\D+/g, '')),
    !!(existingProfilePhoto || document.getElementById('profile_photo').files[0]),
    hasText(formData.college),
    hasText(formData.branch),
    Number(formData.year || 0) > 0,
    Number(formData.semester || 0) > 0,
    hasText(formData.roll_number),
    formData.cgpa !== '' && Number(formData.cgpa) >= 0 && Number(formData.cgpa) <= 10,
    formData.tenth_percent !== '' && Number(formData.tenth_percent) >= 0 && Number(formData.tenth_percent) <= 100,
    formData.twelfth_percent !== '' && Number(formData.twelfth_percent) >= 0 && Number(formData.twelfth_percent) <= 100,
    formData.backlogs !== '',
    formData.skills.length >= 1,
    hasText(formData.linkedin_url),
    hasText(formData.github_url),
    hasText(formData.portfolio_url),
    hasText(formData.profile_summary),
    formData.achievements.length > 0,
    formData.certifications.length > 0,
    formData.extra_curricular.length > 0,
    projectsComplete,
  ];

  const score = Math.round((fields.filter(Boolean).length / fields.length) * 100);
  const threshold = PROFILE_UNLOCK_THRESHOLD;

  applyCompletionState({
    score,
    complete: score >= threshold,
    remaining_to_unlock: Math.max(0, threshold - score),
    status: (score >= threshold) ? 'Profile Complete' : (score >= 40 ? 'Almost There' : 'Profile Incomplete'),
    tone: (score >= threshold) ? 'green' : (score >= 40 ? 'orange' : 'red'),
    missing_fields: [],
  }, true);
}

function applyCompletionState(completion, fromLiveEstimate = false) {
  if (!completion) {
    return;
  }

  const pill = document.getElementById('progressPill');
  const fill = document.getElementById('progressFill');
  const helper = document.getElementById('progressHelper');
  const banner = document.getElementById('lockBanner');

  pill.textContent = `${completion.score || 0}% • ${completion.status || 'Profile Incomplete'}`;
  pill.className = `progress-pill ${completion.tone || 'red'}`;
  fill.style.width = `${completion.score || 0}%`;
  fill.style.background = completion.tone === 'green'
    ? 'linear-gradient(90deg, #1d9e75, #54c2a1)'
    : (completion.tone === 'orange'
      ? 'linear-gradient(90deg, #d4851c, #f2b04f)'
      : 'linear-gradient(90deg, #d65c47, #ef8f70)');
  helper.textContent = completion.complete
    ? `Profile is ${PROFILE_UNLOCK_THRESHOLD}%+ complete. Company applications are unlocked.`
    : `All student features are available. Complete ${PROFILE_UNLOCK_THRESHOLD}% profile to unlock company applications.`;

  if (lockedMode || !fromLiveEstimate) {
    banner.className = `lock-banner show ${completion.tone || 'red'}`;
    banner.textContent = completion.complete
      ? 'Profile ready. You can now apply to companies.'
      : `Complete at least ${PROFILE_UNLOCK_THRESHOLD}% profile to apply to companies. Dashboard access remains available.`;
  }
}

function addProjectCard(project = {}) {
  const card = document.createElement('div');
  card.className = 'project-card';
  card.innerHTML = `
    <div class="project-top">
      <strong>Project</strong>
      <button class="mini-btn" type="button">Remove</button>
    </div>
    <div class="grid-2">
      <div class="form-block"><label>Title</label><input type="text" class="project-title" value="${escapeHtml(project.title || '')}" placeholder="Project name or NOPE"></div>
      <div class="form-block"><label>Tech Stack</label><input type="text" class="project-tech" value="${escapeHtml(project.techStack || project.tech_stack || '')}" placeholder="React, Node.js, MySQL or NOPE"></div>
    </div>
    <div class="form-block"><label>Description</label><textarea class="project-description" placeholder="Describe what you built and your impact, or NOPE.">${escapeHtml(project.description || '')}</textarea></div>
    <div class="form-block"><label>Project Link</label><input type="url" class="project-link" value="${escapeHtml(project.link || '')}" placeholder="https://github.com/... or NOPE"></div>
  `;
  card.querySelector('button').addEventListener('click', () => {
    card.remove();
    updateProgressFromForm();
  });
  projectsContainer.appendChild(card);
}

function collectProjects() {
  return Array.from(projectsContainer.querySelectorAll('.project-card')).map((card) => ({
    title: card.querySelector('.project-title').value.trim(),
    description: card.querySelector('.project-description').value.trim(),
    techStack: card.querySelector('.project-tech').value.trim(),
    link: card.querySelector('.project-link').value.trim(),
  })).filter((project) => project.title || project.description || project.techStack || project.link);
}

function collectFormSnapshot() {
  return {
    full_name: document.getElementById('full_name').value.trim(),
    phone: document.getElementById('phone').value.trim(),
    date_of_birth: document.getElementById('date_of_birth').value,
    gender: document.getElementById('gender').value,
    city: document.getElementById('city').value.trim(),
    state: document.getElementById('state').value.trim(),
    pincode: document.getElementById('pincode').value.trim(),
    college: document.getElementById('college').value.trim(),
    branch: document.getElementById('branch').value.trim(),
    year: document.getElementById('year').value,
    semester: document.getElementById('semester').value,
    roll_number: document.getElementById('roll_number').value.trim(),
    cgpa: document.getElementById('cgpa').value,
    tenth_percent: document.getElementById('tenth_percent').value,
    twelfth_percent: document.getElementById('twelfth_percent').value,
    backlogs: document.getElementById('backlogs').value,
    skills: parseList(document.getElementById('skills').value),
    linkedin_url: document.getElementById('linkedin_url').value.trim(),
    github_url: document.getElementById('github_url').value.trim(),
    portfolio_url: document.getElementById('portfolio_url').value.trim(),
    profile_summary: document.getElementById('profile_summary').value.trim(),
    achievements: parseList(document.getElementById('achievements').value),
    certifications: parseList(document.getElementById('certifications').value),
    extra_curricular: parseList(document.getElementById('extra_curricular').value),
    placement_status: document.getElementById('placement_status').value,
    projects: collectProjects(),
  };
}

function renderReview() {
  const snapshot = collectFormSnapshot();
  renderReviewGroup('reviewPersonal', {
    'Full Name': snapshot.full_name,
    'Phone': snapshot.phone,
    'Date of Birth': snapshot.date_of_birth,
    'Gender': snapshot.gender,
    'Location': [snapshot.city, snapshot.state, snapshot.pincode].filter(Boolean).join(', '),
  });
  renderReviewGroup('reviewAcademic', {
    'College': snapshot.college,
    'Branch': snapshot.branch,
    'Year / Semester': [snapshot.year && `Year ${snapshot.year}`, snapshot.semester && `Sem ${snapshot.semester}`].filter(Boolean).join(' • '),
    'Roll Number': snapshot.roll_number,
    'CGPA': snapshot.cgpa,
    '10th / 12th': `${snapshot.tenth_percent || '-'} / ${snapshot.twelfth_percent || '-'}`,
    'Backlogs': snapshot.backlogs,
  });
  renderReviewGroup('reviewSkills', {
    'Skills': snapshot.skills.join(', '),
    'LinkedIn': snapshot.linkedin_url,
    'GitHub': snapshot.github_url,
    'Portfolio': snapshot.portfolio_url,
    'Summary': snapshot.profile_summary,
  });
  renderReviewGroup('reviewProjects', {
    'Projects': snapshot.projects.map((project) => project.title).join(', '),
    'Achievements': snapshot.achievements.join(', '),
    'Certifications': snapshot.certifications.join(', '),
    'Extra-curricular': snapshot.extra_curricular.join(', '),
  });
}

function renderReviewGroup(targetId, items) {
  const target = document.getElementById(targetId);
  target.innerHTML = Object.entries(items).map(([label, value]) => `
    <div class="review-item"><strong>${escapeHtml(label)}:</strong> ${escapeHtml(value || 'Not added yet')}</div>
  `).join('');
}

async function submitProfile(redirectWhenComplete) {
  const payload = new FormData(form);
  const snapshot = collectFormSnapshot();
  const isFinal = !!redirectWhenComplete;

  payload.set('skills', snapshot.skills.join(', '));
  payload.set('achievements', snapshot.achievements.join('\n'));
  payload.set('certifications', snapshot.certifications.join('\n'));
  payload.set('extra_curricular', snapshot.extra_curricular.join('\n'));
  payload.set('projects', JSON.stringify(snapshot.projects));
  payload.set('is_final', isFinal ? '1' : '0');

  const response = await fetch('php/update_profile.php', {
    method: 'POST',
    body: payload,
  });
  const result = await response.json();

  if (result.status !== 'success') {
    alert(result.message || 'Unable to save profile right now.');
    return;
  }

  profileCompletion = result.profile_completion || profileCompletion;
  applyCompletionState(profileCompletion);
  alert(result.message || 'Profile saved successfully.');

  if (redirectWhenComplete) {
    setTimeout(() => {
      window.location.href = 'student-dashboard.php';
    }, 600);
  }
}

function handlePhotoPreview(event) {
  const file = event.target.files && event.target.files[0];
  if (!file) {
    return;
  }

  const preview = document.getElementById('photoPreview');
  preview.src = URL.createObjectURL(file);
  preview.classList.add('show');
}

async function logoutUser() {
  await fetch('php/logout.php');
  window.location.href = 'login.php';
}

function setFieldValue(id, value) {
  const field = document.getElementById(id);
  if (field) {
    field.value = value;
  }
}

function parseList(value) {
  return String(value || '')
    .split(/[\n,]+/)
    .map((item) => item.trim())
    .filter(Boolean);
}

function escapeHtml(value) {
  return String(value)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}
</script>
</body>
</html>
