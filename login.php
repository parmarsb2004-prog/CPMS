<?php 
require_once 'php/config.php'; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — CPMS Portal</title>
<link rel="stylesheet" href="css/style.css">
<style>
body { min-height: 100vh; display:flex; flex-direction:column; background: var(--bg); }
.login-page { flex:1; display:flex; min-height:100vh; }
.login-left {
  width: 420px; flex-shrink: 0;
  background: linear-gradient(160deg, var(--pink) 0%, var(--orange) 100%);
  display: flex; flex-direction: column;
  padding: 48px 40px; color: #fff;
  position: relative; overflow: hidden;
}
.ll-logo { display:flex; align-items:center; gap:10px; margin-bottom:48px; }
.ll-logo-box { width:38px; height:38px; background:rgba(255,255,255,0.25); border-radius:10px; display:flex; align-items:center; justify-content:center; font-family:'Nunito',sans-serif; font-weight:900; font-size:15px; }
.ll-headline { font-family:'Nunito',sans-serif; font-weight:900; font-size:30px; line-height:1.25; margin-bottom:12px; }
.login-right { flex:1; display:flex; align-items:center; justify-content:center; padding: 48px 32px; }
.login-card { background: var(--card-bg); border-radius: 16px; padding: 36px; width: 100%; max-width: 420px; border: 1px solid var(--border); box-shadow: var(--shadow); }
.role-tabs { display:flex; gap:4px; background:var(--bg); padding:4px; border-radius:10px; margin-bottom:24px; border:1px solid var(--border); }
.role-tab { flex:1; padding:9px 6px; border:none; border-radius:8px; background:transparent; color:var(--text-muted); font-family:'Poppins',sans-serif; font-size:12px; font-weight:600; cursor:pointer; transition:all 0.2s; }
.role-tab.active { background:linear-gradient(135deg, var(--sky), var(--deep-sky)); color:#fff; }

@media (max-width:900px) { .login-left { display:none; } }
</style>
</head>
<body>
<div id="preloader"><div class="preloader-logo">CP</div><div class="preloader-text">CPMS Portal <span class="preloader-dots"><span>.</span><span>.</span><span>.</span></span></div></div>

<div class="login-page">
  <div class="login-left">
    <div class="ll-logo"><div class="ll-logo-box">CP</div><span style="font-weight:900;">CPMS Portal</span></div>
    <div style="flex:1;">
      <h2 class="ll-headline">Your Career Journey<br>Starts Here</h2>
      <p style="opacity:0.85;font-size:14px;line-height:1.7;">Join thousands of students and recruiters on India's most advanced campus placement platform.</p>
    </div>
  </div>

  <div class="login-right">
    <div class="login-card">
<div style="margin-bottom:24px;">
        <?php if (isset($_GET['reset']) && $_GET['reset'] === 'success'): ?>
          <div class="alert alert-success alert-dismissible fade show mb-3 p-3" role="alert" style="border-radius:12px; border: none; background: linear-gradient(135deg, #10b981, #059669); color: white;">
            <i class="bi bi-check-circle-fill me-2"></i>
            <strong>Password Reset Successful!</strong><br>
            Please login with your new password.
            <button type="button" class="btn-close btn-close-white ms-3 p-1" data-bs-dismiss="alert" aria-label="Close" style="opacity: 0.8;"></button>
          </div>
          <script>
            setTimeout(() => {
              const alert = document.querySelector('.alert-success');
              if (alert) alert.remove();
            }, 8000);
          </script>
        <?php endif; ?>
        <h2 style="font-family:'Nunito',sans-serif;font-weight:900;font-size:24px;color:var(--text);">Welcome back 👋</h2>
        <p style="font-size:13px;color:var(--text-muted);">Login to your account to continue</p>
      </div>

      <div class="role-tabs">
        <button class="role-tab active" data-role="student" onclick="setRole(this)">🎓 Student</button>
        <button class="role-tab" data-role="recruiter" onclick="setRole(this)">🏢 Recruiter</button>
        <button class="role-tab" data-role="admin" onclick="setRole(this)">👨‍💼 Admin</button>
      </div>

      <form id="loginForm" onsubmit="event.preventDefault(); handleBackendLogin(this);">
        <div class="form-group">
          <label class="form-label required">UserID / Email / Phone</label>
          <input type="text" name="identifier" id="identifier" class="form-control" placeholder="Enter Roll No, Email or Phone" required>
        </div>
        <div class="form-group">
          <label class="form-label required">Password</label>
          <input type="password" name="password" id="password" class="form-control" placeholder="Enter your password" required>
        </div>
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
        <button type="submit" class="btn btn-pink btn-block">Login to Continue ✓</button>
      </form>
      <div style="text-align:center;margin-top:24px;font-size:13px;color:var(--text-muted);">
        Don't have an account? <br>
        <a href="register.php" style="color:var(--pink);font-weight:700;">Register as Student</a> ·
        <a href="company-register.php" style="color:var(--orange);font-weight:700;">Company Register</a>
      </div>
    </div>
  </div>
</div>

<script src="js/main.js"></script>
<script>
function setRole(btn) {
  document.querySelectorAll('.role-tab').forEach(t => t.classList.remove('active'));
  btn.classList.add('active');
}

function handleBackendLogin(form) {
  const btn = form.querySelector('button[type="submit"]');
  const origText = btn.textContent;
  btn.disabled = true;
  btn.textContent = 'Logging in...';

  const fd = new FormData(form);

  fetch('php/login_process.php', {
    method: 'POST',
    body: fd
  })
  .then(r => r.json())
  .then(res => {
    if (res.status === 'success') {
      // Store role for JS-side quick checks (session is the real guard)
      localStorage.setItem('cpms_role', res.role);
      showToast(res.message, 'success');
      setTimeout(() => window.location.href = res.redirect, 800);
    } else {
      showToast(res.message, 'error');
      btn.disabled = false;
      btn.textContent = origText;
    }
  })
  .catch(err => {
    showToast('Network error. Is XAMPP running?', 'error');
    btn.disabled = false;
    btn.textContent = origText;
  });
}
</script>
</body>
</html>
