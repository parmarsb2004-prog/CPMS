-- CPMS Sample Data - Matches exact schema for admin_api.php testing
-- Run: mysql -u root -p cpms_db < sample_data_correct.sql

USE cpms_db;

-- Clear existing demo data for clean slate (optional)
-- DELETE FROM applications;
-- DELETE FROM job_drives;
-- DELETE FROM recruiters;
-- DELETE FROM students;
-- DELETE FROM users WHERE role != 'admin';

-- SAMPLE RECRUITERS (5)
INSERT INTO users (email, password_hash, role, is_approved, phone) VALUES 
('hr@tcs.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'recruiter', 1, '9876543210'),
('hr@infosys.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'recruiter', 1, '9876543211'),
('hr@wipro.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'recruiter', 0, '9876543212'),
('hr@accenture.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'recruiter', 1, '9876543213'),
('hr@capgemini.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'recruiter', 1, '9876543214')
ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash), is_approved=1;

INSERT INTO recruiters (user_id, company_name, hr_name, hr_designation, industry_type, status) VALUES
((SELECT id FROM users WHERE email='hr@tcs.com'), 'TCS', 'Anita Sharma', 'Senior HR Manager', 'IT Services', 'Approved'),
((SELECT id FROM users WHERE email='hr@infosys.com'), 'Infosys', 'Rajesh Kumar', 'Talent Acquisition Lead', 'IT Services', 'Approved'),
((SELECT id FROM users WHERE email='hr@wipro.com'), 'Wipro', 'Priya Patel', 'HR Executive', 'IT Services', 'Pending'),
((SELECT id FROM users WHERE email='hr@accenture.com'), 'Accenture', 'David Wilson', 'Recruitment Manager', 'Consulting', 'Approved'),
((SELECT id FROM users WHERE email='hr@capgemini.com'), 'Capgemini', 'Meera Singh', 'Campus Hiring Lead', 'IT Services', 'Approved')
ON DUPLICATE KEY UPDATE company_name=VALUES(company_name);

-- SAMPLE STUDENTS (10 - varied CGPA/backlogs/branches)
INSERT INTO users (email, roll_number, password_hash, role, is_approved, phone) VALUES
('alice.cs@uvpce.edu', 'CS2021001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 1, '9123456780'),
('bob.it@uvpce.edu', 'IT2021002', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 1, '9123456781'),
('charlie.ec@uvpce.edu', 'EC2021003', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 1, '9123456782'),
('diana.me@uvpce.edu', 'ME2021004', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 1, '9123456783'),
('eve.cs@uvpce.edu', 'CS2021005', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 1, '9123456784'),
('frank.it@uvpce.edu', 'IT2021006', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 1, '9123456785'),
('grace.ec@uvpce.edu', 'EC2021007', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 1, '9123456786'),
('henry.me@uvpce.edu', 'ME2021008', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 1, '9123456787'),
('ira.cs@uvpce.edu', 'CS2021009', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 1, '9123456788'),
('jack.it@uvpce.edu', 'IT2021010', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 1, '9123456789')
ON DUPLICATE KEY UPDATE roll_number=VALUES(roll_number);

INSERT INTO students (user_id, full_name, branch, cgpa, backlogs, placement_status, profile_completion_score) VALUES
((SELECT id FROM users WHERE roll_number='CS2021001'), 'Alice Smith', 'Computer Science', 8.75, 0, 'Available', 92),
((SELECT id FROM users WHERE roll_number='IT2021002'), 'Bob Johnson', 'Information Technology', 7.25, 1, 'Available', 78),
((SELECT id FROM users WHERE roll_number='EC2021003'), 'Charlie Brown', 'Electronics', 6.85, 2, 'Available', 65),
((SELECT id FROM users WHERE roll_number='ME2021004'), 'Diana Prince', 'Mechanical', 9.12, 0, 'Placed', 88),
((SELECT id FROM users WHERE roll_number='CS2021005'), 'Eve Davis', 'Computer Science', 8.45, 0, 'Available', 95),
((SELECT id FROM users WHERE roll_number='IT2021006'), 'Frank Miller', 'Information Technology', 6.92, 3, 'Available', 72),
((SELECT id FROM users WHERE roll_number='EC2021007'), 'Grace Lee', 'Electronics', 7.88, 1, 'Available', 82),
((SELECT id FROM users WHERE roll_number='ME2021008'), 'Henry Ford', 'Mechanical', 8.02, 0, 'Available', 76),
((SELECT id FROM users WHERE roll_number='CS2021009'), 'Ira Khan', 'Computer Science', 9.35, 0, 'Available', 98),
((SELECT id FROM users WHERE roll_number='IT2021010'), 'Jack Wilson', 'Information Technology', 7.65, 1, 'Placed', 85)
ON DUPLICATE KEY UPDATE cgpa=VALUES(cgpa), backlogs=VALUES(backlogs);

-- SAMPLE JOB DRIVES (5)
INSERT INTO job_drives (recruiter_id, company_name, role_name, job_type, ctc_stipend, eligibility_cgpa, eligibility_branches, required_skills, backlog_policy, last_date, status) VALUES
(1, 'TCS', 'Software Engineer', 'Job', '6.5 LPA', 7.0, JSON_ARRAY('Computer Science','Information Technology'), JSON_ARRAY('Java','SQL','DSA'), 'No Backlogs', '2025-03-15', 'Open'),
(2, 'Infosys', 'Full Stack Developer', 'Job', '7.2 LPA', 6.5, JSON_ARRAY('Computer Science'), JSON_ARRAY('React','Node.js','MongoDB'), 'Max 1', '2025-03-20', 'Open'),
(3, 'Wipro', 'Systems Engineer', 'Job', '5.8 LPA', 6.0, JSON_ARRAY('Electronics','Mechanical'), JSON_ARRAY('C++','Networking'), 'Any', '2025-03-25', 'Open'),
(1, 'TCS', 'Internship - Frontend', 'Internship', '25k/month', 6.5, JSON_ARRAY('Information Technology'), JSON_ARRAY('JavaScript','HTML','CSS'), 'Max 1', '2025-04-01', 'Open'),
(4, 'Accenture', 'Data Analyst Intern', 'Internship', '20k/month', 7.5, JSON_ARRAY('Computer Science'), JSON_ARRAY('Python','Excel','SQL'), 'No Backlogs', '2025-03-30', 'Open')
ON DUPLICATE KEY UPDATE role_name=VALUES(role_name);

-- SAMPLE APPLICATIONS (20 - varied ATS scores/breakdowns)
INSERT INTO applications (student_id, drive_id, status, ats_score, ats_breakdown, current_round) VALUES
-- High ATS
((SELECT id FROM students WHERE user_id=(SELECT id FROM users WHERE roll_number='CS2021001')), 1, 'Shortlisted', 92, JSON_OBJECT('cgpa',25,'skills',25,'backlogs',15,'branch',15,'profile',12), 'Shortlisted'),
((SELECT id FROM students WHERE user_id=(SELECT id FROM users WHERE roll_number='CS2021005')), 1, 'Selected', 88, JSON_OBJECT('cgpa',24,'skills',24,'backlogs',15,'branch',15,'profile',10), 'Offer'),
((SELECT id FROM students WHERE user_id=(SELECT id FROM students s JOIN users u ON s.user_id=u.id WHERE u.roll_number='CS2021009')), 2, 'Shortlisted', 95, JSON_OBJECT('cgpa',25,'skills',25,'backlogs',15,'branch',15,'profile',15), 'Shortlisted'),
-- Medium ATS
((SELECT id FROM students WHERE user_id=(SELECT id FROM users WHERE roll_number='IT2021002')), 1, 'Applied', 72, JSON_OBJECT('cgpa',18,'skills',20,'backlogs',10,'branch',12,'profile',12), 'Applied'),
((SELECT id FROM students WHERE user_id=(SELECT id FROM users WHERE roll_number='EC2021007')), 3, 'Shortlisted', 78, JSON_OBJECT('cgpa',20,'skills',18,'backlogs',12,'branch',15,'profile',13), 'Shortlisted'),
-- Low ATS / Rejected
((SELECT id FROM students WHERE user_id=(SELECT id FROM users WHERE roll_number='IT2021006')), 1, 'Rejected', 45, JSON_OBJECT('cgpa',12,'skills',10,'backlogs',0,'branch',12,'profile',11), 'Applied'),
((SELECT id FROM students WHERE user_id=(SELECT id FROM users WHERE roll_number='ME2021004')), 3, 'Applied', 55, JSON_OBJECT('cgpa',15,'skills',12,'backlogs',8,'branch',10,'profile',10), 'Applied')
ON DUPLICATE KEY UPDATE ats_score=VALUES(ats_score), status=VALUES(status);

-- SAMPLE ELIGIBILITY_RULES
INSERT INTO eligibility_rules (drive_type, min_cgpa, max_backlogs, eligible_branches, active_backlog_allowed) VALUES
('On-campus', 6.5, 2, JSON_ARRAY('Computer Science','Information Technology'), 0),
('Off-campus', 7.0, 1, JSON_ARRAY('Computer Science'), 0)
ON DUPLICATE KEY UPDATE min_cgpa=VALUES(min_cgpa);

-- Verify counts
SELECT 'Students' as Table, COUNT(*) as Count FROM students
UNION ALL SELECT 'Recruiters', COUNT(*) FROM recruiters  
UNION ALL SELECT 'Drives', COUNT(*) FROM job_drives
UNION ALL SELECT 'Applications', COUNT(*) FROM applications
UNION ALL SELECT 'Placed (Selected)', COUNT(DISTINCT student_id) FROM applications WHERE status='Selected';

