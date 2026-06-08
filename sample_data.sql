-- Use this script to insert sample data into the CPMS Database
USE cpms_db;

-- Insert sample recruiter
INSERT INTO recruiters (company_name, email, phone, status) VALUES 
('TechCorp', 'hr@techcorp.com', '1234567890', 'approved'),
('GlobalNet', 'careers@globalnet.com', '0987654321', 'pending');

-- Insert sample drive
INSERT INTO drives (company_id, role, ctc, min_cgpa, max_backlog, branches, skills, last_date, description, status) VALUES
(1, 'Software Engineer', '8 LPA', 7.0, 1, 'Computer Science, Information Technology', 'PHP, SQL, JS', '2026-05-01', 'Looking for a full stack engineer.', 'open');

-- Insert sample student
INSERT INTO students (name, email, phone, branch, cgpa, backlog, resume, status) VALUES 
('Alice Smith', 'alice@student.com', '5551112222', 'Computer Science', 8.5, 0, 'alice_resume.pdf', 'unplaced'),
('Bob Johnson', 'bob@student.com', '5553334444', 'Information Technology', 6.8, 2, 'bob_resume.pdf', 'unplaced');

-- Insert sample ATS score
INSERT INTO ats_scores (student_id, drive_id, score, breakdown, status) VALUES
(1, 1, 85, '{"cgpa":20, "skills":30, "backlogs":15, "branch":10, "profile":10}', 'Applied'),
(2, 1, 40, '{"cgpa":10, "skills":10, "backlogs":0, "branch":10, "profile":10}', 'Rejected');

-- Basic rules
INSERT INTO admin_rules (rule_key, rule_value) VALUES 
('min_cgpa', '6.0'),
('max_backlogs', '2'),
('eligible_branches', 'Computer Science, Information Technology'),
('active_backlog_allowed', '1')
ON DUPLICATE KEY UPDATE rule_value=VALUES(rule_value);
