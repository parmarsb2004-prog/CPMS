<?php
/**
 * DB MIGRATION HELPER
 * Ensures critical columns exist before any logic runs.
 */

declare(strict_types=1);

if (!function_exists('addColumnIfMissing')) {
    /**
     * Safely adds a column to a table if it doesn't already exist.
     * MySQL 5.7 compatible.
     */
    function addColumnIfMissing(mysqli $conn, string $table, string $column, string $definition): void {
        try {
            $check = $conn->query("SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
            if ($check && $check->num_rows === 0) {
                $conn->query("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
            }
        } catch (Exception $e) {
            // Log error or ignore if column exists (parallel race condition)
        }
    }
}

// Ensure database connection is available
if (isset($conn) && $conn instanceof mysqli) {
    // Migration Queue
    // Table: students
    addColumnIfMissing($conn, 'students', 'selected_template', "VARCHAR(20) NOT NULL DEFAULT 'classic'");
    addColumnIfMissing($conn, 'students', 'profile_photo', "VARCHAR(255) DEFAULT NULL");
    addColumnIfMissing($conn, 'students', 'profile_completion_score', "INT NOT NULL DEFAULT 0");
    addColumnIfMissing($conn, 'students', 'education', "JSON DEFAULT NULL");
    addColumnIfMissing($conn, 'students', 'experience', "JSON DEFAULT NULL");

    // Table: applications
    addColumnIfMissing($conn, 'applications', 'ats_score', "INT NOT NULL DEFAULT 0");
    addColumnIfMissing($conn, 'applications', 'ats_breakdown', "JSON DEFAULT NULL");
}
