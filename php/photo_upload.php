<?php
/**
 * PHOTO UPLOAD HANDLER
 * 
 * Securely handles student profile photo uploads.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db_migration.php';

header('Content-Type: application/json; charset=utf-8');

try {
    require_auth('student', true);

    $conn = get_db_connection();
    $userId = (int) $_SESSION['user_id'];

    // Get student ID
    $stmt = $conn->prepare("SELECT id FROM students WHERE user_id = ? LIMIT 1");
    if (!$stmt) throw new mysqli_sql_exception($conn->error);
    
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$student) {
        send_json(['status' => 'error', 'message' => 'Student profile not found.'], 404);
    }

    $studentId = (int) $student['id'];

    if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
        send_json(['status' => 'error', 'message' => 'No photo uploaded.'], 400);
    }

    $file = $_FILES['photo'];
    if ($file['size'] > 2 * 1024 * 1024) {
        send_json(['status' => 'error', 'message' => 'File too large (max 2MB).'], 400);
    }

    $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];
    $fileMimeType = mime_content_type($file['tmp_name']);
    if (!in_array($fileMimeType, $allowedMimeTypes, true)) {
        send_json(['status' => 'error', 'message' => 'Invalid file type.'], 400);
    }

    $uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'profile_photos';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

    $targetFile = $uploadDir . DIRECTORY_SEPARATOR . $studentId . '.jpg';

    // GD Processing
    switch ($fileMimeType) {
        case 'image/jpeg': $srcImage = imagecreatefromjpeg($file['tmp_name']); break;
        case 'image/png':  $srcImage = imagecreatefrompng($file['tmp_name']); break;
        case 'image/webp': $srcImage = imagecreatefromwebp($file['tmp_name']); break;
        default: throw new Exception("Unsupported format.");
    }

    if (!$srcImage) throw new Exception("Failed to load image.");

    $width = imagesx($srcImage);
    $height = imagesy($srcImage);
    $size = min($width, $height);
    $dstImage = imagecreatetruecolor(400, 400);
    $white = imagecolorallocate($dstImage, 255, 255, 255);
    imagefill($dstImage, 0, 0, $white);

    imagecopyresampled($dstImage, $srcImage, 0, 0, (int)(($width - $size)/2), (int)(($height - $size)/2), 400, 400, $size, $size);
    imagejpeg($dstImage, $targetFile, 90);
    imagedestroy($srcImage);
    imagedestroy($dstImage);

    $relativePath = 'uploads/profile_photos/' . $studentId . '.jpg';
    $updateStmt = $conn->prepare("UPDATE students SET profile_photo = ? WHERE id = ?");
    $updateStmt->bind_param('si', $relativePath, $studentId);
    $updateStmt->execute();
    $updateStmt->close();

    send_json(['status' => 'success', 'message' => 'Photo updated!', 'path' => $relativePath]);

} catch (Throwable $e) {
    send_json(['status' => 'error', 'message' => $e->getMessage()], 500);
} finally {
    if (isset($conn)) $conn->close();
}
