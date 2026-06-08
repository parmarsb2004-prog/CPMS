# 📝 CPMS Profile System - Quick Reference Card

## 🎯 What Changed?

**OLD:** User had to manually fill a complicated profile form
**NEW:** 4-step wizard that auto-saves, validates, and redirects

---

## 🚀 Files You Need to Change

### 1. **php/login_process.php** (The Most Important!)

**FIND:**
```php
header('Location: student-dashboard.php');
```

**REPLACE WITH:**
```php
$_SESSION['email'] = $userEmail;  // Add this
header('Location: ../profile-check.html');  // New redirect
```

**Result:** Student login → Profile form (if not completed) or Dashboard (if completed)

---

## 📂 New Files Created

```
Backend:
✅ php/migrations.php
✅ php/profile_api.php
✅ php/check_profile_completion.php
✅ php/post_login_redirect.php

Frontend:
✅ student-profile-setup-new.php
✅ profile-check.html
✅ js/profile-setup.js

Docs:
✅ PROFILE_INTEGRATION_GUIDE.md
✅ DEPLOYMENT_CHECKLIST.md
✅ DELIVERY_SUMMARY.md
✅ QUICK_REFERENCE.md (this file)
```

---

## 🔄 How It Works

```
User Logs In
    ↓
profile-check.html
    ↓ Checks DB
Is profile complete?
    ├→ YES → Dashboard ✅
    └→ NO → Profile Form ✅
```

---

## 🗄️ Database Table

Table: `student_profiles`

Auto-created with these fields:
- Personal: full_name, phone, dob, gender, city, state, pincode, profile_photo
- Academic: college_name, branch, roll_number, cgpa, current_year, current_semester, tenth_percent, twelfth_percent, backlogs
- Professional: skills, summary, linkedin_url, github_url, portfolio_url, availability, achievements, certifications, extra_curricular, projects
- Status: profile_completed (TRUE/FALSE), completion_percentage (0-100)

---

## 🔌 API Endpoints

| Endpoint | Method | Purpose |
|----------|--------|---------|
| `/php/profile_api.php` | GET | Fetch user profile |
| `/php/profile_api.php` | POST | Save profile/draft |
| `/php/check_profile_completion.php` | GET | Check if complete |

---

## 📋 Form Steps

| Step | Title | Key Fields | Required? |
|------|-------|-----------|-----------|
| 1 | Personal Info | name, phone, address, photo | ✅ All |
| 2 | Academic Info | college, CGPA, marks, year | ✅ All |
| 3 | Skills & Projects | skills, URLs, projects | ✅ All |
| 4 | Review | Read-only summary | ✅ Submit |

---

## ⚙️ Key Features

✅ **Save as Draft** - Works in steps 1-3
✅ **Auto-Fill** - Returns with pre-filled data
✅ **Validation** - Real-time error checking
✅ **Completion %** - Dynamic progress tracking
✅ **Mobile Ready** - Works on all devices
✅ **Responsive** - Auto-formatted for screen size

---

## 🚦 Deployment Quick Steps

1. **Update login** (2 min)
   - Edit `php/login_process.php`
   - Set email to session
   - Redirect to `profile-check.html`

2. **Test profile form** (5 min)
   - New login → see form
   - Submit → auto saves
   - Check DB for data

3. **Test redirect** (2 min)
   - Login again → should see dashboard
   - NOT the form (because already complete)

---

## 🐛 Common Issues & Quick Fixes

| Problem | Solution |
|---------|----------|
| "Profile form not showing" | Check: Did you update login.php redirect? |
| "Data not saving" | Check: Is MySQL running? Check error log |
| "Still showing form after submit" | Check: Did profile_completed flag save? |
| "Photo not uploading" | Check: Browser console for errors |
| "Can't access profile form" | Check: Is user authenticated? Check auth_check.php |

---

## 📊 Testing Checklist

- [ ] New student login → sees profile form
- [ ] Fill form, click next → validates & moves to next step
- [ ] Save as draft → notification shows, data saved
- [ ] Submit profile → success message, redirects to dashboard
- [ ] Login again same account → goes to dashboard (NOT profile form)
- [ ] Edit from dashboard → pre-filled with saved data
- [ ] Check DB → `student_profiles` table has data
- [ ] Mobile test → form responsive & clickable

---

## 🎯 Success Criteria

✅ You'll know it works when:
- New student fills profile → one time only
- Returning student → goes straight to dashboard  
- All data saves to DB
- No lost data on page refresh
- Mobile works perfectly
- Redirects automatic & seamless

---

## 📞 Quick Help

**Database won't connect?**
```php
// Check php/config.php
DB_HOST, DB_USER, DB_PASS, DB_NAME
```

**Getting API errors?**
```javascript
// Open browser console (F12)
// Check Network tab → profile_api.php responses
```

**Form validation failing?**
```javascript
// Check js/profile-setup.js line 300+
// Look for validateCurrentStep() function
```

**Session expires?**
```php
// Check php/auth_check.php
// Ensure checkStudentAuth() called first
```

---

## 🔗 Important Links

| Link | Purpose |
|------|---------|
| `/UVPCE/profile-check.html` | Auto-redirect page |
| `/UVPCE/student-profile-setup-new.php` | 4-step form |
| `/UVPCE/php/profile_api.php` | Data API |
| `/UVPCE/PROFILE_INTEGRATION_GUIDE.md` | Full docs |
| `/UVPCE/DEPLOYMENT_CHECKLIST.md` | Setup guide |

---

## 📱 Responsive Breakpoints

```
Desktop:  1024px+ (full grid layout)
Tablet:   768px-1023px (2-column grid)
Mobile:   <768px (1-column stack)
```

---

## 🎨 Color Scheme

```
Primary: #667eea (purple)
Success: #22c55e (green)
Error:   #ef4444 (red)
Warning: #f97316 (orange)
Light:   #f9f9f9 (off-white)
```

---

## ⏱️ Timeline

| Task | Duration |
|------|----------|
| Update login.php | 2 min |
| Test profile form | 5 min |
| Verify DB saves | 2 min |
| Test redirect | 2 min |
| **Total** | **11 min** |

---

## 📋 Files to NOT Edit

❌ Don't modify:
- `php/migrations.php` (auto-creates table)
- `js/profile-setup.js` (complex logic)
- `student-profile-setup-new.php` (form layout)

✅ Only modify:
- `php/login_process.php` (redirect)
- Dashboard links (optional)

---

## 🆘 Emergency Rollback

If something breaks:

1. **Revert login process**
   ```php
   // Change back to: header('Location: student-dashboard.php');
   ```

2. **Keep old student-profile-setup.php**
   ```
   # It's still there for reference
   ```

3. **Restore from backup**
   ```bash
   # If you backed up earlier
   ```

---

## 📊 Key Database Query

```sql
-- Check newly saved profile
SELECT * FROM student_profiles 
WHERE user_id = 1 
AND profile_completed = TRUE;

-- See completion percentage
SELECT user_id, completion_percentage, profile_completed 
FROM student_profiles 
ORDER BY completion_percentage DESC;
```

---

## 🎓 Final Checklist

- [ ] Read PROFILE_INTEGRATION_GUIDE.md
- [ ] Update php/login_process.php
- [ ] Test new student → profile form
- [ ] Test complete student → dashboard
- [ ] Verify data in DB
- [ ] Test on mobile
- [ ] Mark old system as deprecated
- [ ] Train support team

---

**Status:** Ready to Deploy ✅  
**Risk Level:** Low  
**Estimated Complete:** 15 minutes  
**Difficulty:** Easy

---

*Keep this card handy during deployment!*
