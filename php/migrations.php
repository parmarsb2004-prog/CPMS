<?php
declare(strict_types=1);

require_once __DIR__ . '/../php/config.php';

/**
 * Initialize student_profiles table if it doesn't exist
 * This is a safe migration script that can be run multiple times
 */

function create_student_profiles_table(): void
{
    try {
        $conn = get_db_connection();

        $sql = "CREATE TABLE IF NOT EXISTS `student_profiles` (
            `id` INT PRIMARY KEY AUTO_INCREMENT,
            `user_id` INT NOT NULL UNIQUE,
            `full_name` VARCHAR(255) DEFAULT NULL,
            `email` VARCHAR(255) DEFAULT NULL,
            `phone` VARCHAR(20) DEFAULT NULL,
            `dob` DATE DEFAULT NULL,
            `gender` VARCHAR(50) DEFAULT NULL,
            `city` VARCHAR(100) DEFAULT NULL,
            `state` VARCHAR(100) DEFAULT NULL,
            `pincode` VARCHAR(10) DEFAULT NULL,
            `profile_photo` LONGBLOB DEFAULT NULL,
            `college_name` VARCHAR(255) DEFAULT NULL,
            `branch` VARCHAR(255) DEFAULT NULL,
            `roll_number` VARCHAR(50) DEFAULT NULL,
            `cgpa` DECIMAL(5,2) DEFAULT NULL,
            `current_year` INT DEFAULT NULL,
            `current_semester` INT DEFAULT NULL,
            `tenth_percent` DECIMAL(5,2) DEFAULT NULL,
            `twelfth_percent` DECIMAL(5,2) DEFAULT NULL,
            `backlogs` INT DEFAULT 0,
            `year_of_passing` YEAR DEFAULT NULL,
            `skills` JSON DEFAULT NULL,
            `summary` LONGTEXT DEFAULT NULL,
            `linkedin_url` VARCHAR(500) DEFAULT NULL,
            `github_url` VARCHAR(500) DEFAULT NULL,
            `portfolio_url` VARCHAR(500) DEFAULT NULL,
            `availability` VARCHAR(50) DEFAULT 'Available',
            `achievements` JSON DEFAULT NULL,
            `certifications` JSON DEFAULT NULL,
            `extra_curricular` JSON DEFAULT NULL,
            `projects` JSON DEFAULT NULL,
            `profile_completed` BOOLEAN DEFAULT FALSE,
            `completion_percentage` INT DEFAULT 0,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (\`user_id\`) REFERENCES \`users\`(\`id\`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $conn->query($sql);
        $conn->close();

        return;
    } catch (Exception $e) {
        error_log("Failed to create student_profiles table: " . $e->getMessage());
        throw $e;
    }
}

// Run migration on script load
create_student_profiles_table();
