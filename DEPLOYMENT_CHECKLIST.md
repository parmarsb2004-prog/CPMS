# CPMS Profile System - Deployment Checklist

## ✅ Pre-Deployment Verification

- [ ] All new files exist:
  - [ ] `php/migrations.php`
  - [ ] `php/profile_api.php`
  - [ ] `php/check_profile_completion.php`
  - [ ] `php/post_login_redirect.php`
  - [ ] `student-profile-setup-new.php`
  - [ ] `js/profile-setup.js`
  - [ ] `profile-check.html`
  - [ ] `PROFILE_INTEGRATION_GUIDE.md`

- [ ] No syntax errors (all files validated)

- [ ] Database tables:
  - [ ] `users` table exists with: id, username, email, password, role
  - [ ] `student_profiles` table will auto-create on first API call

---

## 🚀 Deployment Steps (5 minutes)

### Step 1: Backup Old Files (OPTIONAL)
```bash
# Create backup of old profile system
cp student-profile-setup.php student-profile-setup.php.bak
cp js/*.* js/backup/
```

### Step 2: Update Login Process
Edit `php/login_process.php` (or wherever login redirects):

```php
// Find this line:
// header('Location: student-dashboard.php');

// Replace with:
header('Location: ../profile-check.html');

// Make sure to also set email:
$_SESSION['email'] = $userEmail;  // Add this if not present
```

Refer to `php/LOGIN_UPDATE_EXAMPLE.php` for full example.

### Step 3: Clear Any Old Profile Completeness Logic
Search entire codebase for:
```bash
grep -r "profile_completion" .
grep -r "profile_gate" .
grep -r "80%" .
```

Remove old logic - new system uses `profile_completed` boolean in `student_profiles` table.

### Step 4: Test Fresh Install
1. Open `http://localhost/UVPCE/profile-check.html`
2. Should redirect to login (if not authenticated)
3. Login as student
4. Should redirect to profile form
5. Fill form and submit
6. Should show success and redirect to dashboard
7. Login again
8. Should go directly to dashboard

### Step 5: Verify Database
```sql
-- Check new table was created
SHOW TABLES LIKE 'student_profiles';

-- Check a profile was saved
SELECT * FROM student_profiles WHERE user_id = 1;
```

---

## 📋 File Manifest & Purpose

| File | Purpose | Type |
|------|---------|------|
| `php/migrations.php` | Auto-create student_profiles table | PHP |
| `php/profile_api.php` | Get/POST profile data | API Endpoint |
| `php/check_profile_completion.php` | Check completion status | API Endpoint |
| `php/post_login_redirect.php` | Role-based redirect handler | Utility |
| `student-profile-setup-new.php` | 4-step form (with PHP auth) | Frontend |
| `profile-check.html` | Auto-redirect landing page | HTML/JS |
| `js/profile-setup.js` | Form logic & validation | JavaScript |
| `PROFILE_INTEGRATION_GUIDE.md` | Complete documentation | Docs |
| `php/LOGIN_UPDATE_EXAMPLE.php` | Sample login code | Reference |

---

## 🔧 Configuration

### Database Connection
Ensure `php/config.php` has correct DB settings:
```php
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'cpms_db');
```

### Session Management
`php/config.php` already handles sessions:
```php
bootstrap_session();  // Called automatically
```

### Email/Username Field
Make sure `users` table has `email` column and it's populated.

---

## ⚠️ Potential Issues & Fixes

### Issue 1: "Migration file not found"
**Fix:** Ensure `php/migrations.php` exists and is included in `php/profile_api.php`
```php
require_once __DIR__ . '/../php/migrations.php';  // This line must exist
```

### Issue 2: Old profile system interfering
**Fix:** Disable or delete old student-profile-setup.php
```bash
# Backup first
mv student-profile-setup.php student-profile-setup.php.OLD

# Or just don't link to it
# Remove any navigation links pointing to old file
```

### Issue 3: Session not persisting
**Fix:** Ensure `checkStudentAuth()` is called at start of profile files
```php
<?php
require_once 'php/auth_check.php';
checkStudentAuth();  // Must be called first
```

### Issue 4: Profile data not saving
**Fix:** Check browser console for API errors
```javascript
// In profile-setup.js, search for fetch() calls
// Add .catch() handlers
.catch(err => console.error('API Error:', err))
```

---

## 📊 Data Flow After Deployment

```
LOGIN FLOW:
User Login
  ↓
login_process.php
  ↓ (validate credentials)
  ↓ set $_SESSION['user_id'], $_SESSION['email']
  ↓ redirect to profile-check.html
  ↓
profile-check.html
  ↓ (fetch php/check_profile_completion.php)
  ↓
Check API result
  ├→ profile_completed = true
  │    ↓
  │    redirect → student-dashboard.php ✅
  │
  └→ profile_completed = false
       ↓
       redirect → student-profile-setup-new.php
       ↓ (show 4-step form)
       ↓
       User fills & submits
       ↓
       PHP saves to student_profiles table
       ↓
       Set profile_completed = TRUE
       ↓
       Redirect to dashboard ✅
```

---

## 🧹 Cleanup (AFTER testing and all working)

After verifying new system works perfectly, you can:

1. **Delete old profile files**
   ```bash
   rm student-profile-setup.php  # OLD system
   rm ProfileSetup.jsx            # Old React
   rm ProfileUpdate.jsx           # Old React
   ```

2. **Remove old API endpoints**
   ```bash
   rm php/get_profile.php         # OLD API
   rm php/save_profile.php        # OLD API
   ```

3. **Archive old migration scripts**
   ```bash
   mkdir archive/
   mv setup_db.php archive/
   mv db_extensions.sql archive/
   ```

**⚠️ BACKUP EVERYTHING FIRST!**

---

## 🎯 Success Criteria

You'll know it's working when:

✅ New student login → sees profile form
✅ Submit form → success message → dashboard
✅ Login again → goes straight to dashboard  
✅ Edit profile in dashboard → can save changes
✅ Check DB → `student_profiles` table has data
✅ Completion % updates correctly
✅ No old profile system interfering

---

## 🆘 Quick Troubleshooting

```bash
# Check if tables exist
mysql -u root cpms_db -e "SHOW TABLES LIKE 'student_profiles';"

# Check if data was saved
mysql -u root cpms_db -e "SELECT * FROM student_profiles LIMIT 1;"

# Check PHP errors
tail -f storage/logs/php-errors.log

# Check browser console
F12 → Console tab → Look for red errors
```

---

## 📞 Support Contacts

- **Database Issues:** Check `php/config.php`
- **Session Issues:** Check `php/auth_check.php`
- **API Issues:** Check `php/profile_api.php`
- **Frontend Issues:** Check browser console (F12)
- **Validation Issues:** Check `js/profile-setup.js` line ~500+

---

**Estimated Deployment Time:** 5-10 minutes  
**Risk Level:** Low (backward compatible)  
**Rollback Plan:** Restore from backup, revert login process

Last Updated: April 2026
