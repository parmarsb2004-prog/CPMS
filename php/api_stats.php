<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

handle_preflight();
header('Content-Type: application/json; charset=utf-8');
require_auth('admin', true);

$conn = get_db_connection();

$totalStudents = (int) ($conn->query("SELECT COUNT(*) AS c FROM users WHERE role = 'student' AND is_approved = 1")->fetch_assoc()['c'] ?? 0);
$totalSelectedStudents = (int) ($conn->query(
    "SELECT COUNT(DISTINCT s.id) AS c
     FROM applications a
     JOIN students s ON s.id = a.student_id
     WHERE a.status = 'Selected'"
)->fetch_assoc()['c'] ?? 0);

$totalUnplaced = max(0, $totalStudents - $totalSelectedStudents);
$placementPercentage = $totalStudents > 0 ? round(($totalSelectedStudents / $totalStudents) * 100, 2) : 0.0;
$totalCompanies = (int) ($conn->query('SELECT COUNT(DISTINCT company_name) AS c FROM job_drives')->fetch_assoc()['c'] ?? 0);
$totalDrives = (int) ($conn->query('SELECT COUNT(*) AS c FROM job_drives')->fetch_assoc()['c'] ?? 0);
$totalApplications = (int) ($conn->query('SELECT COUNT(*) AS c FROM applications')->fetch_assoc()['c'] ?? 0);

$packageRows = $conn->query('SELECT ctc_stipend FROM job_drives WHERE ctc_stipend IS NOT NULL AND ctc_stipend <> ""')->fetch_all(MYSQLI_ASSOC);
$packages = [];
foreach ($packageRows as $row) {
    $value = preg_replace('/[^0-9\.]/', '', (string) $row['ctc_stipend']);
    if ($value === '' || !is_numeric($value)) {
        continue;
    }
    $packages[] = (float) $value;
}
$highestPackage = !empty($packages) ? max($packages) : 0.0;
$averagePackage = !empty($packages) ? round(array_sum($packages) / count($packages), 2) : 0.0;

$branchWise = [];
$branchResult = $conn->query(
    "SELECT s.branch, COUNT(*) AS total,
            SUM(a.status = 'Selected') AS placed
     FROM students s
     LEFT JOIN applications a ON a.student_id = s.id
     GROUP BY s.branch
     ORDER BY total DESC"
);
while ($row = $branchResult->fetch_assoc()) {
    $branch = $row['branch'] ?: 'Unknown';
    $total = (int) $row['total'];
    $placed = (int) $row['placed'];
    $branchWise[] = [
        'branch' => $branch,
        'total' => $total,
        'placed' => $placed,
        'percentage' => $total > 0 ? round(($placed / $total) * 100, 1) : 0.0,
    ];
}

$monthlyDrives = [];
$monthResult = $conn->query(
    "SELECT DATE_FORMAT(created_at, '%b %Y') AS month_label, COUNT(*) AS count
     FROM job_drives
     GROUP BY month_label
     ORDER BY MIN(created_at) ASC"
);
while ($row = $monthResult->fetch_assoc()) {
    $monthlyDrives[] = ['month' => $row['month_label'], 'count' => (int) $row['count']];
}

$topRecruiters = [];
$topResult = $conn->query(
    "SELECT j.company_name AS company, COUNT(*) AS selections
     FROM applications a
     JOIN job_drives j ON j.id = a.drive_id
     WHERE a.status = 'Selected'
     GROUP BY j.company_name
     ORDER BY selections DESC
     LIMIT 10"
);
while ($row = $topResult->fetch_assoc()) {
    $topRecruiters[] = ['company' => $row['company'], 'selections' => (int) $row['selections']];
}

$conn->close();

send_json([
    'status' => 'success',
    'data' => [
        'total_students' => $totalStudents,
        'total_placed' => $totalSelectedStudents,
        'total_unplaced' => $totalUnplaced,
        'placement_percentage' => $placementPercentage,
        'total_companies_visited' => $totalCompanies,
        'total_drives_posted' => $totalDrives,
        'total_applications' => $totalApplications,
        'highest_package' => $highestPackage,
        'average_package' => $averagePackage,
        'branch_wise' => $branchWise,
        'monthly_drives' => $monthlyDrives,
        'top_recruiters' => $topRecruiters,
    ],
]);
