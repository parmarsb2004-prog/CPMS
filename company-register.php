<?php 
require_once 'php/auth_check.php'; 

// Basic check if already logged in as something else
if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') !== 'recruiter') {
    header('Location: login.php');
    exit;
}

$isLoggedIn = isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'recruiter';
$recruiter = null;

if ($isLoggedIn) {
    $conn = get_db_connection();
    $stmt = $conn->prepare("SELECT * FROM recruiters WHERE user_id = ?");
    $stmt->bind_param('i', $_SESSION['user_id']);
    $stmt->execute();
    $recruiter = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $conn->close();

    // If profile already complete and not in edit mode, redirect to dashboard
    if ($recruiter && (int)$recruiter['profile_complete'] === 1 && !isset($_GET['edit'])) {
        header('Location: recruiter-dashboard.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo $isLoggedIn ? 'Complete Company Profile' : 'Company Registration'; ?> — CPMS Portal</title>
<link rel="stylesheet" href="css/style.css">
<style>
body { min-height:100vh; background:var(--bg); padding-top:64px; }
.co-reg-page { display:flex; min-height:calc(100vh - 64px); }
.co-left {
  width:360px; flex-shrink:0;
  background:linear-gradient(160deg, var(--orange), var(--sky));
  padding:48px 36px; color:#fff;
  display:flex; flex-direction:column; justify-content:center;
  position:relative; overflow:hidden;
}
.co-left::before { content:''; position:absolute; width:260px; height:260px; background:rgba(255,255,255,0.06); border-radius:50%; top:-60px; right:-60px; }
.co-left h2 { font-family:'Nunito',sans-serif; font-weight:900; font-size:24px; margin-bottom:10px; }
.co-left p { opacity:0.85; font-size:13px; line-height:1.7; margin-bottom:28px; }
.co-stat { display:flex; align-items:center; gap:10px; margin-bottom:12px; font-size:13px; background:rgba(255,255,255,0.12); padding:10px 14px; border-radius:10px; }
.co-right { flex:1; padding:36px; overflow-y:auto; }
.co-card { background:var(--card-bg); border-radius:16px; padding:32px; border:1px solid var(--border); max-width:680px; margin:0 auto; }
.co-card-title { font-family:'Nunito',sans-serif; font-weight:900; font-size:22px; color:var(--text); margin-bottom:4px; }
.co-card-sub { font-size:13px; color:var(--text-muted); margin-bottom:24px; }
.section-head { font-family:'Nunito',sans-serif; font-weight:800; font-size:13px; color:var(--text); margin-bottom:14px; padding-bottom:8px; border-bottom:1px solid var(--border); display:flex; align-items:center; gap:8px; margin-top:24px; }
@media (max-width:900px) { .co-left { display:none; } }
</style>
</head>
<body>
<div id="preloader"><div class="preloader-logo">CP</div><div class="preloader-text">CPMS Portal <span class="preloader-dots"><span>.</span><span>.</span><span>.</span></span></div></div>
<nav class="navbar" style="position:fixed;top:0;left:0;right:0;z-index:1000;">
  <a href="index.html" class="nav-brand"><div class="nav-logo-box">CP</div><span class="nav-brand-text">CPMS <span>Portal</span></span></a>
  <div class="nav-actions">
    <button class="dark-toggle" id="darkToggle" onclick="toggleDarkMode()">🌙</button>
    <?php if ($isLoggedIn): ?>
        <a href="recruiter-dashboard.php" class="btn btn-outline-pink btn-sm">Dashboard</a>
        <a href="php/logout.php" class="btn btn-pink btn-sm">Logout</a>
    <?php else: ?>
        <a href="login.php" class="btn btn-outline-pink btn-sm">Login</a>
    <?php endif; ?>
  </div>
</nav>

<div class="co-reg-page">
  <div class="co-left">
    <div class="co-icon" style="font-size:64px;margin-bottom:20px;">🏢</div>
    <h2>Partner With Us for Campus Recruitment</h2>
    <p>Access India's top engineering talent. Post drives, filter candidates, and hire the best.</p>
    <div class="co-stat">🎓 <span><strong>500+</strong> Students placed</span></div>
    <div class="co-stat">🏢 <span><strong>50+</strong> Companies onboarded</span></div>
    <div class="co-stat">⭐ <span><strong>98%</strong> Satisfaction rate</span></div>
  </div>

  <div class="co-right">
    <div class="co-card">
      <h2 class="co-card-title"><?php echo $isLoggedIn ? 'Complete Your Profile' : 'Register Your Company'; ?></h2>
      <p class="co-card-sub"><?php echo $isLoggedIn ? 'Kindly provide additional details to unlock hiring features.' : 'Fill in your company details to start recruiting from our campus.'; ?></p>

      <form id="recruiterRegForm" onsubmit="event.preventDefault(); <?php echo $isLoggedIn ? 'handleProfileUpdate(this);' : 'handleBackendRegistration(this);'; ?>">
        <div class="section-head">🏢 Section A — Company Information</div>
        <div class="grid-2">
          <div class="form-group"><label class="form-label required">Company Name</label><input type="text" name="company_name" class="form-control" placeholder="e.g. TCS, Infosys, Google" required value="<?php echo htmlspecialchars($recruiter['company_name'] ?? ''); ?>"></div>
          <div class="form-group"><label class="form-label required">Industry Type</label>
            <select name="company_type" class="form-control" required>
                <option value="">Select Industry</option>
                <?php 
                $industries = ['Information Technology', 'Finance & Banking', 'Manufacturing', 'Healthcare', 'Consulting', 'E-Commerce', 'Telecom', 'Other'];
                foreach($industries as $ind) {
                    $sel = ($recruiter['industry_type'] ?? '') === $ind ? 'selected' : '';
                    echo "<option $sel>$ind</option>";
                }
                ?>
            </select>
          </div>
        </div>

        <div class="section-head">👤 Section B — HR / Contact Information</div>
        <div class="grid-2">
          <div class="form-group"><label class="form-label required">HR Manager Name</label><input type="text" name="contact_person" class="form-control" placeholder="Full Name" required value="<?php echo htmlspecialchars($recruiter['hr_name'] ?? ''); ?>"></div>
          <?php if (!$isLoggedIn): ?>
              <div class="form-group"><label class="form-label required">Official Email</label><input type="email" name="email" class="form-control" placeholder="hr@company.com" required></div>
              <div class="form-group"><label class="form-label required">Phone</label><input type="tel" name="phone" class="form-control" placeholder="9876543210" required maxlength="10"></div>
              <div class="form-group">
                <label class="form-label required">Create Password</label>
                <input type="password" name="password" class="form-control" placeholder="Min 8 chars, 1 Upper, 1 Special" required>
              </div>
          <?php else: ?>
              <div class="form-group"><label class="form-label">HR Designation</label><input type="text" name="hr_designation" class="form-control" placeholder="e.g. Talent Acquisition Lead" value="<?php echo htmlspecialchars($recruiter['hr_designation'] ?? ''); ?>"></div>
              <div class="form-group"><label class="form-label">Website</label><input type="url" name="website" class="form-control" placeholder="https://..." value="<?php echo htmlspecialchars($recruiter['website'] ?? ''); ?>"></div>
              <div class="form-group" style="grid-column: span 2;"><label class="form-label">About Company</label><textarea name="about_company" class="form-control" placeholder="Brief about your company..."><?php echo htmlspecialchars($recruiter['about_company'] ?? ''); ?></textarea></div>
          <?php endif; ?>
        </div>
        
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

        <button type="submit" class="btn btn-orange btn-block" style="margin-top:24px;"><?php echo $isLoggedIn ? 'Save Profile & Continue →' : 'Register Company →'; ?></button>
        <?php if (!$isLoggedIn): ?>
            <p style="text-align:center;margin-top:24px;font-size:13px;color:var(--text-muted);">
              Student? <a href="register.php" style="color:var(--pink);font-weight:700;">Create Student Profile →</a>
            </p>
        <?php endif; ?>
      </form>
    </div>
  </div>
</div>

<script src="js/main.js"></script>
<script>
async function handleProfileUpdate(form) {
    const formData = new FormData(form);
    // Map contact_person to hr_name and company_type to industry_type for update_profile.php
    const data = {
        company_name: formData.get('company_name'),
        industry_type: formData.get('company_type'),
        hr_name: formData.get('contact_person'),
        hr_designation: formData.get('hr_designation') || '',
        website: formData.get('website') || '',
        about_company: formData.get('about_company') || ''
    };

    try {
        const response = await fetch('php/update_profile.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await response.json();
        if (result.status === 'success') {
            alert('Profile updated successfully!');
            window.location.href = 'recruiter-dashboard.php';
        } else {
            alert(result.message || 'Error updating profile.');
        }
    } catch (e) {
        alert('An error occurred.');
    }
}
</script>
</body>
</html>
