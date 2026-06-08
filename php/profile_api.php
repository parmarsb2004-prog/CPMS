<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/migrations.php';

checkStudentAuth();

$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    send_json(['success' => false, 'message' => 'Unauthorized'], 401);
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    getStudentProfile($user_id);
} elseif ($method === 'POST') {
    saveStudentProfile($user_id, true);
} elseif ($method === 'PUT') {
    saveStudentProfile($user_id, false);
} else {
    send_json(['success' => false, 'message' => 'Method not allowed'], 405);
}

/**
 * Get student profile with completion status
 */
function getStudentProfile(int $user_id): void
{
    try {
        $conn = get_db_connection();

        $stmt = $conn->prepare('SELECT * FROM student_profiles WHERE user_id = ?');
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            send_json([
                'success' => true,
                'data' => null,
                'profile_completed' => false,
                'completion_percentage' => 0
            ]);
            return;
        }

        $profile = $result->fetch_assoc();

        // Parse JSON fields
        $profile['skills'] = $profile['skills'] ? json_decode($profile['skills'], true) : [];
        $profile['achievements'] = $profile['achievements'] ? json_decode($profile['achievements'], true) : [];
        $profile['certifications'] = $profile['certifications'] ? json_decode($profile['certifications'], true) : [];
        $profile['extra_curricular'] = $profile['extra_curricular'] ? json_decode($profile['extra_curricular'], true) : [];
        $profile['projects'] = $profile['projects'] ? json_decode($profile['projects'], true) : [];

        // Clean sensitive data
        unset($profile['profile_photo']);

        send_json([
            'success' => true,
            'data' => $profile,
            'profile_completed' => (bool)$profile['profile_completed'],
            'completion_percentage' => (int)$profile['completion_percentage']
        ]);

    } catch (Exception $e) {
        error_log('Get profile error: ' . $e->getMessage());
        send_json(['success' => false, 'message' => 'Failed to fetch profile'], 500);
    }
}

/**
 * Save or update student profile
 */
function saveStudentProfile(int $user_id, bool $is_draft): void
{
    try {
        $conn = get_db_connection();

        $data = json_decode(file_get_contents('php://input'), true) ?? [];

        $full_name = trim($data['full_name'] ?? '');
        $phone = trim($data['phone'] ?? '');
        $dob = trim($data['dob'] ?? '');
        $gender = trim($data['gender'] ?? '');
        $city = trim($data['city'] ?? '');
        $state = trim($data['state'] ?? '');
        $pincode = trim($data['pincode'] ?? '');
        $college_name = trim($data['college_name'] ?? '');
        $branch = trim($data['branch'] ?? '');
        $roll_number = trim($data['roll_number'] ?? '');
        $cgpa = $data['cgpa'] !== '' && $data['cgpa'] !== null ? (float)$data['cgpa'] : null;
        $current_year = isset($data['current_year']) && $data['current_year'] !== '' ? (int)$data['current_year'] : null;
        $current_semester = isset($data['current_semester']) && $data['current_semester'] !== '' ? (int)$data['current_semester'] : null;
        $tenth_percent = $data['tenth_percent'] !== '' && $data['tenth_percent'] !== null ? (float)$data['tenth_percent'] : null;
        $twelfth_percent = $data['twelfth_percent'] !== '' && $data['twelfth_percent'] !== null ? (float)$data['twelfth_percent'] : null;
        $backlogs = isset($data['backlogs']) ? (int)$data['backlogs'] : 0;
        $year_of_passing = trim($data['year_of_passing'] ?? '');
        $skills = isset($data['skills']) && is_array($data['skills']) ? json_encode($data['skills']) : null;
        $summary = trim($data['summary'] ?? '');
        $linkedin_url = trim($data['linkedin_url'] ?? '');
        $github_url = trim($data['github_url'] ?? '');
        $portfolio_url = trim($data['portfolio_url'] ?? '');
        $availability = trim($data['availability'] ?? 'Available');
        $achievements = isset($data['achievements']) && is_array($data['achievements']) ? json_encode($data['achievements']) : null;
        $certifications = isset($data['certifications']) && is_array($data['certifications']) ? json_encode($data['certifications']) : null;
        $extra_curricular = isset($data['extra_curricular']) && is_array($data['extra_curricular']) ? json_encode($data['extra_curricular']) : null;
        $projects = isset($data['projects']) && is_array($data['projects']) ? json_encode($data['projects']) : null;

        // Calculate completion percentage
        $completion_percentage = calculateCompletionPercentage(array_filter([
            $full_name,
            $phone,
            $dob,
            $gender,
            $city,
            $state,
            $pincode,
            $college_name,
            $branch,
            $roll_number,
            $cgpa,
            $current_year,
            $current_semester,
            $tenth_percent,
            $twelfth_percent,
            $backlogs,
            $skills,
            $summary,
            $linkedin_url,
            $github_url,
            $portfolio_url,
            $achievements,
            $certifications,
            $extra_curricular,
            $projects
        ]));

        // Determine if profile should be marked complete
        $profile_completed = !$is_draft && $completion_percentage >= 80;

        // Check if profile exists
        $check_stmt = $conn->prepare('SELECT id FROM student_profiles WHERE user_id = ?');
        $check_stmt->bind_param('i', $user_id);
        $check_stmt->execute();
        $profile_exists = $check_stmt->get_result()->num_rows > 0;

        if ($profile_exists) {
            // Update
            $sql = 'UPDATE student_profiles SET 
                full_name = ?, phone = ?, dob = ?, gender = ?, city = ?, state = ?, pincode = ?,
                college_name = ?, branch = ?, roll_number = ?, cgpa = ?, current_year = ?, 
                current_semester = ?, tenth_percent = ?, twelfth_percent = ?, backlogs = ?, 
                year_of_passing = ?, skills = ?, summary = ?, linkedin_url = ?, github_url = ?, 
                portfolio_url = ?, availability = ?, achievements = ?, certifications = ?, 
                extra_curricular = ?, projects = ?, profile_completed = ?, completion_percentage = ?
                WHERE user_id = ?';

            $stmt = $conn->prepare($sql);
            $stmt->bind_param(
                'sssssssssssiiiiisssssssssii',
                $full_name, $phone, $dob, $gender, $city, $state, $pincode,
                $college_name, $branch, $roll_number, $cgpa, $current_year,
                $current_semester, $tenth_percent, $twelfth_percent, $backlogs,
                $year_of_passing, $skills, $summary, $linkedin_url, $github_url,
                $portfolio_url, $availability, $achievements, $certifications,
                $extra_curricular, $projects, $profile_completed, $completion_percentage, $user_id
            );
        } else {
            // Insert
            $sql = 'INSERT INTO student_profiles 
                (user_id, full_name, phone, dob, gender, city, state, pincode, college_name, branch, 
                roll_number, cgpa, current_year, current_semester, tenth_percent, twelfth_percent, 
                backlogs, year_of_passing, skills, summary, linkedin_url, github_url, portfolio_url, 
                availability, achievements, certifications, extra_curricular, projects, 
                profile_completed, completion_percentage)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';

            $stmt = $conn->prepare($sql);
            $stmt->bind_param(
                'isssssssssddiiiiisssssssssii',
                $user_id, $full_name, $phone, $dob, $gender, $city, $state, $pincode,
                $college_name, $branch, $roll_number, $cgpa, $current_year,
                $current_semester, $tenth_percent, $twelfth_percent, $backlogs,
                $year_of_passing, $skills, $summary, $linkedin_url, $github_url,
                $portfolio_url, $availability, $achievements, $certifications,
                $extra_curricular, $projects, $profile_completed, $completion_percentage
            );
        }

        if (!$stmt->execute()) {
            throw new Exception('Database error: ' . $stmt->error);
        }

        send_json([
            'success' => true,
            'message' => $is_draft ? 'Draft saved successfully' : 'Profile submitted successfully',
            'profile_completed' => $profile_completed,
            'completion_percentage' => $completion_percentage
        ]);

    } catch (Exception $e) {
        error_log('Save profile error: ' . $e->getMessage());
        send_json(['success' => false, 'message' => 'Failed to save profile: ' . $e->getMessage()], 500);
    }
}

/**
 * Calculate profile completion percentage based on filled fields
 */
function calculateCompletionPercentage(array $filled_fields): int
{
    $total_fields = 26;
    $filled_count = count(array_filter($filled_fields, fn($v) => $v !== '' && $v !== null));
    return min(100, (int)round(($filled_count / $total_fields) * 100));
}

function send_json(array $data, int $status_code = 200): void
{
    http_response_code($status_code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}
