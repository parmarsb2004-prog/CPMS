<?php
declare(strict_types=1);

const CPMS_PROFILE_COMPLETION_THRESHOLD = 80;
const CPMS_CLAUDE_MODEL = 'claude-sonnet-4-20250514';
const CPMS_CLAUDE_MAX_TOKENS = 4000;

function cpms_env(string $key, string $default = ''): string
{
    $value = getenv($key);
    if ($value === false && array_key_exists($key, $_ENV)) {
        $value = (string) $_ENV[$key];
    }
    if ($value === false && array_key_exists($key, $_SERVER)) {
        $value = (string) $_SERVER[$key];
    }

    return is_string($value) && $value !== '' ? $value : $default;
}

function cpms_has_meaningful_text($value, array $blocked = []): bool
{
    $text = trim((string) $value);
    if ($text === '') {
        return false;
    }

    $normalized = strtolower($text);
    foreach ($blocked as $entry) {
        if ($normalized === strtolower(trim((string) $entry))) {
            return false;
        }
    }

    return true;
}

function cpms_is_nope($value): bool
{
    $text = strtolower(trim((string) $value));
    return $text === 'nope';
}

function cpms_valid_phone($phone): bool
{
    $digits = preg_replace('/\D+/', '', (string) $phone);
    return is_string($digits) && preg_match('/^\d{10}$/', $digits) === 1;
}

function cpms_valid_pincode($pincode): bool
{
    $digits = preg_replace('/\D+/', '', (string) $pincode);
    return is_string($digits) && preg_match('/^\d{6}$/', $digits) === 1;
}

function cpms_valid_percentage($value): bool
{
    if ($value === null || $value === '') {
        return false;
    }

    $number = (float) $value;
    return $number >= 0 && $number <= 100;
}

function cpms_valid_cgpa($value): bool
{
    if ($value === null || $value === '') {
        return false;
    }

    $number = (float) $value;
    return $number >= 0 && $number <= 10;
}

function cpms_valid_url($value): bool
{
    $text = trim((string) $value);
    if ($text === '') {
        return false;
    }

    return filter_var($text, FILTER_VALIDATE_URL) !== false;
}

function cpms_valid_url_or_nope($value): bool
{
    if (cpms_is_nope($value)) {
        return true;
    }

    return cpms_has_meaningful_text($value);
}

function cpms_decode_list($value): array
{
    $items = decode_json_field($value);
    $normalized = [];
    foreach ($items as $item) {
        if (is_array($item) || is_object($item)) {
            continue;
        }

        $text = trim((string) $item);
        if ($text !== '') {
            $normalized[] = $text;
        }
    }

    return array_values(array_unique($normalized));
}

function cpms_decode_structured_items($value): array
{
    $items = decode_json_field($value);
    return array_values(array_filter($items, static function ($item): bool {
        return is_array($item) && !empty(array_filter($item, static fn ($value) => trim((string) $value) !== ''));
    }));
}

function cpms_parse_list_input($value): array
{
    if (is_array($value)) {
        return array_values(array_filter(array_map(static fn ($item): string => trim((string) $item), $value)));
    }

    if (!is_string($value)) {
        return [];
    }

    $trimmed = trim($value);
    if ($trimmed === '') {
        return [];
    }

    if (($trimmed[0] ?? '') === '[') {
        return cpms_decode_list($trimmed);
    }

    return array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $trimmed) ?: [])));
}

function cpms_parse_projects_input($value): array
{
    if (is_array($value)) {
        return array_values(array_filter($value, static function ($item): bool {
            return is_array($item) && trim((string) ($item['title'] ?? '')) !== '';
        }));
    }

    if (!is_string($value) || trim($value) === '') {
        return [];
    }

    $decoded = json_decode($value, true);
    if (is_array($decoded)) {
        return cpms_decode_structured_items($decoded);
    }

    return [];
}

function cpms_student_query(): string
{
    return "SELECT s.*, u.email, u.phone, u.roll_number, u.last_login
            FROM students s
            JOIN users u ON u.id = s.user_id
            WHERE s.user_id = ?
            LIMIT 1";
}

function cpms_get_student_by_user_id(mysqli $conn, int $userId): ?array
{
    $stmt = $conn->prepare(cpms_student_query());
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();

    if ($student === null) {
        return null;
    }

    $student['skills'] = cpms_decode_list($student['skills'] ?? []);
    $student['projects'] = cpms_decode_structured_items($student['projects'] ?? []);
    $student['certifications'] = cpms_decode_list($student['certifications'] ?? []);
    $student['achievements'] = cpms_decode_list($student['achievements'] ?? []);
    $student['extra_curricular'] = cpms_decode_list($student['extra_curricular'] ?? []);
    $student['experience'] = cpms_decode_structured_items($student['experience'] ?? []);

    return $student;
}

function cpms_profile_completion_details(array $student): array
{
    $skills = cpms_decode_list($student['skills'] ?? []);
    $projects = cpms_decode_structured_items($student['projects'] ?? []);
    $achievements = cpms_decode_list($student['achievements'] ?? []);
    $certifications = cpms_decode_list($student['certifications'] ?? []);
    $extraCurricular = cpms_decode_list($student['extra_curricular'] ?? []);
    $projectsComplete = true;
    if (empty($projects)) {
        $projectsComplete = false;
    } else {
        foreach ($projects as $project) {
            $title = $project['title'] ?? '';
            $description = $project['description'] ?? '';
            $tech = $project['techStack'] ?? $project['tech_stack'] ?? '';
            $link = $project['link'] ?? '';

            if (!cpms_has_meaningful_text($title)
                || !cpms_has_meaningful_text($description)
                || !cpms_has_meaningful_text($tech)
                || !cpms_valid_url_or_nope($link)
            ) {
                $projectsComplete = false;
                break;
            }
        }
    }

    $fields = [
        'full_name' => [
            'label' => 'Full Name',
            'filled' => cpms_has_meaningful_text($student['full_name'] ?? '', ['student', 'loading...']),
        ],
        'phone' => [
            'label' => 'Phone Number',
            'filled' => cpms_valid_phone($student['phone'] ?? ''),
        ],
        'date_of_birth' => [
            'label' => 'Date of Birth',
            'filled' => cpms_has_meaningful_text($student['date_of_birth'] ?? ''),
        ],
        'gender' => [
            'label' => 'Gender',
            'filled' => cpms_has_meaningful_text($student['gender'] ?? ''),
        ],
        'city' => [
            'label' => 'City',
            'filled' => cpms_has_meaningful_text($student['city'] ?? ''),
        ],
        'state' => [
            'label' => 'State',
            'filled' => cpms_has_meaningful_text($student['state'] ?? ''),
        ],
        'pincode' => [
            'label' => 'Pincode',
            'filled' => cpms_valid_pincode($student['pincode'] ?? ''),
        ],
        'profile_photo' => [
            'label' => 'Profile Photo',
            'filled' => cpms_has_meaningful_text($student['profile_photo'] ?? ''),
        ],
        'college' => [
            'label' => 'College Name',
            'filled' => cpms_has_meaningful_text($student['college'] ?? ''),
        ],
        'branch' => [
            'label' => 'Branch / Department',
            'filled' => cpms_has_meaningful_text($student['branch'] ?? ''),
        ],
        'year' => [
            'label' => 'Current Year',
            'filled' => (int) ($student['year'] ?? 0) > 0,
        ],
        'semester' => [
            'label' => 'Current Semester',
            'filled' => (int) ($student['semester'] ?? 0) > 0,
        ],
        'roll_number' => [
            'label' => 'Roll Number',
            'filled' => cpms_has_meaningful_text($student['roll_number'] ?? ''),
        ],
        'cgpa' => [
            'label' => 'CGPA',
            'filled' => cpms_valid_cgpa($student['cgpa'] ?? null),
        ],
        'tenth_percent' => [
            'label' => '10th Percentage',
            'filled' => cpms_valid_percentage($student['tenth_percent'] ?? null),
        ],
        'twelfth_percent' => [
            'label' => '12th Percentage',
            'filled' => cpms_valid_percentage($student['twelfth_percent'] ?? null),
        ],
        'backlogs' => [
            'label' => 'Number of Backlogs',
            'filled' => $student['backlogs'] !== null && $student['backlogs'] !== '',
        ],
        'skills' => [
            'label' => 'Skills',
            'filled' => count($skills) >= 1,
        ],
        'linkedin_url' => [
            'label' => 'LinkedIn URL',
            'filled' => cpms_has_meaningful_text($student['linkedin_url'] ?? ''),
        ],
        'github_url' => [
            'label' => 'GitHub URL',
            'filled' => cpms_has_meaningful_text($student['github_url'] ?? ''),
        ],
        'portfolio_url' => [
            'label' => 'Portfolio URL',
            'filled' => cpms_has_meaningful_text($student['portfolio_url'] ?? ''),
        ],
        'profile_summary' => [
            'label' => 'Professional Summary',
            'filled' => cpms_has_meaningful_text($student['profile_summary'] ?? ''),
        ],
        'achievements' => [
            'label' => 'Achievements',
            'filled' => count($achievements) > 0,
        ],
        'certifications' => [
            'label' => 'Certifications',
            'filled' => count($certifications) > 0,
        ],
        'extra_curricular' => [
            'label' => 'Extra-curricular',
            'filled' => count($extraCurricular) > 0,
        ],
        'projects' => [
            'label' => 'Projects (Title, Tech, Description, Link)',
            'filled' => $projectsComplete,
        ],
    ];

    $filledCount = count(array_filter($fields, static fn (array $field): bool => $field['filled'] === true));
    $totalFields = count($fields);
    $score = $totalFields > 0 ? (int) round(($filledCount / $totalFields) * 100) : 0;
    $remaining = max(0, CPMS_PROFILE_COMPLETION_THRESHOLD - $score);
    $missing = array_values(array_map(
        static fn (array $field): string => $field['label'],
        array_filter($fields, static fn (array $field): bool => $field['filled'] !== true)
    ));

    if ($score >= CPMS_PROFILE_COMPLETION_THRESHOLD) {
        $status = 'Profile Complete';
        $tone = 'green';
        $isComplete = true;
    } elseif ($score >= 40) {
        $status = 'Almost There';
        $tone = 'orange';
        $isComplete = false;
    } else {
        $status = 'Profile Incomplete';
        $tone = 'red';
        $isComplete = false;
    }

    return [
        'score' => $score,
        'filled_fields' => $filledCount,
        'total_fields' => $totalFields,
        'threshold' => CPMS_PROFILE_COMPLETION_THRESHOLD,
        'complete' => $isComplete,
        'remaining_to_unlock' => $remaining,
        'status' => $status,
        'tone' => $tone,
        'missing_fields' => $missing,
        'field_map' => $fields,
    ];
}

function cpms_persist_profile_completion(mysqli $conn, int $studentId, array $details): void
{
    $stmt = $conn->prepare(
        'UPDATE students 
         SET profile_completion_score = ?, 
             profile_complete = ? 
         WHERE id = ?'
    );
    $profileComplete = $details['complete'] ? 1 : 0;
    $stmt->bind_param('iii', $details['score'], $profileComplete, $studentId);
    $stmt->execute();
    $stmt->close();
}

function cpms_refresh_student_profile_completion(mysqli $conn, int $studentId): ?array
{
    $stmt = $conn->prepare(
        "SELECT s.*, u.email, u.phone, u.roll_number
         FROM students s
         JOIN users u ON u.id = s.user_id
         WHERE s.id = ?
         LIMIT 1"
    );
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();

    if ($student === null) {
        return null;
    }

    $student['skills'] = cpms_decode_list($student['skills'] ?? []);
    $details = cpms_profile_completion_details($student);
    cpms_persist_profile_completion($conn, $studentId, $details);
    $student['profile_completion'] = $details;

    return $student;
}

function cpms_student_gate_by_user_id(mysqli $conn, int $userId): ?array
{
    $student = cpms_get_student_by_user_id($conn, $userId);
    if ($student === null) {
        return null;
    }

    $details = cpms_profile_completion_details($student);
    cpms_persist_profile_completion($conn, (int) $student['id'], $details);
    $student['profile_completion'] = $details;

    return $student;
}

function cpms_require_profile_completion(mysqli $conn, int $userId, string $message = 'Complete at least 80% profile to apply.'): array
{
    $student = cpms_student_gate_by_user_id($conn, $userId);
    if ($student === null) {
        send_json(['status' => 'error', 'message' => 'Student profile not found.'], 404);
    }

    if (!$student['profile_completion']['complete']) {
        send_json([
            'status' => 'locked',
            'message' => $message,
            'profile_completion' => $student['profile_completion'],
            'redirect' => 'student-profile-setup.php',
        ], 423);
    }

    return $student;
}

function cpms_student_setup_redirect(mysqli $conn, int $userId, string $currentPage, array $allowedPages = ['student-profile-setup.php', 'login.php']): void
{
    return;
}

function cpms_normalize_skill(string $value): string
{
    return strtolower(trim($value));
}

function cpms_job_required_skills(array $job): array
{
    $skills = cpms_decode_list($job['required_skills'] ?? []);
    return array_values(array_unique(array_filter(array_map('cpms_normalize_skill', $skills))));
}

function cpms_ats_badge(int $score): array
{
    if ($score >= 90) {
        return ['label' => 'Excellent Match', 'tone' => 'green'];
    }
    if ($score >= 70) {
        return ['label' => 'Good Match', 'tone' => 'yellow'];
    }
    if ($score >= 50) {
        return ['label' => 'Fair Match', 'tone' => 'orange'];
    }

    return ['label' => 'Low Match', 'tone' => 'red'];
}

function calculate_ats_score(array $student, array $job): array
{
    $score = 0;
    $cgpaScore = 0;
    $skillScore = 0;
    $backlogScore = 0;
    $branchScore = 0;
    $profileScore = 0;

    $studentCgpa = (float) ($student['cgpa'] ?? 0);
    $minCgpa = (float) ($job['eligibility_cgpa'] ?? $job['minCGPA'] ?? 0);
    if ($studentCgpa >= $minCgpa) {
        $cgpaScore = $studentCgpa >= ($minCgpa + 1) ? 25 : 20;
        $score += $cgpaScore;
    }

    $studentSkills = array_values(array_unique(array_filter(array_map(
        'cpms_normalize_skill',
        cpms_decode_list($student['skills'] ?? [])
    ))));
    $jobSkills = cpms_job_required_skills($job);
    $matchedSkills = [];

    if (!empty($jobSkills)) {
        $matchedSkills = array_values(array_filter($jobSkills, static fn (string $skill): bool => in_array($skill, $studentSkills, true)));
        $skillScore = (int) round((count($matchedSkills) / max(1, count($jobSkills))) * 35);
    } else {
        $skillScore = 35;
    }
    $score += $skillScore;

    $backlogs = (int) ($student['backlogs'] ?? 0);
    $policyRaw = strtolower((string) ($job['backlog_policy'] ?? $job['backlogPolicy'] ?? 'any'));
    if (in_array($policyRaw, ['no backlogs', 'no_backlog'], true)) {
        $backlogScore = $backlogs === 0 ? 15 : 0;
    } elseif (in_array($policyRaw, ['max 1', 'max_one'], true)) {
        $backlogScore = $backlogs <= 1 ? 15 : 5;
    } else {
        $backlogScore = 15;
    }
    $score += $backlogScore;

    $jobBranches = array_map('normalize_branch', decode_json_field($job['eligibility_branches'] ?? $job['eligibleBranches'] ?? []));
    $branchEligible = empty($jobBranches) || in_array(normalize_branch((string) ($student['branch'] ?? '')), $jobBranches, true);
    $branchScore = $branchEligible ? 15 : 0;
    $score += $branchScore;

    $profileCompletion = (int) (($student['profile_completion']['score'] ?? $student['profile_completion_score'] ?? 0));
    if ($profileCompletion >= CPMS_PROFILE_COMPLETION_THRESHOLD) {
        $profileScore = 10;
    } elseif ($profileCompletion >= 70) {
        $profileScore = 7;
    } else {
        $profileScore = 3;
    }
    $score += $profileScore;

    $badge = cpms_ats_badge(min($score, 100));

    return [
        'score' => min($score, 100),
        'badge' => $badge['label'],
        'tone' => $badge['tone'],
        'breakdown' => [
            'cgpa' => $cgpaScore,
            'skills' => $skillScore,
            'backlogs' => $backlogScore,
            'branch' => $branchScore,
            'profile' => $profileScore,
        ],
        'matchedSkills' => array_values($matchedSkills),
        'missingSkills' => array_values(array_filter($jobSkills, static fn (string $skill): bool => !in_array($skill, $studentSkills, true))),
    ];
}

function cpms_recalculate_drive_applications(mysqli $conn, int $driveId): void
{
    $driveStmt = $conn->prepare('SELECT * FROM job_drives WHERE id = ? LIMIT 1');
    $driveStmt->bind_param('i', $driveId);
    $driveStmt->execute();
    $drive = $driveStmt->get_result()->fetch_assoc() ?: null;
    $driveStmt->close();

    if ($drive === null) {
        return;
    }

    $stmt = $conn->prepare(
        "SELECT a.id AS application_id, s.id AS student_id, s.*, u.email, u.phone, u.roll_number
         FROM applications a
         JOIN students s ON s.id = a.student_id
         JOIN users u ON u.id = s.user_id
         WHERE a.drive_id = ?"
    );
    $stmt->bind_param('i', $driveId);
    $stmt->execute();
    $applications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    foreach ($applications as $application) {
        $application['skills'] = cpms_decode_list($application['skills'] ?? []);
        $application['profile_completion'] = cpms_profile_completion_details($application);
        $ats = calculate_ats_score($application, $drive);
        $breakdown = json_encode($ats['breakdown'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $updateStmt = $conn->prepare(
            'UPDATE applications SET ats_score = ?, ats_breakdown = ?, calculated_at = NOW() WHERE id = ?'
        );
        $updateStmt->bind_param('isi', $ats['score'], $breakdown, $application['application_id']);
        $updateStmt->execute();
        $updateStmt->close();
    }
}

function cpms_recalculate_student_applications(mysqli $conn, int $studentId): void
{
    $student = cpms_refresh_student_profile_completion($conn, $studentId);
    if ($student === null) {
        return;
    }

    $stmt = $conn->prepare(
        "SELECT a.id AS application_id, j.*
         FROM applications a
         JOIN job_drives j ON j.id = a.drive_id
         WHERE a.student_id = ?"
    );
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $applications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    foreach ($applications as $application) {
        $ats = calculate_ats_score($student, $application);
        $breakdown = json_encode($ats['breakdown'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $updateStmt = $conn->prepare(
            'UPDATE applications SET ats_score = ?, ats_breakdown = ?, calculated_at = NOW() WHERE id = ?'
        );
        $updateStmt->bind_param('isi', $ats['score'], $breakdown, $application['application_id']);
        $updateStmt->execute();
        $updateStmt->close();
    }
}

function cpms_resume_source_payload(array $student): array
{
    $skills = cpms_decode_list($student['skills'] ?? []);
    $projects = cpms_decode_structured_items($student['projects'] ?? []);
    $achievements = cpms_decode_list($student['achievements'] ?? []);
    $certifications = cpms_decode_list($student['certifications'] ?? []);
    $extraCurricular = cpms_decode_list($student['extra_curricular'] ?? []);

    return [
        'name' => trim((string) ($student['full_name'] ?? '')),
        'email' => trim((string) ($student['email'] ?? '')),
        'phone' => trim((string) ($student['phone'] ?? '')),
        'linkedin' => trim((string) ($student['linkedin_url'] ?? '')),
        'github' => trim((string) ($student['github_url'] ?? '')),
        'portfolio' => trim((string) ($student['portfolio_url'] ?? '')),
        'city' => trim((string) ($student['city'] ?? '')),
        'state' => trim((string) ($student['state'] ?? '')),
        'college' => trim((string) ($student['college'] ?? '')),
        'branch' => trim((string) ($student['branch'] ?? '')),
        'cgpa' => $student['cgpa'] ?? '',
        'year' => $student['year'] ?? '',
        'tenth' => $student['tenth_percent'] ?? '',
        'twelfth' => $student['twelfth_percent'] ?? '',
        'backlogs' => $student['backlogs'] ?? '',
        'rollNo' => trim((string) ($student['roll_number'] ?? '')),
        'skills' => $skills,
        'projects' => $projects,
        'achievements' => $achievements,
        'certifications' => $certifications,
        'extra_curricular' => $extraCurricular,
        'summary' => trim((string) ($student['profile_summary'] ?? '')),
        'profile_completion' => cpms_profile_completion_details($student),
        'updated_at' => trim((string) ($student['updated_at'] ?? '')),
    ];
}

function cpms_resume_source_hash(array $payload): string
{
    return hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function cpms_resume_system_prompt(): string
{
    return "You are a professional resume writer specializing in campus placement resumes for engineering students in India. Generate a complete, ATS-optimized resume using ONLY the data provided.\n\nSTRICT RULES:\n- Use ONLY the data given — never add fake data\n- If a field is empty, skip that section entirely\n- Do NOT hallucinate skills, projects or experience\n- Format must be ATS-friendly (no tables, no columns)\n- Use action verbs for project descriptions\n- Keep it to 1 page if experience < 2 years\n- Include all provided skills exactly as given\n- CGPA, percentages must match exactly what's given\n\nOUTPUT FORMAT: Return clean HTML with inline styles that can be directly converted to PDF.\nUse this structure:\n1. Header (Name, Contact, Links)\n2. Education (reverse chronological)\n3. Skills (exactly as provided, categorized)\n4. Projects (exactly as described by student)\n5. Achievements/Certifications (if provided)\n6. Extra-curricular (if provided)";
}

function cpms_resume_user_prompt(array $student): string
{
    $projectsBlock = [];
    foreach ($student['projects'] as $project) {
        $projectsBlock[] = '- ' . trim((string) ($project['title'] ?? 'Project'))
            . ': ' . trim((string) ($project['description'] ?? ''))
            . "\n   Tech: " . trim((string) ($project['techStack'] ?? $project['tech_stack'] ?? ''))
            . "\n   Link: " . trim((string) ($project['link'] ?? ''));
    }

    $projectsText = empty($projectsBlock) ? '- None provided' : implode("\n", $projectsBlock);

    return "Generate a professional resume for this student:\n\n"
        . "NAME: {$student['name']}\n"
        . "EMAIL: {$student['email']}\n"
        . "PHONE: {$student['phone']}\n"
        . "LINKEDIN: {$student['linkedin']}\n"
        . "GITHUB: {$student['github']}\n"
        . "LOCATION: {$student['city']}, {$student['state']}\n\n"
        . "EDUCATION:\n"
        . "- College: {$student['college']}\n"
        . "- Branch: {$student['branch']}\n"
        . "- CGPA: {$student['cgpa']} / 10\n"
        . "- Year: {$student['year']}\n"
        . "- 10th: {$student['tenth']}%\n"
        . "- 12th: {$student['twelfth']}%\n"
        . "- Backlogs: {$student['backlogs']}\n"
        . "- Roll No: {$student['rollNo']}\n\n"
        . 'SKILLS: ' . implode(', ', $student['skills']) . "\n\n"
        . "PROJECTS:\n{$projectsText}\n\n"
        . 'ACHIEVEMENTS: ' . implode(', ', $student['achievements']) . "\n"
        . 'CERTIFICATIONS: ' . implode(', ', $student['certifications']) . "\n\n"
        . "Generate a complete ATS-optimized resume in clean HTML format with professional styling.";
}

function cpms_render_resume_fallback_html(array $student): string
{
    $escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    $links = [];
    foreach ([
        'LinkedIn' => $student['linkedin'] ?? '',
        'GitHub' => $student['github'] ?? '',
        'Portfolio' => $student['portfolio'] ?? '',
    ] as $label => $url) {
        $url = trim((string) $url);
        if ($url !== '') {
            $links[] = '<a href="' . $escape($url) . '">' . $escape($label) . '</a>';
        }
    }

    $locationParts = array_values(array_filter([
        trim((string) ($student['city'] ?? '')),
        trim((string) ($student['state'] ?? '')),
    ]));
    $contactLine = implode(' | ', array_values(array_filter([
        trim((string) ($student['email'] ?? '')),
        trim((string) ($student['phone'] ?? '')),
        empty($locationParts) ? '' : implode(', ', $locationParts),
    ])));

    $summaryMarkup = trim((string) ($student['summary'] ?? '')) !== ''
        ? '<h2>Professional Summary</h2><div class="list-item">' . $escape($student['summary']) . '</div>'
        : '';

    $skillsMarkup = '';
    if (!empty($student['skills']) && is_array($student['skills'])) {
        $chips = array_map(
            static fn ($skill): string => '<span class="skill-chip">' . $escape($skill) . '</span>',
            array_filter($student['skills'], static fn ($skill): bool => trim((string) $skill) !== '')
        );
        if (!empty($chips)) {
            $skillsMarkup = '<h2>Skills</h2><div class="skills-wrap">' . implode('', $chips) . '</div>';
        }
    }

    $projectsMarkup = '';
    if (!empty($student['projects']) && is_array($student['projects'])) {
        $items = [];
        foreach ($student['projects'] as $project) {
            $title = trim((string) ($project['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            $tech = trim((string) ($project['techStack'] ?? $project['tech_stack'] ?? ''));
            $description = trim((string) ($project['description'] ?? ''));
            $link = trim((string) ($project['link'] ?? ''));
            $items[] = '<div class="project">'
                . '<div class="project-title">' . $escape($title) . '</div>'
                . ($tech !== '' ? '<div class="project-tech">Tech Stack: ' . $escape($tech) . '</div>' : '')
                . ($description !== '' ? '<div class="project-desc">' . $escape($description) . '</div>' : '')
                . ($link !== '' ? '<div class="project-tech">Link: ' . $escape($link) . '</div>' : '')
                . '</div>';
        }
        if (!empty($items)) {
            $projectsMarkup = '<h2>Projects</h2>' . implode('', $items);
        }
    }

    $listSection = static function (string $title, array $items) use ($escape): string {
        $clean = array_values(array_filter($items, static fn ($item): bool => trim((string) $item) !== ''));
        if (empty($clean)) {
            return '';
        }
        return '<h2>' . $escape($title) . '</h2>'
            . implode('', array_map(static fn ($item): string => '<div class="list-item">' . $escape($item) . '</div>', $clean));
    };

    $educationParts = array_values(array_filter([
        trim((string) ($student['branch'] ?? '')),
        trim((string) ($student['year'] ?? '')) !== '' ? 'Year ' . trim((string) $student['year']) : '',
        trim((string) ($student['cgpa'] ?? '')) !== '' ? 'CGPA: ' . trim((string) $student['cgpa']) . ' / 10' : '',
    ]));

    $secondaryParts = array_values(array_filter([
        trim((string) ($student['tenth'] ?? '')) !== '' ? '10th: ' . trim((string) $student['tenth']) . '%' : '',
        trim((string) ($student['twelfth'] ?? '')) !== '' ? '12th: ' . trim((string) $student['twelfth']) . '%' : '',
        trim((string) ($student['rollNo'] ?? '')) !== '' ? 'Roll No: ' . trim((string) $student['rollNo']) : '',
    ]));

    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>Resume</title>'
        . '<style>
body{font-family:Arial,sans-serif;margin:0;padding:20px;color:#1a1a1a;background:#f6fbf9;}
.resume{max-width:800px;margin:0 auto;padding:32px;background:#fff;}
.header{border-bottom:2px solid #1D9E75;padding-bottom:16px;margin-bottom:20px;}
h1{font-size:26px;color:#0F6E56;margin:0 0 6px;}
.contact{font-size:12px;color:#555;margin-bottom:6px;}
.links a{color:#1D9E75;text-decoration:none;margin-right:12px;font-size:12px;}
h2{font-size:14px;text-transform:uppercase;letter-spacing:1px;color:#0F6E56;border-bottom:1px solid #e0e0e0;padding-bottom:4px;margin:18px 0 10px;}
.edu-block{font-size:13px;line-height:1.7;}
.skills-wrap{display:flex;flex-wrap:wrap;gap:6px;}
.skill-chip{background:#e1f5ee;color:#0F6E56;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;}
.project{margin-bottom:14px;}
.project-title{font-weight:700;font-size:13px;color:#1a1a1a;}
.project-tech{font-size:11px;color:#888;margin:2px 0;}
.project-desc{font-size:12px;line-height:1.6;color:#333;}
.list-item{font-size:12px;padding:3px 0;color:#333;}
.list-item::before{content:"• ";color:#1D9E75;font-weight:700;}
</style></head><body><div class="resume">'
        . '<div class="header">'
        . '<h1>' . $escape($student['name'] ?? 'Student') . '</h1>'
        . ($contactLine !== '' ? '<div class="contact">' . $escape($contactLine) . '</div>' : '')
        . (!empty($links) ? '<div class="links">' . implode('', $links) . '</div>' : '')
        . '</div>'
        . $summaryMarkup
        . '<h2>Education</h2><div class="edu-block"><strong>' . $escape($student['college'] ?? 'UVPCE') . '</strong>'
        . (!empty($educationParts) ? '<br>' . $escape(implode(' | ', $educationParts)) : '')
        . (!empty($secondaryParts) ? '<br>' . $escape(implode(' | ', $secondaryParts)) : '')
        . '</div>'
        . $skillsMarkup
        . $projectsMarkup
        . $listSection('Achievements', is_array($student['achievements'] ?? null) ? $student['achievements'] : [])
        . $listSection('Certifications', is_array($student['certifications'] ?? null) ? $student['certifications'] : [])
        . $listSection('Extra Curricular', is_array($student['extra_curricular'] ?? null) ? $student['extra_curricular'] : [])
        . '</div></body></html>';
}

function cpms_call_claude_resume(array $student): ?string
{
    $apiKey = cpms_env('ANTHROPIC_API_KEY');
    if ($apiKey === '') {
        return cpms_render_resume_fallback_html($student);
    }

    $payload = [
        'model' => CPMS_CLAUDE_MODEL,
        'max_tokens' => CPMS_CLAUDE_MAX_TOKENS,
        'system' => cpms_resume_system_prompt(),
        'messages' => [
            [
                'role' => 'user',
                'content' => cpms_resume_user_prompt($student),
            ],
        ],
    ];

    $ch = curl_init('https://api.anthropic.com/v1/messages');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'x-api-key: ' . $apiKey,
            'anthropic-version: 2023-06-01',
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        CURLOPT_TIMEOUT => 60,
    ]);
    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode < 200 || $httpCode >= 300 || !$response) {
        return cpms_render_resume_fallback_html($student);
    }

    $decoded = json_decode($response, true);
    if (!is_array($decoded) || !isset($decoded['content']) || !is_array($decoded['content'])) {
        return cpms_render_resume_fallback_html($student);
    }

    $parts = [];
    foreach ($decoded['content'] as $contentPart) {
        if (($contentPart['type'] ?? '') === 'text') {
            $parts[] = (string) ($contentPart['text'] ?? '');
        }
    }

    $html = trim(implode("\n", $parts));
    return $html !== '' ? $html : cpms_render_resume_fallback_html($student);
}

function cpms_get_cached_resume(mysqli $conn, int $studentId, string $sourceHash): ?array
{
    $stmt = $conn->prepare(
        'SELECT * FROM resumes WHERE student_id = ? AND source_hash = ? LIMIT 1'
    );
    $stmt->bind_param('is', $studentId, $sourceHash);
    $stmt->execute();
    $resume = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();

    return $resume;
}

function cpms_save_resume(mysqli $conn, int $studentId, string $sourceHash, string $html, ?string $pdfPath = null): void
{
    $stmt = $conn->prepare(
        "INSERT INTO resumes (student_id, html_content, pdf_path, source_hash, generated_at)
         VALUES (?, ?, ?, ?, NOW())
         ON DUPLICATE KEY UPDATE html_content = VALUES(html_content), pdf_path = VALUES(pdf_path), source_hash = VALUES(source_hash), generated_at = NOW()"
    );
    $stmt->bind_param('isss', $studentId, $html, $pdfPath, $sourceHash);
    $stmt->execute();
    $stmt->close();
}

function cpms_generate_resume(mysqli $conn, array $student, bool $force = false): array
{
    $payload = cpms_resume_source_payload($student);
    $sourceHash = cpms_resume_source_hash($payload);
    if (!$force) {
        $cached = cpms_get_cached_resume($conn, (int) $student['id'], $sourceHash);
        if ($cached !== null) {
            return [
                'html' => (string) ($cached['html_content'] ?? ''),
                'pdf_path' => (string) ($cached['pdf_path'] ?? ''),
                'cached' => true,
                'generated_at' => $cached['generated_at'] ?? null,
                'source_hash' => $sourceHash,
            ];
        }
    }

    $html = cpms_call_claude_resume($payload);
    if ($html === null || trim($html) === '') {
        $html = cpms_render_resume_fallback_html($payload);
    }

    cpms_save_resume($conn, (int) $student['id'], $sourceHash, $html, null);

    return [
        'html' => $html,
        'pdf_path' => '',
        'cached' => false,
        'generated_at' => date('Y-m-d H:i:s'),
        'source_hash' => $sourceHash,
    ];
}

function cpms_can_access_student_resume(mysqli $conn, string $role, int $currentUserId, int $studentId): bool
{
    if ($role === 'admin') {
        return true;
    }

    if ($role === 'student') {
        $stmt = $conn->prepare('SELECT id FROM students WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->bind_param('ii', $studentId, $currentUserId);
        $stmt->execute();
        $allowed = (bool) $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $allowed;
    }

    if ($role === 'recruiter') {
        $stmt = $conn->prepare(
            "SELECT a.id
             FROM applications a
             JOIN job_drives j ON j.id = a.drive_id
             JOIN recruiters r ON r.id = j.recruiter_id
             WHERE a.student_id = ? AND r.user_id = ?
             LIMIT 1"
        );
        $stmt->bind_param('ii', $studentId, $currentUserId);
        $stmt->execute();
        $allowed = (bool) $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $allowed;
    }

    return false;
}

function cpms_resume_filename(array $student): string
{
    $rollNo = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) ($student['roll_number'] ?? 'student'));
    $name = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) ($student['full_name'] ?? 'resume'));
    return trim($rollNo . '_' . $name, '_') . '_Resume.pdf';
}
