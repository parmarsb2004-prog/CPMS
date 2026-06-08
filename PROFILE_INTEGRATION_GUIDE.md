# CPMS Student Profile System - Complete Integration Guide

## 📋 Overview

This is a **complete redesign** of the student profile setup system with:
- ✅ 4-step form workflow  
- ✅ Database persistence (MySQL)
- ✅ Auto-redirect based on profile completion  
- ✅ Save as draft feature
- ✅ Auto-fill existing profile data
- ✅ Clean, modular code
- ✅ Responsive design

---

## 🗂️ New Files Created

1. **Database & API**
   - `php/migrations.php` - Creates `student_profiles` table automatically
   - `php/profile_api.php` - Main API for GET/POST profile data
   - `php/check_profile_completion.php` - Check if profile is complete
   - `php/post_login_redirect.php` - Role-based redirect handler

2. **Frontend**
   - `student-profile-setup-new.php` - Main 4-step form (PHP wrapper)
   - `cpms_profile_setup_new_design.html` - Standalone HTML version
   - `profile-check.html` - Auto-redirect landing page
   - `js/profile-setup.js` - Form logic & validation

---

## 🚀 QUICK START - 3 STEPS

### Step 1: Run Database Migration
```bash
# This runs automatically when first API call is made
# OR manually run: http://yoursite.com/UVPCE/php/migrations.php
```

### Step 2: Update Login Process
In your `php/login_process.php` or wherever you set session after login, change the redirect:

**OLD:**
```php
// $_SESSION['user_id'] = $userId;
// header('Location: student-dashboard.php');
```

**NEW:**
```php
$_SESSION['user_id'] = $userId;
$_SESSION['email'] = $email;  // Store email
header('Location: profile-check.html');  // New redirect
```

### Step 3: Test It!
1. Login as a student
2. Should auto-redirect to profile setup form
3. Fill and submit
4. Should redirect to dashboard
5. Login again - should go directly to dashboard (not profile setup)

---

## 🔄 How It Works - Flow Diagram

```
LOGIN
  ↓
profile-check.html (auto-redirect page)
  ↓
Check: Is profile_completed = TRUE?
  ├─→ YES → student-dashboard.php ✅
  └─→ NO → student-profile-setup-new.php (4-step form)
             ↓
             SELECT FIELDS (Step 1)
             ↓
             ACADEMIC INFO (Step 2)
             ↓
             SKILLS & PROJECTS (Step 3)
             ↓
             REVIEW (Step 4)
             ↓
             SUBMIT
             ↓
             Set profile_completed = TRUE
             ↓
             student-dashboard.php ✅
```

---

## 📊 Database Schema

Table: `student_profiles`

```sql
CREATE TABLE student_profiles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL UNIQUE,
    
    -- Personal Info (Step 1)
    full_name VARCHAR(255),
    email VARCHAR(255),
    phone VARCHAR(20),
    dob DATE,
    gender VARCHAR(50),
    city VARCHAR(100),
    state VARCHAR(100),
    pincode VARCHAR(10),
    profile_photo LONGBLOB,
    
    -- Academic Info (Step 2)
    college_name VARCHAR(255),
    branch VARCHAR(255),
    roll_number VARCHAR(50),
    cgpa DECIMAL(5,2),
    current_year INT,
    current_semester INT,
    tenth_percent DECIMAL(5,2),
    twelfth_percent DECIMAL(5,2),
    backlogs INT DEFAULT 0,
    year_of_passing YEAR,
    
    -- Skills & Links (Step 3)
    skills JSON,
    summary LONGTEXT,
    linkedin_url VARCHAR(500),
    github_url VARCHAR(500),
    portfolio_url VARCHAR(500),
    availability VARCHAR(50) DEFAULT 'Available',
    achievements JSON,
    certifications JSON,
    extra_curricular JSON,
    projects JSON,
    
    -- Status
    profile_completed BOOLEAN DEFAULT FALSE,
    completion_percentage INT DEFAULT 0,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

---

## 🔌 API Endpoints

### GET /php/profile_api.php
Fetch user's profile

**Response:**
```json
{
    "success": true,
    "data": {
        "id": 1,
        "user_id": 123,
        "full_name": "John Doe",
        "skills": ["Python", "React"],
        ...
    },
    "profile_completed": false,
    "completion_percentage": 45
}
```

### POST /php/profile_api.php
Save profile (draft or submit)

**Request Body:**
```json
{
    "full_name": "John Doe",
    "phone": "9876543210",
    "dob": "2003-05-15",
    "gender": "Male",
    ... all fields ...
    "is_draft": false
}
```

**Response:**
```json
{
    "success": true,
    "message": "Profile submitted successfully",
    "profile_completed": true,
    "completion_percentage": 95
}
```

### GET /php/check_profile_completion.php
Check if profile is complete (used for auto-redirect)

**Response:**
```json
{
    "success": true,
    "profile_completed": true,
    "completion_percentage": 100
}
```

---

## 🎯 Key Features

### 1. 4-Step Form with Validation
- **Step 1:** Personal info (name, phone, address, photo)
- **Step 2:** Academic info (college, branch, CGPA, marks)
- **Step 3:** Skills & projects (skills, URLs, projects)
- **Step 4:** Review & submit

### 2. Auto-Redirect
```
Login → Check profile status → 
  If complete: Dashboard
  If incomplete: Profile Form
```

### 3. Save as Draft
- Users can save incomplete profiles
- All data persisted to DB
- `profile_completed` stays FALSE
- Can continue anytime

### 4. Auto-Fill on Return
- Form loads existing data from DB
- Fields pre-populated
- Users can edit and re-submit

### 5. Completion Tracking
```
completion_percentage = (filled_fields / total_fields) × 100

Example:
- 12/26 fields filled = 46%
- 20/26 fields filled = 77%
- 26/26 fields filled = 100% → profile_completed = TRUE
```

---

## 🛠️ Integration Checklist

- [ ] Create `student_profiles` table (auto-creates via migrations.php)
- [ ] Update `php/login_process.php` to redirect to `profile-check.html`
- [ ] Update `php/config.php` if needed (DB details)
- [ ] Test login → profile form → submit flow
- [ ] Test draft saving
- [ ] Test profile auto-fill on return
- [ ] Test dashboard redirect when profile complete
- [ ] Add profile edit link in dashboard (optional)

---

## 🔒 Security Notes

- ✅ `checkStudentAuth()` prevents unauthorized access
- ✅ Profile photo stored as BLOB (large binary data)
- ✅ JSON fields for arrays (skills, projects, etc.)
- ✅ CSRF protection via session tokens
- ✅ Input validation on both client & server
- ✅ Foreign key constraint (user_id → users.id)

---

## 📝 Code Files Reference

### PHP Backend

`php/profile_api.php` - Main API (GET user profile, POST save profile)
```php
- getStudentProfile($user_id)
- saveStudentProfile($user_id, $is_draft)
- calculateCompletionPercentage()
```

`php/migrations.php` - Auto-create table on boot
```php
- create_student_profiles_table()
```

`php/check_profile_completion.php` - Status check for redirect
```php
Returns: { profile_completed, completion_percentage }
```

### JavaScript Frontend

`js/profile-setup.js` - Form logic (2300+ lines)
```
- init() - Initialize form on page load
- loadExistingProfile() - Fetch from API
- syncFormData() - Keep state in sync
- validateCurrentStep() - Client-side validation
- addSkill(), removeSkill() - Skill management
- addProject(), removeProject() - Project management
- saveDraft() - Save without completing
- submitProfile() - Final submit
- renderReview() - Display review page
```

### HTML/PHP Frontend

`student-profile-setup-new.php` - Main form (4 steps)
```
- Step 1: Personal info (name, phone, address, photo)
- Step 2: Academic info (college, marks, year)
- Step 3: Skills (with tag input), URLs, projects
- Step 4: Review & submit
```

---

## 🧪 Testing

### Test 1: First Sign In (No Profile)
1. Create new student account
2. Login
3. Should see profile form
4. Fill Step 1 & save as draft
5. Logout & login again
6. Should still show form with filled data

### Test 2: Complete Profile
1. Login with incomplete profile
2. Fill all 4 steps
3. Click "Submit Profile"
4. Should see success message
5. Should redirect to dashboard
6. Login again → should go straight to dashboard

### Test 3: Data Persistence
1. Submit profile
2. Go to dashboard, then edit profile
3. Change a field, save as draft
4. Reload page
5. Field should still show updated value

### Test 4: Validation
1. Try to submit without email → error
2. Try invalid CGPA (>10) → error
3. Try to skip step → error
4. All validations should work

---

## 🐛 Troubleshooting

### Issue: "Database Connection Error"
**Solution:** Ensure MySQL is running and `student_profiles` table exists
```bash
# Check table
SHOW TABLES;
DESC student_profiles;
```

### Issue: "Unauthorized" on profile API
**Solution:** Ensure `auth_check.php` is working
```php
// In profile_api.php
checkStudentAuth();  // This should validate session
```

### Issue: Data not saving
**Solution:** Check browser console for API errors
```javascript
// In profile-setup.js line ~600
await fetch('php/profile_api.php', { ... })
.then(r => r.json())
.then(console.log)  // See what API returns
```

### Issue: Photo not uploading
**Solution:** Photo is stored as Base64 in DB
```php
// In profile_api.php
$profile_photo = trim($data['profile_photo'] ?? '');
// It's a base64 string, should start with "data:image/"
```

---

## 📚 Additional Features (Optional)

### 1. Profile Edit Page
After profile is complete, let users edit:
```php
// Create button in dashboard
<a href="student-profile-edit.php">Edit Profile</a>
```

### 2. Export Profile as PDF
```php
// Add to dashboard
echo renderProfilePDF($profileData);
```

### 3. Dashboard Widget
```html
<!-- Show completion status on dashboard -->
<div class="profile-status">
    <h3>Profile Completeness: 85%</h3>
    <progress value="85" max="100"></progress>
</div>
```

### 4. Admin Dashboard
Show incomplete profile count:
```sql
SELECT COUNT(*) as incomplete_profiles 
FROM student_profiles 
WHERE profile_completed = FALSE;
```

---

## 📞 Support

For issues or questions:
1. Check PHP error logs: `php/error_log`
2. Check browser console (F12)
3. Check MySQL error log
4. Verify all files are in correct locations

---

**Last Updated:** April 2026  
**Version:** 1.0.0  
**Status:** Production Ready ✅
