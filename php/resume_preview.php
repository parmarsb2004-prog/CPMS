<?php
/**
 * RESUME PREVIEW
 * Outputs PURE HTML for the resume builder iframe.
 * FIXED: Removed JSON wrapping to allow direct iframe rendering.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db_migration.php'; // Ensure schema is up to date

// Header for Pure HTML
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

try {
    bootstrap_session();
    if (empty($_SESSION['user_id'])) {
        throw new Exception("Unauthorized access. Please log in.");
    }

    $conn = get_db_connection();
    $currentUserId = (int) $_SESSION['user_id'];
    $role = (string) $_SESSION['role'];

    // Get requested student_id and template
    $studentId = (int) ($_GET['student_id'] ?? 0);
    $template = sanitize_input($_GET['template'] ?? 'classic');

    // Whitelist allowed templates
    $allowedTemplates = ['classic', 'modern', 'minimal', 'executive'];
    if (!in_array($template, $allowedTemplates)) {
        $template = 'classic';
    }

    // Security: Student can only view their own resume
    if ($role === 'student') {
        $stmt = $conn->prepare("SELECT id FROM students WHERE user_id = ? LIMIT 1");
        $stmt->bind_param('i', $currentUserId);
        $stmt->execute();
        $self = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$self) {
            throw new Exception("Student profile not found.");
        }
        
        // If student_id was passed but doesn't match their own, override to their own ID
        if ($studentId > 0 && (int)$self['id'] !== $studentId) {
            throw new Exception("Access denied to this resume.");
        }
        $studentId = (int)$self['id'];
    }

    if ($studentId <= 0) {
        throw new Exception("Invalid student ID.");
    }

    // Fetch complete student data
    $stmt = $conn->prepare(
        "SELECT s.*, u.email, u.phone 
         FROM students s 
         JOIN users u ON u.id = s.user_id 
         WHERE s.id = ? 
         LIMIT 1"
    );
    if (!$stmt) throw new Exception($conn->error);
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$student) {
        throw new Exception("Student record not found in database.");
    }

    // Convert photo to base64 for reliable rendering in iframe/PDF
    $student['photo_base64'] = '';
    if (!empty($student['profile_photo'])) {
        $photoPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . ltrim($student['profile_photo'], '/\\');
        if (file_exists($photoPath)) {
            $type = pathinfo($photoPath, PATHINFO_EXTENSION);
            $data = file_get_contents($photoPath);
            $student['photo_base64'] = 'data:image/' . ($type === 'jpg' ? 'jpeg' : $type) . ';base64,' . base64_encode($data);
        }
    }

    // Decode JSON fields safely
    $student['skills'] = decode_json_field($student['skills'] ?? []);
    $student['projects'] = decode_json_field($student['projects'] ?? []);
    $student['education'] = decode_json_field($student['education'] ?? []);
    $student['experience'] = decode_json_field($student['experience'] ?? []);
    $student['achievements'] = decode_json_field($student['achievements'] ?? []);
    $student['certifications'] = decode_json_field($student['certifications'] ?? []);

    // Load template into buffer
    $templatePath = dirname(__DIR__) . "/templates/resume_{$template}.php";
    if (!file_exists($templatePath)) {
        $templatePath = dirname(__DIR__) . "/templates/resume_classic.php";
    }

    $conn->close();

    ob_start();
    include $templatePath;
    $html = ob_get_clean();

    // Output pure HTML
    echo $html;
    exit;

} catch (Throwable $e) {
    http_response_code(403);
    echo "<div style='padding:20px; color:#c53030; background:#fff5f5; border:1px solid #feb2b2; border-radius:8px; font-family:sans-serif;'>";
    echo "<h3>Preview Error</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
    exit;
}
