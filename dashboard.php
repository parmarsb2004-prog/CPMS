<?php
declare(strict_types=1);

require_once __DIR__ . '/php/auth_check.php';
require_once __DIR__ . '/functions.php';

checkStudentAuth();

$conn = db();
$student = fetch_student($conn, (int) ($_SESSION['user_id'] ?? 0));
if ($student === null) {
    $conn->close();
    header('Location: login.php');
    exit;
}

$studentId = (int) $student['id'];
$applicationsCount = count_student_applications($conn, $studentId);
$shortlistedCount = count_student_shortlisted($conn, $studentId);
$quizCount = count_student_quizzes($conn, $studentId);
$resumeCount = count_student_resumes($conn, $studentId);
$recentApplications = fetch_recent_applications($conn, $studentId, 3);
$latestScan = fetch_latest_resume_scan($conn, $studentId);
$sections = profile_section_status($student);
$profileCompletion = $student['profile_completion'] ?? ['score' => 0, 'complete' => false];
$conn->close();

$fullName = trim((string) ($student['full_name'] ?? 'Student'));
$nameParts = array_values(array_filter(explode(' ', $fullName)));
$initials = '';
if (!empty($nameParts)) {
    $initials = strtoupper(substr($nameParts[0], 0, 1));
    if (isset($nameParts[1])) {
        $initials .= strtoupper(substr($nameParts[1], 0, 1));
    }
}
$initials = $initials !== '' ? $initials : 'ST';
$bannerTitle = $profileCompletion['complete'] ?? false
    ? 'Profile is application-ready. Welcome to your dashboard.'
    : 'Your dashboard is ready. Complete 80% profile to unlock applications.';
$bannerText = $profileCompletion['complete'] ?? false
    ? 'You can access all student tools and apply to available companies.'
    : 'All student features remain available. Only company applications stay locked until your profile reaches 80%.';

function status_badge(string $status): array
{
    $status = strtolower($status);
    if ($status === 'shortlisted' || $status === 'selected') {
        return ['bg' => '#e6f4ef', 'color' => '#2d9e75', 'label' => ucfirst($status)];
    }
    if ($status === 'rejected') {
        return ['bg' => '#ffe9e7', 'color' => '#c14531', 'label' => 'Rejected'];
    }
    if ($status === 'applied') {
        return ['bg' => '#ebf5fb', 'color' => '#2471a3', 'label' => 'Applied'];
    }
    return ['bg' => '#fef3c7', 'color' => '#b45309', 'label' => ucfirst($status)];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Dashboard | CPMS</title>
<style>
<?php echo file_get_contents(__DIR__ . '/cpms_dashboard_concept_3_inline.css'); ?>
</style>
</head>
<body class="c3">
  <div style="padding:6px 16px;background:#fff;border-bottom:0.5px solid #e2e8f0;">
    <span class="label-c3">Concept 3 â€” Compact + Success Banner Style</span>
  </div>
  <div class="c3-top">
    <div class="c3-logo">
      <div class="c3lbox">CP</div>
      <div class="c3lname">CPMS â€” Student Portal</div>
    </div>
    <div class="c3-user">
      <div class="c3-av"><?php echo htmlspecialchars($initials); ?></div>
      <span><?php echo htmlspecialchars($fullName); ?> &nbsp;|&nbsp; <a href="php/logout.php" style="color:#718096;text-decoration:none;">Logout</a></span>
    </div>
  </div>
  <div class="c3-subnav">
    <div class="snav active" data-target="dashboard">Dashboard</div>
    <div class="snav" data-target="resume">AI Resume</div>
    <div class="snav" data-target="companies">Companies</div>
    <div class="snav" data-target="applications">My Applications</div>
    <div class="snav" data-target="quiz">Quiz & Practice</div>
  </div>
  <div class="c3-body">
    <div class="success-banner">
      <div class="check-circle">
        <svg width="16" height="16" fill="none" stroke="#fff" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg>
      </div>
      <div class="banner-text">
        <h4><?php echo htmlspecialchars($bannerTitle); ?></h4>
        <p><?php echo htmlspecialchars($bannerText); ?></p>
      </div>
    </div>
    <div class="stats3">
      <div class="s3card">
        <div class="s3icon" style="background:#e6f4ef;"><svg width="14" height="14" fill="none" stroke="#2d9e75" stroke-width="2" viewBox="0 0 24 24"><path d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745"/><rect x="2" y="7" width="20" height="14" rx="2"/></svg></div>
        <div><div class="s3num"><?php echo $applicationsCount; ?></div><div class="s3lbl">Applications</div></div>
      </div>
      <div class="s3card">
        <div class="s3icon" style="background:#fef3c7;"><svg width="14" height="14" fill="none" stroke="#b45309" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg></div>
        <div><div class="s3num"><?php echo $shortlistedCount; ?></div><div class="s3lbl">Shortlisted</div></div>
      </div>
      <div class="s3card">
        <div class="s3icon" style="background:#ebf5fb;"><svg width="14" height="14" fill="none" stroke="#2471a3" stroke-width="2" viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/></svg></div>
        <div><div class="s3num"><?php echo $quizCount; ?></div><div class="s3lbl">Quizzes Done</div></div>
      </div>
      <div class="s3card">
        <div class="s3icon" style="background:#f3e8ff;"><svg width="14" height="14" fill="none" stroke="#7c3aed" stroke-width="2" viewBox="0 0 24 24"><path d="M13 3H6a2 2 0 00-2 2v14a2 2 0 002 2h12a2 2 0 002-2V8z"/></svg></div>
        <div><div class="s3num"><?php echo $resumeCount; ?></div><div class="s3lbl">Resumes</div></div>
      </div>
    </div>
    <div class="main3">
      <div>
        <div style="font-size:12px;font-weight:500;color:#4a5568;margin-bottom:8px;">Your placement tools</div>
        <div class="feat3-grid">
          <div class="f3card">
            <div class="f3head"><div class="f3icon" style="background:#e6f4ef;"><svg width="12" height="12" fill="none" stroke="#2d9e75" stroke-width="2" viewBox="0 0 24 24"><path d="M9 12h6M9 16h6M13 3H6a2 2 0 00-2 2v14a2 2 0 002 2h12a2 2 0 002-2V8z"/></svg></div><div class="f3title">AI Resume Builder</div></div>
            <div class="f3desc">Generate a professional resume using your profile data.</div>
            <button class="f3btn" id="btnResume">Build Now</button>
          </div>
          <div class="f3card">
            <div class="f3head"><div class="f3icon" style="background:#ebf5fb;"><svg width="12" height="12" fill="none" stroke="#2471a3" stroke-width="2" viewBox="0 0 24 24"><path d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M16 12l-4 4-4-4M12 16V4"/></svg></div><div class="f3title">Download Resume (PDF)</div></div>
            <div class="f3desc">Export your resume as a PDF with one click.</div>
            <button class="f3btn" id="btnDownload" style="color:#2471a3;">Download</button>
          </div>
          <div class="f3card">
            <div class="f3head"><div class="f3icon" style="background:#fef3c7;"><svg width="12" height="12" fill="none" stroke="#b45309" stroke-width="2" viewBox="0 0 24 24"><path d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745"/></svg></div><div class="f3title">Apply to Companies</div></div>
            <div class="f3desc">Browse and apply to campus placement drives.</div>
            <button class="f3btn" id="btnCompanies" style="color:#b45309;">Browse</button>
          </div>
          <div class="f3card">
            <div class="f3head"><div class="f3icon" style="background:#f3e8ff;"><svg width="12" height="12" fill="none" stroke="#7c3aed" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg></div><div class="f3title">Application Status</div></div>
            <div class="f3desc">Track real-time status of your job applications.</div>
            <button class="f3btn" id="btnApplications" style="color:#7c3aed;">View Status</button>
          </div>
          <div class="f3card">
            <div class="f3head"><div class="f3icon" style="background:#fce7f3;"><svg width="12" height="12" fill="none" stroke="#be185d" stroke-width="2" viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/></svg></div><div class="f3title">Quiz & Aptitude</div></div>
            <div class="f3desc">Attempt timed aptitude and reasoning tests.</div>
            <button class="f3btn" id="btnQuiz" style="color:#be185d;">Start Quiz</button>
          </div>
          <div class="f3card">
            <div class="f3head"><div class="f3icon" style="background:#e6f4ef;"><svg width="12" height="12" fill="none" stroke="#2d9e75" stroke-width="2" viewBox="0 0 24 24"><path d="M12 14l9-5-9-5-9 5 9 5z"/></svg></div><div class="f3title">Reasoning Practice</div></div>
            <div class="f3desc">Practice verbal and logical reasoning sets.</div>
            <button class="f3btn" id="btnPractice">Practice</button>
          </div>
        </div>
      </div>
      <div class="side3">
        <div class="side3card">
          <div class="sc3title">Recent Applications</div>
          <?php if (empty($recentApplications)): ?>
            <div class="sc3row"><span>No applications yet.</span><span></span></div>
          <?php else: ?>
            <?php foreach ($recentApplications as $application): $badge = status_badge($application['status'] ?? 'Applied'); ?>
              <div class="sc3row">
                <span><?php echo htmlspecialchars($application['company_name'] ?? ''); ?></span>
                <span style="background:<?php echo $badge['bg']; ?>;color:<?php echo $badge['color']; ?>;padding:2px 7px;border-radius:999px;font-size:10px;"><?php echo htmlspecialchars($badge['label']); ?></span>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
        <div class="side3card">
          <div class="sc3title">Quiz Progress</div>
          <div style="margin-bottom:8px;">
            <div class="sc3row" style="border-bottom:none;padding-bottom:3px;"><span>Aptitude</span><span style="color:#2d9e75;font-size:11px;font-weight:500;"><?php echo min(100, $quizCount * 10); ?>%</span></div>
            <div class="pb"><div class="pbf" style="width:<?php echo min(100, $quizCount * 10); ?>%;"></div></div>
          </div>
          <div style="margin-bottom:8px;">
            <div class="sc3row" style="border-bottom:none;padding-bottom:3px;"><span>Reasoning</span><span style="color:#f59e0b;font-size:11px;font-weight:500;"><?php echo min(100, $quizCount * 8); ?>%</span></div>
            <div class="pb"><div class="pbf" style="width:<?php echo min(100, $quizCount * 8); ?>%;background:#f59e0b;"></div></div>
          </div>
          <div>
            <div class="sc3row" style="border-bottom:none;padding-bottom:3px;"><span>Verbal</span><span style="color:#2d9e75;font-size:11px;font-weight:500;"><?php echo min(100, $quizCount * 12); ?>%</span></div>
            <div class="pb"><div class="pbf" style="width:<?php echo min(100, $quizCount * 12); ?>%;"></div></div>
          </div>
        </div>
        <div class="side3card">
          <div class="sc3title">Profile Completion</div>
          <div class="sc3row"><span>Personal Info</span>
            <?php if ($sections['personal']): ?>
              <svg width="12" height="12" fill="none" stroke="#2d9e75" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg>
            <?php else: ?>
              <svg width="12" height="12" fill="none" stroke="#f59e0b" stroke-width="2.5" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/></svg>
            <?php endif; ?>
          </div>
          <div class="sc3row"><span>Academic Info</span>
            <?php if ($sections['academic']): ?>
              <svg width="12" height="12" fill="none" stroke="#2d9e75" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg>
            <?php else: ?>
              <svg width="12" height="12" fill="none" stroke="#f59e0b" stroke-width="2.5" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/></svg>
            <?php endif; ?>
          </div>
          <div class="sc3row"><span>Skills</span>
            <?php if ($sections['skills']): ?>
              <svg width="12" height="12" fill="none" stroke="#2d9e75" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg>
            <?php else: ?>
              <svg width="12" height="12" fill="none" stroke="#f59e0b" stroke-width="2.5" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/></svg>
            <?php endif; ?>
          </div>
        </div>
        <div class="side3card">
          <div class="sc3title">ATS Resume Scan</div>
          <?php if ($latestScan): ?>
            <div class="sc3row"><span>Latest Score</span><span style="color:#2d9e75;font-weight:700;"><?php echo (int) $latestScan['ats_score']; ?>%</span></div>
            <div class="sc3row"><span>Scanned</span><span><?php echo htmlspecialchars((string) $latestScan['scanned_at']); ?></span></div>
          <?php else: ?>
            <div class="sc3row"><span>No scans yet</span><span></span></div>
          <?php endif; ?>
          <div style="margin-top:8px;">
            <a href="resume_builder.php#ats-scan" class="f3btn" style="text-decoration:none;">Upload Resume</a>
          </div>
        </div>
      </div>
    </div>
  </div>

<script>
  const routes = {
    resume: 'resume_builder.php',
    companies: 'companies.php',
    applications: 'my_applications.php',
    quiz: 'quiz.php',
    practice: 'practice.php',
  };
  document.querySelectorAll('.snav').forEach((item) => {
    item.addEventListener('click', () => {
      const target = item.dataset.target;
      if (routes[target]) {
        window.location.href = routes[target];
      }
    });
  });

  document.getElementById('btnResume').addEventListener('click', () => {
    window.location.href = 'resume_builder.php';
  });
  document.getElementById('btnDownload').addEventListener('click', () => {
    window.location.href = 'php/resume_api.php?action=download';
  });
  document.getElementById('btnCompanies').addEventListener('click', () => {
    window.location.href = 'companies.php';
  });
  document.getElementById('btnApplications').addEventListener('click', () => {
    window.location.href = 'my_applications.php';
  });
  document.getElementById('btnQuiz').addEventListener('click', () => {
    window.location.href = 'quiz.php';
  });
  document.getElementById('btnPractice').addEventListener('click', () => {
    window.location.href = 'practice.php';
  });
</script>
</body>
</html>
