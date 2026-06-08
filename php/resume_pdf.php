<?php
/**
 * RESUME PDF GENERATOR
 * Outputs high-quality PDF or triggers browser print fallback.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db_migration.php';

try {
    bootstrap_session();
    if (empty($_SESSION['user_id'])) {
        throw new Exception("Please log in to download your resume.");
    }

    $conn = get_db_connection();
    $currentUserId = (int) $_SESSION['user_id'];
    $role = (string) $_SESSION['role'];

    // Params
    $studentId = (int) ($_GET['student_id'] ?? 0);
    $template = sanitize_input($_GET['template'] ?? 'classic');

    // Auth validation
    if ($role === 'student') {
        $stmt = $conn->prepare("SELECT id FROM students WHERE user_id = ? LIMIT 1");
        $stmt->bind_param('i', $currentUserId);
        $stmt->execute();
        $self = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$self || ($studentId > 0 && (int)$self['id'] !== $studentId)) {
            throw new Exception("Unauthorized access.");
        }
        $studentId = (int)$self['id'];
    }

    if ($studentId <= 0) throw new Exception("Invalid student ID.");

    // Data Fetch
    $stmt = $conn->prepare("SELECT s.*, u.email, u.phone FROM students s JOIN users u ON u.id = s.user_id WHERE s.id = ? LIMIT 1");
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$student) throw new Exception("Student not found.");

    // Base64 Photo for PDF stability
    $student['photo_base64'] = '';
    if (!empty($student['profile_photo'])) {
        $photoPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . ltrim($student['profile_photo'], '/\\');
        if (file_exists($photoPath)) {
            $type = pathinfo($photoPath, PATHINFO_EXTENSION);
            $student['photo_base64'] = 'data:image/' . ($type === 'jpg' ? 'jpeg' : $type) . ';base64,' . base64_encode(file_get_contents($photoPath));
        }
    }

    // Decode fields
    $student['skills'] = decode_json_field($student['skills'] ?? []);
    $student['projects'] = decode_json_field($student['projects'] ?? []);
    $student['education'] = decode_json_field($student['education'] ?? []);
    $student['experience'] = decode_json_field($student['experience'] ?? []);
    $student['achievements'] = decode_json_field($student['achievements'] ?? []);
    $student['certifications'] = decode_json_field($student['certifications'] ?? []);

    // Load HTML
    $templatePath = dirname(__DIR__) . "/templates/resume_{$template}.php";
    if (!file_exists($templatePath)) $templatePath = dirname(__DIR__) . "/templates/resume_classic.php";

    ob_start();
    include $templatePath;
    $html = ob_get_clean();

    $safeName = preg_replace('/[^a-zA-Z0-9]/', '_', $student['full_name']);
    $filename = "{$safeName}_Resume.pdf";

    // PDF RENDER
    $vendorPath = dirname(__DIR__) . '/vendor/autoload.php';
    if (file_exists($vendorPath)) {
        require_once $vendorPath;
        try {
            $mpdf = new \Mpdf\Mpdf([
                'format' => 'A4', 'margin_left' => 0, 'margin_right' => 0, 'margin_top' => 0, 'margin_bottom' => 0
            ]);
            $mpdf->SetTitle($filename);
            $mpdf->WriteHTML($html);
            $mpdf->Output($filename, 'D'); // Force Download
            exit;
        } catch (Exception $e) {
            // Log error and fallback
        }
    }

    // FALLBACK: Browser Print
    header('Content-Type: text/html; charset=UTF-8');
    echo $html;
    echo '<script>window.addEventListener("load", function(){ window.print(); });</script>';
    exit;

} catch (Throwable $e) {
    die("Download failed: " . htmlspecialchars($e->getMessage()));
}
