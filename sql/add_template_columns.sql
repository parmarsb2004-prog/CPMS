-- SQL to add template and photo columns to the students table
-- Safe execution using IF NOT EXISTS where possible (MySQL 8.0.1+ supports ADD COLUMN IF NOT EXISTS)
-- For older MySQL versions, we use a slightly more manual approach if needed, but here we prioritize standard modern SQL.

USE cpms_db;

-- Adding columns for the new Resume Template Builder feature
ALTER TABLE students ADD COLUMN IF NOT EXISTS selected_template VARCHAR(20) DEFAULT 'classic' AFTER resume_uploaded_at;
ALTER TABLE students ADD COLUMN IF NOT EXISTS profile_photo VARCHAR(255) DEFAULT NULL AFTER placement_status;
ALTER TABLE students ADD COLUMN IF NOT EXISTS education JSON DEFAULT NULL AFTER roll_number; -- Missing in some schemas
ALTER TABLE students ADD COLUMN IF NOT EXISTS experience JSON DEFAULT NULL AFTER education; -- Missing in some schemas

-- Ensure indices for performance if they don't exist
-- Note: Some of these might already exist from previous migrations
CREATE INDEX IF NOT EXISTS idx_students_template ON students(selected_template);
