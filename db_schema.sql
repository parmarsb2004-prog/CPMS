CREATE DATABASE IF NOT EXISTS cpms_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cpms_db;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(15),
    roll_number VARCHAR(20),
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('student', 'recruiter', 'admin') NOT NULL,
    is_approved TINYINT(1) NOT NULL DEFAULT 0,
    last_login TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_users_email_role (email, role),
    UNIQUE KEY uniq_users_phone_role (phone, role),
    UNIQUE KEY uniq_users_roll_role (roll_number, role)
);

CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    college VARCHAR(100) DEFAULT 'UVPCE',
    branch VARCHAR(50),
    year INT DEFAULT NULL,
    semester INT DEFAULT NULL,
    date_of_birth DATE DEFAULT NULL,
    gender VARCHAR(20) DEFAULT NULL,
    city VARCHAR(100) DEFAULT NULL,
    state VARCHAR(100) DEFAULT NULL,
    pincode VARCHAR(10) DEFAULT NULL,
    cgpa DECIMAL(4,2) DEFAULT NULL,
    backlogs INT NOT NULL DEFAULT 0,
    tenth_percent DECIMAL(5,2) DEFAULT NULL,
    twelfth_percent DECIMAL(5,2) DEFAULT NULL,
    linkedin_url VARCHAR(255) DEFAULT NULL,
    github_url VARCHAR(255) DEFAULT NULL,
    portfolio_url VARCHAR(255) DEFAULT NULL,
    skills JSON DEFAULT NULL,
    projects JSON DEFAULT NULL,
    achievements JSON DEFAULT NULL,
    certifications JSON DEFAULT NULL,
    extra_curricular JSON DEFAULT NULL,
    profile_summary TEXT DEFAULT NULL,
    profile_completion_score INT NOT NULL DEFAULT 0,
    profile_complete TINYINT(1) NOT NULL DEFAULT 0,
    placement_status ENUM('Available', 'Not Available', 'Placed') NOT NULL DEFAULT 'Available',
    profile_photo VARCHAR(255) DEFAULT NULL,
    resume_path VARCHAR(255) DEFAULT NULL,
    resume_uploaded_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_students_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS recruiters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    company_name VARCHAR(100) NOT NULL,
    company_logo VARCHAR(255) DEFAULT NULL,
    hr_name VARCHAR(100) DEFAULT NULL,
    hr_designation VARCHAR(100) DEFAULT NULL,
    website VARCHAR(255) DEFAULT NULL,
    about_company TEXT DEFAULT NULL,
    industry_type VARCHAR(50) DEFAULT NULL,
    status ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
    profile_complete TINYINT(1) NOT NULL DEFAULT 0,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_recruiters_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS job_drives (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recruiter_id INT NOT NULL,
    company_name VARCHAR(100) NOT NULL,
    role_name VARCHAR(100) NOT NULL,
    job_type ENUM('Job', 'Internship') NOT NULL DEFAULT 'Job',
    ctc_stipend VARCHAR(50) DEFAULT NULL,
    job_description TEXT DEFAULT NULL,
    eligibility_cgpa DECIMAL(4,2) NOT NULL DEFAULT 0.00,
    eligibility_branches JSON DEFAULT NULL,
    required_skills JSON DEFAULT NULL,
    backlog_policy ENUM('No Backlogs', 'Max 1', 'Any') NOT NULL DEFAULT 'Any',
    last_date DATE DEFAULT NULL,
    status ENUM('Open', 'Closed', 'Upcoming', 'Paused') NOT NULL DEFAULT 'Open',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_job_drives_recruiter FOREIGN KEY (recruiter_id) REFERENCES recruiters(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    drive_id INT NOT NULL,
    status ENUM('Applied', 'Shortlisted', 'Interview Scheduled', 'Selected', 'Rejected') NOT NULL DEFAULT 'Applied',
    result ENUM('Applied', 'Shortlisted', 'Interview Scheduled', 'Selected', 'Rejected') NOT NULL DEFAULT 'Applied',
    interview_time TIME DEFAULT NULL,
    ats_score INT NOT NULL DEFAULT 0,
    ats_breakdown JSON DEFAULT NULL,
    calculated_at TIMESTAMP NULL DEFAULT NULL,
    current_round VARCHAR(100) DEFAULT 'Applied',
    applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    offer_letter VARCHAR(255) DEFAULT NULL,
    UNIQUE KEY uniq_student_drive (student_id, drive_id),
    CONSTRAINT fk_applications_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_applications_drive FOREIGN KEY (drive_id) REFERENCES job_drives(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS rounds (
    id INT AUTO_INCREMENT PRIMARY KEY,
    drive_id INT NOT NULL,
    application_id INT DEFAULT NULL,
    round_name VARCHAR(100) NOT NULL,
    round_type VARCHAR(50) DEFAULT NULL,
    scheduled_at DATETIME DEFAULT NULL,
    result ENUM('Pending', 'Passed', 'Failed') NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_rounds_drive FOREIGN KEY (drive_id) REFERENCES job_drives(id) ON DELETE CASCADE,
    CONSTRAINT fk_rounds_application FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS interviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    round_id INT DEFAULT NULL,
    interview_date DATETIME DEFAULT NULL,
    mode ENUM('Online', 'Offline') NOT NULL DEFAULT 'Online',
    location_link VARCHAR(255) DEFAULT NULL,
    instructions TEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_interviews_application FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
    CONSTRAINT fk_interviews_round FOREIGN KEY (round_id) REFERENCES rounds(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS interview_schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    student_id INT NOT NULL,
    drive_id INT NOT NULL,
    company_id INT NOT NULL,
    interview_date DATE NOT NULL,
    interview_time TIME NOT NULL,
    interview_mode ENUM('Online','Offline','Telephonic') DEFAULT 'Offline',
    venue_or_link VARCHAR(500) NULL,
    round_name VARCHAR(100) DEFAULT 'Round 1',
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (drive_id) REFERENCES job_drives(id) ON DELETE CASCADE,
    FOREIGN KEY (company_id) REFERENCES recruiters(id) ON DELETE CASCADE,
    INDEX idx_student_id (student_id),
    INDEX idx_drive_id (drive_id),
    INDEX idx_interview_date (interview_date)
);

CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) DEFAULT NULL,
    message TEXT NOT NULL,
    notif_type ENUM('Job', 'Application', 'Interview', 'Offer', 'Admin') NOT NULL DEFAULT 'Job',
    link VARCHAR(255) DEFAULT '#',
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    target VARCHAR(50) NOT NULL DEFAULT 'All Users',
    priority ENUM('Normal', 'Urgent') NOT NULL DEFAULT 'Normal',
    created_by INT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_announcements_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS notices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    target_role ENUM('all','student','recruiter') DEFAULT 'all',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at DATE NULL,
    is_active TINYINT(1) DEFAULT 1,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_target_role (target_role),
    INDEX idx_is_active_expires (is_active, expires_at),
    INDEX idx_created_at (created_at)
);

CREATE TABLE IF NOT EXISTS quiz_questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category VARCHAR(50) NOT NULL,
    question TEXT NOT NULL,
    option_a VARCHAR(255) NOT NULL,
    option_b VARCHAR(255) NOT NULL,
    option_c VARCHAR(255) NOT NULL,
    option_d VARCHAR(255) NOT NULL,
    correct_option CHAR(1) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS quiz_scores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    category VARCHAR(50) NOT NULL,
    score INT NOT NULL DEFAULT 0,
    total INT NOT NULL DEFAULT 0,
    date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_quiz_scores_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS offer_letters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    joining_date DATE DEFAULT NULL,
    pdf_path VARCHAR(255) DEFAULT NULL,
    generated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_offer_letters_application FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    otp VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    attempts INT NOT NULL DEFAULT 0,
    used_at DATETIME NULL,
    CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS student_feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    recruiter_id INT NOT NULL,
    drive_id INT NOT NULL,
    application_id INT NOT NULL,
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    feedback_text TEXT NULL,
    feedback_type ENUM('Interview','Technical','Communication','Overall') DEFAULT 'Overall',
    is_visible_to_student TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_feedback (application_id, recruiter_id),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (recruiter_id) REFERENCES recruiters(id) ON DELETE CASCADE,
    FOREIGN KEY (drive_id) REFERENCES job_drives(id) ON DELETE CASCADE,
    FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS resumes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL UNIQUE,
    html_content LONGTEXT NOT NULL,
    pdf_path VARCHAR(255) DEFAULT NULL,
    source_hash VARCHAR(64) DEFAULT NULL,
    generated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_resumes_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS resume_uploads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) DEFAULT NULL,
    mime_type VARCHAR(100) DEFAULT NULL,
    file_size INT DEFAULT NULL,
    ats_score INT NOT NULL DEFAULT 0,
    scanned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    content_hash VARCHAR(64) DEFAULT NULL,
    note VARCHAR(255) DEFAULT NULL,
    skills_match INT NOT NULL DEFAULT 0,
    formatting_score INT NOT NULL DEFAULT 0,
    section_score INT NOT NULL DEFAULT 0,
    education_score INT NOT NULL DEFAULT 0,
    skills_score INT NOT NULL DEFAULT 0,
    projects_score INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_resume_uploads_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

CREATE INDEX idx_resume_uploads_student_time ON resume_uploads(student_id, scanned_at);

CREATE TABLE IF NOT EXISTS eligibility_rules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    drive_type VARCHAR(50) NOT NULL DEFAULT 'On-campus',
    min_cgpa DECIMAL(4,2) NOT NULL DEFAULT 6.00,
    max_backlogs INT NOT NULL DEFAULT 0,
    eligible_branches JSON DEFAULT NULL,
    active_backlog_allowed TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    changed_by INT NOT NULL,
    target_user_id INT NOT NULL,
    target_role VARCHAR(20) DEFAULT NULL,
    field_changed VARCHAR(100) DEFAULT NULL,
    old_value TEXT DEFAULT NULL,
    new_value TEXT DEFAULT NULL,
    changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_logs_actor FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    identifier VARCHAR(100) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempt_time TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO users (email, password_hash, role, is_approved)
VALUES (
    'admin@cpms.edu',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'admin',
    1
)
ON DUPLICATE KEY UPDATE
    password_hash = VALUES(password_hash),
    role = VALUES(role),
    is_approved = 1;

INSERT INTO eligibility_rules (drive_type, min_cgpa, max_backlogs, eligible_branches, active_backlog_allowed)
SELECT 'On-campus', 6.00, 0, JSON_ARRAY(), 0
WHERE NOT EXISTS (SELECT 1 FROM eligibility_rules);
