<?php 
require_once 'php/config.php'; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Registration — CPMS Portal</title>
<link rel="stylesheet" href="css/style.css">
<style>
body { min-height:100vh; background:var(--bg); padding-top:64px; }
.reg-page { display:flex; min-height:calc(100vh - 64px); }
.reg-left {
  width:360px; flex-shrink:0;
  background: linear-gradient(160deg, var(--pink), var(--orange));
  padding:48px 36px; color:#fff;
  display:flex; flex-direction:column; justify-content:center;
  position:relative; overflow:hidden;
}
.reg-left::before { content:''; position:absolute; width:250px; height:250px; background:rgba(255,255,255,0.06); border-radius:50%; top:-60px; right:-60px; }
.reg-left h2 { font-family:'Nunito',sans-serif; font-weight:900; font-size:24px; margin-bottom:10px; }
.reg-left p { opacity:0.85; font-size:13px; line-height:1.7; margin-bottom:28px; }
.reg-stat { display:flex; align-items:center; gap:10px; margin-bottom:12px; font-size:13px; background:rgba(255,255,255,0.12); padding:10px 14px; border-radius:10px; }
.reg-right { flex:1; padding:36px; overflow-y:auto; }
.reg-card { background:var(--card-bg); border-radius:16px; padding:32px; border:1px solid var(--border); max-width:680px; margin:0 auto; }
.reg-card-title { font-family:'Nunito',sans-serif; font-weight:900; font-size:22px; color:var(--text); margin-bottom:4px; }
.reg-card-sub { font-size:13px; color:var(--text-muted); margin-bottom:24px; }
.reg-step { display:none; }
.reg-step.active { display:block; }
.step-title { font-family:'Nunito',sans-serif; font-weight:800; font-size:16px; color:var(--pink); margin-bottom:20px; display:flex; align-items:center; gap:8px; }
@media (max-width:900px) { .reg-left { display:none; } }
</style>
</head>
<body>
<div id="preloader"><div class="preloader-logo">CP</div><div class="preloader-text">CPMS Portal <span class="preloader-dots"><span>.</span><span>.</span><span>.</span></span></div></div>
<nav class="navbar" style="position:fixed;top:0;left:0;right:0;z-index:1000;">
  <a href="index.html" class="nav-brand"><div class="nav-logo-box">CP</div><span class="nav-brand-text">CPMS <span>Portal</span></span></a>
  <div class="nav-actions">
    <button class="dark-toggle" id="darkToggle" onclick="toggleDarkMode()">🌙</button>
    <a href="login.php" class="btn btn-outline-pink btn-sm">Login</a>
  </div>
</nav>

<div class="reg-page">
  <div class="reg-left">
    <div class="reg-icon" style="font-size:64px;margin-bottom:20px;">🎓</div>
    <h2>Start Your Placement Journey</h2>
    <p>Create your profile and get discovered by top recruiters visiting our campus.</p>
    <div class="reg-stat">🏢 <span><strong>50+</strong> Companies recruiting</span></div>
    <div class="reg-stat">💼 <span><strong>500+</strong> Students placed</span></div>
    <div class="reg-stat">💰 <span><strong>₹12 LPA</strong> Highest package</span></div>
  </div>

  <div class="reg-right">
    <div class="reg-card">
      <h2 class="reg-card-title">Create Student Account</h2>
      <p class="reg-card-sub">Fill in your academic and personal details to get started.</p>

      <form id="studentRegForm" onsubmit="event.preventDefault(); handleBackendRegistration(this);">
        
        <!-- Step 1: Basic Info -->
        <div class="reg-step active" id="step1">
          <h3 class="step-title">Step 1: Basic Details</h3>
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label required">Full Name</label>
              <input type="text" name="full_name" class="form-control" placeholder="John Doe" required>
            </div>
            <div class="form-group">
              <label class="form-label required">Roll Number</label>
              <input type="text" name="roll_number" class="form-control" placeholder="CS2021045" required>
            </div>
            <div class="form-group">
              <label class="form-label required">Email Address</label>
              <input type="email" name="email" class="form-control" placeholder="john@college.edu" required>
            </div>
            <div class="form-group">
              <label class="form-label required">Phone Number</label>
              <input type="tel" name="phone" class="form-control" placeholder="9876543210" required maxlength="10">
            </div>
          </div>
          <button type="button" class="btn btn-pink btn-block mt-12" onclick="goToStep(2)">Next: Educational Info →</button>
        </div>

        <!-- Step 2: Education -->
        <div class="reg-step" id="step2">
          <h3 class="step-title">Step 2: Education</h3>
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label required">Branch/Department</label>
              <select name="department" class="form-control" required>
                <option value="">Select Branch</option>
                <option>Computer Science</option>
                <option>Information Technology</option>
                <option>Mechanical</option>
                <option>Civil</option>
                <option>Electrical</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label required">Current Semester</label>
              <select name="semester" class="form-control" required>
                <option value="">Select Semester</option>
                <option>1</option><option>2</option><option>3</option><option>4</option><option>5</option><option>6</option><option>7</option><option>8</option>
              </select>
            </div>
          </div>
          <div style="display:flex; gap: 12px; margin-top:16px;">
            <button type="button" class="btn btn-outline-pink" style="flex:1" onclick="goToStep(1)">← Back</button>
            <button type="button" class="btn btn-pink" style="flex:1" onclick="goToStep(3)">Next: Account Security →</button>
          </div>
        </div>

        <!-- Step 3: Security -->
        <div class="reg-step" id="step3">
          <h3 class="step-title">Step 3: Security</h3>
          <div class="form-group">
            <label class="form-label required">Create Password</label>
            <input type="password" name="password" class="form-control" placeholder="Min 8 chars, 1 Upper, 1 Special" required>
            <p style="font-size:11px;color:var(--text-muted);margin-top:4px;">Rules: First char must be Uppercase, min 1 special char, min 8 total.</p>
          </div>
          <div class="form-group">
            <label class="form-label required">Confirm Password</label>
            <input type="password" name="confirm_password" class="form-control" placeholder="Repeat your password" required>
          </div>
          
          <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
          
          <div style="display:flex; gap: 12px; margin-top:24px;">
            <button type="button" class="btn btn-outline-pink" style="flex:1" onclick="goToStep(2)">← Back</button>
            <button type="submit" class="btn btn-pink" style="flex:1">Complete Registration ✓</button>
          </div>
        </div>
      </form>
      <p style="text-align:center;margin-top:24px;font-size:13px;color:var(--text-muted);">
        Recruiter? <a href="company-register.php" style="color:var(--orange);font-weight:700;">Register your Company →</a>
      </p>
    </div>
  </div>
</div>

<script src="js/main.js"></script>
<script>
function goToStep(step) {
  document.querySelectorAll('.reg-step').forEach(s => s.classList.remove('active'));
  document.getElementById('step' + step).classList.add('active');
}
</script>
</body>
</html>
