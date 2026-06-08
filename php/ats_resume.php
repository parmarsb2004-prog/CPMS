<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

handle_preflight();
header('Content-Type: application/json; charset=utf-8');

require_auth('student', true);

$conn = get_db_connection();
$userId = (int) $_SESSION['user_id'];
$action = sanitize_input($_GET['action'] ?? 'latest');

$student = cpms_get_student_by_user_id($conn, $userId);
if ($student === null) {
    $conn->close();
    send_json(['status' => 'error', 'message' => 'Student profile not found.'], 404);
}

$studentId = (int) $student['id'];

function cpms_resume_extract_docx(string $path): string
{
    if (!class_exists('ZipArchive')) {
        return '';
    }
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        return '';
    }
    $content = $zip->getFromName('word/document.xml');
    $zip->close();
    if (!$content) {
        return '';
    }
    $content = strip_tags($content);
    return trim(html_entity_decode($content, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}

function cpms_resume_extract_pdf(string $path): string
{
    $bin = 'pdftotext';
    $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('pdf_', true) . '.txt';
    @exec('"' . $bin . '" -layout "' . $path . '" "' . $tmp . '" 2>&1', $out, $code);
    if ($code === 0 && is_file($tmp)) {
        $text = (string) @file_get_contents($tmp);
        @unlink($tmp);
        if (trim($text) !== '') {
            return trim($text);
        }
    }
    $raw = @file_get_contents($path);
    if ($raw === false) {
        return '';
    }
    preg_match_all('/BT\s+(.*?)\s+ET/s', $raw, $matches);
    $text = '';
    foreach ($matches[1] as $block) {
        preg_match_all('/\((.*?)\)\s*Tj/', $block, $tj);
        $text .= implode(' ', $tj[1]) . "\n";
    }
    return trim($text);
}

function cpms_resume_extract_text(string $path, string $ext): string
{
    $ext = strtolower($ext);
    if ($ext === 'txt') {
        return trim((string) @file_get_contents($path));
    }
    if ($ext === 'docx') {
        return cpms_resume_extract_docx($path);
    }
    if ($ext === 'pdf') {
        return cpms_resume_extract_pdf($path);
    }
    return '';
}

function cpms_score_resume(string $text, array $student, int $fileSize): array
{
    $normalized = strtolower($text);
    $skills = cpms_decode_list($student['skills'] ?? []);
    $skillsNormalized = array_values(array_filter(array_map(static fn ($s) => strtolower(trim((string) $s)), $skills)));
    $matched = 0;
    foreach ($skillsNormalized as $skill) {
        if ($skill !== '' && str_contains($normalized, $skill)) {
            $matched++;
        }
    }

    $length = strlen($normalized);
    $contentScore = 0;
    if ($length >= 1600) {
        $contentScore = 20;
    } elseif ($length >= 1000) {
        $contentScore = 16;
    } elseif ($length >= 600) {
        $contentScore = 12;
    } elseif ($length >= 300) {
        $contentScore = 8;
    } elseif ($length > 0) {
        $contentScore = 5;
    }

    $skillScore = 0;
    if (!empty($skillsNormalized)) {
        $skillScore = (int) round(min(40, (40 * $matched) / max(1, count($skillsNormalized))));
    } else {
        $skillScore = 20;
    }
    $skillsMatchPct = !empty($skillsNormalized)
        ? (int) round(min(100, (100 * $matched) / max(1, count($skillsNormalized))))
        : 60;

    $educationScore = 0;
    foreach (['college' => 6, 'branch' => 6, 'roll_number' => 4, 'cgpa' => 4] as $key => $points) {
        $value = strtolower(trim((string) ($student[$key] ?? '')));
        if ($value !== '' && str_contains($normalized, $value)) {
            $educationScore += $points;
        }
    }
    $educationScore = min(20, $educationScore);
    $educationPct = (int) round(($educationScore / 20) * 100);

    $contactScore = 0;
    if (!empty($student['email']) && str_contains($normalized, strtolower($student['email']))) {
        $contactScore += 5;
    }
    $phone = preg_replace('/\D+/', '', (string) ($student['phone'] ?? ''));
    if ($phone !== '' && str_contains(preg_replace('/\D+/', '', $normalized), $phone)) {
        $contactScore += 5;
    }

    $projectScore = 0;
    if (str_contains($normalized, 'project') || str_contains($normalized, 'intern')) {
        $projectScore = 10;
    }
    $projectPct = (int) round(($projectScore / 10) * 100);

    $sectionKeywords = [
        'education' => ['education', 'academics'],
        'skills' => ['skills', 'technical skills'],
        'projects' => ['projects', 'project'],
        'experience' => ['experience', 'internship'],
        'achievements' => ['achievements', 'certifications', 'awards'],
    ];
    $sectionHits = 0;
    foreach ($sectionKeywords as $keys) {
        foreach ($keys as $key) {
            if (str_contains($normalized, $key)) {
                $sectionHits++;
                break;
            }
        }
    }
    $sectionScore = (int) round(min(30, ($sectionHits / count($sectionKeywords)) * 30));
    $sectionPct = (int) round(min(100, ($sectionHits / count($sectionKeywords)) * 100));

    $formattingScore = 40;
    if (str_contains($normalized, '•') || str_contains($normalized, '- ') || str_contains($normalized, "\n-")) {
        $formattingScore += 15;
    }
    if ($length >= 800) {
        $formattingScore += 15;
    } elseif ($length >= 400) {
        $formattingScore += 10;
    }
    if (preg_match('/(email|phone|linkedin|github)/i', $normalized)) {
        $formattingScore += 10;
    }
    $formattingScore = min(30, (int) round(($formattingScore / 80) * 30));
    $formattingPct = (int) round(($formattingScore / 30) * 100);

    $total = $contentScore + $skillScore + $educationScore + $contactScore + $projectScore + $sectionScore + $formattingScore;
    $note = '';

    if ($length === 0) {
        $profileScore = (int) (($student['profile_completion_score'] ?? 0));
        $fallback = 50 + (int) round($profileScore * 0.45);
        $fallback += ($fileSize > 100000) ? 5 : 0;
        $total = min(95, max(55, $fallback));
        $skillsMatchPct = max(60, (int) round($profileScore * 0.8));
        $formattingPct = 60;
        $sectionPct = 60;
        $educationPct = max(60, (int) round($profileScore * 0.7));
        $projectPct = 50;
        $note = 'Score estimated using profile data (text extraction failed).';
    }

    if ($length === 0 && $fileSize > 10000) {
        $total = max(40, $total);
    }

    return [
        'score' => min(100, max(0, (int) round($total))),
        'matched_skills' => $matched,
        'total_skills' => count($skillsNormalized),
        'skills_match' => $skillsMatchPct,
        'formatting_score' => $formattingPct,
        'section_score' => $sectionPct,
        'education_score' => $educationPct,
        'skills_score' => $skillsMatchPct,
        'projects_score' => $projectPct,
        'note' => $note,
    ];
}

if ($action === 'latest') {
    $stmt = $conn->prepare(
        "SELECT ats_score, scanned_at, file_path, original_name, note, skills_match, formatting_score, section_score,
                education_score, skills_score, projects_score
         FROM resume_uploads
         WHERE student_id = ?
         ORDER BY scanned_at DESC
         LIMIT 1"
    );
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();
    $conn->close();
    send_json(['status' => 'success', 'data' => $row]);
}

if ($action === 'history') {
    $stmt = $conn->prepare(
        "SELECT ats_score, scanned_at, skills_match, formatting_score, section_score,
                education_score, skills_score, projects_score
         FROM resume_uploads
         WHERE student_id = ?
         ORDER BY scanned_at DESC
         LIMIT 12"
    );
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    $conn->close();
    send_json(['status' => 'success', 'data' => $rows]);
}

if ($action === 'upload') {
    if (empty($_FILES['resume']['tmp_name'])) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Resume file is required.'], 422);
    }

    $file = $_FILES['resume'];
    $originalName = (string) ($file['name'] ?? '');
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowed = ['pdf', 'docx', 'txt'];
    if (!in_array($ext, $allowed, true)) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Only PDF, DOCX, or TXT resumes are allowed.'], 422);
    }

    $targetDir = app_storage_path('resumes/uploads');
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }
    $fileName = 'resume_' . $studentId . '_' . time() . '.' . $ext;
    $targetPath = $targetDir . DIRECTORY_SEPARATOR . $fileName;
    if (!move_uploaded_file((string) $file['tmp_name'], $targetPath)) {
        $conn->close();
        send_json(['status' => 'error', 'message' => 'Failed to upload resume.'], 500);
    }

    $text = cpms_resume_extract_text($targetPath, $ext);
    $score = cpms_score_resume($text, $student, (int) ($file['size'] ?? 0));
    $hash = hash_file('sha256', $targetPath);
    $note = $score['note'] ?? '';

    $stmt = $conn->prepare(
        "INSERT INTO resume_uploads (student_id, file_path, original_name, mime_type, file_size, ats_score, scanned_at, content_hash, note, skills_match, formatting_score, section_score, education_score, skills_score, projects_score)
         VALUES (?, ?, ?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $mime = (string) ($file['type'] ?? '');
    $size = (int) ($file['size'] ?? 0);
    $atsScore = (int) $score['score'];
    $publicPath = 'storage/resumes/uploads/' . $fileName;
    $skillsMatch = (int) ($score['skills_match'] ?? 0);
    $formatting = (int) ($score['formatting_score'] ?? 0);
    $section = (int) ($score['section_score'] ?? 0);
    $education = (int) ($score['education_score'] ?? 0);
    $skillsSection = (int) ($score['skills_score'] ?? 0);
    $projects = (int) ($score['projects_score'] ?? 0);
    $stmt->bind_param('isssiissiiiiii', $studentId, $publicPath, $originalName, $mime, $size, $atsScore, $hash, $note, $skillsMatch, $formatting, $section, $education, $skillsSection, $projects);
    $stmt->execute();
    $stmt->close();
    $conn->close();

    send_json([
        'status' => 'success',
        'message' => 'Resume scanned successfully.',
        'data' => [
            'ats_score' => $atsScore,
            'scanned_at' => date('Y-m-d H:i:s'),
            'note' => $note,
            'skills_match' => $skillsMatch,
            'formatting_score' => $formatting,
            'section_score' => $section,
            'education_score' => $education,
            'skills_score' => $skillsSection,
            'projects_score' => $projects,
        ],
    ]);
}

$conn->close();
send_json(['status' => 'error', 'message' => 'Invalid action.'], 400);
