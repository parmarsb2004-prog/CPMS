<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

handle_preflight();
$format = sanitize_input($_GET['format'] ?? 'csv');
$type = sanitize_input($_GET['type'] ?? 'all_applications');

require_auth('admin', true);
$conn = get_db_connection();

function cpms_output_csv(array $headers, array $rows, string $filename): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
    $output = fopen('php://output', 'w');
    fputcsv($output, $headers);
    foreach ($rows as $row) {
        fputcsv($output, array_map(static fn ($value) => is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value, $row));
    }
    fclose($output);
    exit;
}

function cpms_output_pdf(string $title, array $headers, array $rows): void
{
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . htmlspecialchars($title) . '</title>';
    echo '<style>body{font-family:Arial,Helvetica,sans-serif;padding:20px;color:#111;}table{width:100%;border-collapse:collapse;margin-top:20px;}th,td{padding:10px;border:1px solid #ddd;text-align:left;}th{background:#f3f4f6;}@media print{body{margin:0;}a{display:none;}}</style>';
    echo '</head><body>';
    echo '<h1>' . htmlspecialchars($title) . '</h1>';
    echo '<table><thead><tr>';
    foreach ($headers as $header) {
        echo '<th>' . htmlspecialchars($header) . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr>' . implode('', array_map(static fn ($cell) => '<td>' . htmlspecialchars((string) $cell) . '</td>', $row)) . '</tr>';
    }
    echo '</tbody></table>';
    echo '<script>window.print();</script>';
    echo '</body></html>';
    exit;
}

switch ($type) {
    case 'placed_students':
        $sql = "SELECT s.full_name AS 'Name', s.branch AS 'Branch', s.cgpa AS 'CGPA', u.email AS 'Email', u.phone AS 'Phone', j.company_name AS 'Company', j.role_name AS 'Role', DATE_FORMAT(a.applied_at, '%Y-%m-%d') AS 'Selection Date' FROM applications a JOIN students s ON s.id = a.student_id JOIN users u ON u.id = s.user_id JOIN job_drives j ON j.id = a.drive_id WHERE a.status = 'Selected' ORDER BY a.applied_at DESC";
        $filename = 'placed_students_' . date('Ymd_His') . '.' . $format;
        break;
    case 'company_applicants':
        $driveId = (int) ($_GET['drive_id'] ?? 0);
        if ($driveId <= 0) {
            send_json(['status' => 'error', 'message' => 'drive_id is required for company_applicants.'], 422);
        }
        $sql = "SELECT s.full_name AS 'Name', s.branch AS 'Branch', s.cgpa AS 'CGPA', u.email AS 'Email', a.status AS 'Status', DATE_FORMAT(a.applied_at, '%Y-%m-%d') AS 'Applied Date' FROM applications a JOIN students s ON s.id = a.student_id JOIN users u ON u.id = s.user_id WHERE a.drive_id = ? ORDER BY a.applied_at DESC";
        $filename = 'company_applicants_drive_' . $driveId . '_' . date('Ymd_His') . '.' . $format;
        break;
    case 'branch_stats':
        $sql = "SELECT s.branch AS 'Branch', COUNT(*) AS 'Total Students', SUM(a.status = 'Selected') AS 'Placed', SUM(a.status <> 'Selected') AS 'Unplaced', ROUND(IF(COUNT(*) > 0, SUM(a.status = 'Selected') / COUNT(*) * 100, 0), 1) AS 'Placement %' FROM students s LEFT JOIN applications a ON a.student_id = s.id GROUP BY s.branch ORDER BY COUNT(*) DESC";
        $filename = 'branch_stats_' . date('Ymd_His') . '.' . $format;
        break;
    case 'all_applications':
    default:
        $sql = "SELECT s.full_name AS 'Student', s.branch AS 'Branch', j.company_name AS 'Company', j.role_name AS 'Drive', DATE_FORMAT(a.applied_at, '%Y-%m-%d') AS 'Applied Date', a.status AS 'Status' FROM applications a JOIN students s ON s.id = a.student_id JOIN job_drives j ON j.id = a.drive_id ORDER BY a.applied_at DESC";
        $filename = 'all_applications_' . date('Ymd_His') . '.' . $format;
        break;
}

if (strpos($sql, '?') !== false) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $driveId);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
} else {
    $result = $conn->query($sql);
}

$rows = [];
$headers = [];
if ($result !== false) {
    $headers = array_map('strval', array_keys($result->fetch_assoc() ?: []));
    if (!empty($headers)) {
        $result->data_seek(0);
        while ($row = $result->fetch_assoc()) {
            $rows[] = array_values($row);
        }
    }
}

$conn->close();

if ($format === 'pdf') {
    cpms_output_pdf(str_replace('_', ' ', ucfirst($type)), $headers, $rows);
}
cpms_output_csv($headers, $rows, $filename);
