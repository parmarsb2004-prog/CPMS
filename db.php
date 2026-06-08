<?php
/**
 * Simple DB connection wrapper for root-level PHP files
 * Mirrors php/config.php#get_db_connection()
 */

declare(strict_types=1);

if (!defined('DB_HOST')) {
    // Include config constants if not loaded
    require_once __DIR__ . '/php/config.php';
}

function db(): mysqli {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, (int)(DB_PORT ?? 3306));
        $conn->set_charset('utf8mb4');
        return $conn;
    } catch (mysqli_sql_exception $e) {
        die('Database connection failed: ' . $e->getMessage() . '. Run `php setup_db.php` and ensure XAMPP MySQL running.');
    }
}

