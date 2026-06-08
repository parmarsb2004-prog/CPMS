<?php
declare(strict_types=1);

define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'cpms_db');
define('DB_PORT', 3306);

define('APP_NAME', 'CPMS Portal');
define('APP_BASE_URL', '/UVPCE');
define('CPMS_PRIMARY_ADMIN_EMAIL', 'admin@uvpce.ac.in');

/*
|--------------------------------------------------------------------------
| AI Provider Configuration
|--------------------------------------------------------------------------
| Add your API key here before the presentation if you want live AI output.
| Example:
|   define('AI_PROVIDER', 'gemini');
|   define('GEMINI_API_KEY', 'your-real-key-here');
|
| Supported providers:
|   - 'gemini'
|   - 'openai'
*/
define('AI_PROVIDER', 'gemini');
define('GEMINI_API_KEY', 'YOUR_GEMINI_API_KEY_HERE');
define('OPENAI_API_KEY', 'YOUR_OPENAI_API_KEY_HERE');
define('OPENAI_MODEL', 'gpt-4o-mini');

function ensure_directory(string $path): void
{
    if (!is_dir($path)) {
        mkdir($path, 0777, true);
    }
}

function app_storage_path(string $subPath = ''): string
{
    $base = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage';
    ensure_directory($base);

    if ($subPath === '') {
        return $base;
    }

    $fullPath = $base . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $subPath);
    ensure_directory(dirname($fullPath));

    return $fullPath;
}

function bootstrap_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $sessionDir = app_storage_path('sessions');
    ensure_directory($sessionDir);

    if (session_save_path() !== $sessionDir) {
        session_save_path($sessionDir);
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');

    session_start();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

bootstrap_session();

function get_db_connection(): mysqli
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        $conn->set_charset('utf8mb4');

        // Global Auto-Migration Check
        static $migrated = false;
        if (!$migrated) {
            $migrated = true;
            require_once __DIR__ . '/db_migration.php';
        }

        return $conn;
    } catch (mysqli_sql_exception $exception) {
        $message = 'MySQL connection failed. Ensure Apache/MySQL are running in XAMPP and DB "' . DB_NAME . '" exists.';

        if (expects_json()) {
            send_json(['status' => 'error', 'message' => $message], 500);
        }

        http_response_code(500);
        die(
            "<div style='font-family:sans-serif;max-width:720px;margin:40px auto;padding:20px;border:1px solid #fca5a5;background:#fff1f2;color:#7f1d1d;border-radius:14px;'>
                <h2 style='margin-top:0;'>Database Connection Error</h2>
                <p>{$message}</p>
                <p><strong>Technical message:</strong> " . htmlspecialchars($exception->getMessage()) . "</p>
            </div>"
        );
    }
}

function expects_json(): bool
{
    $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
    $requestedWith = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));

    return str_contains($accept, 'application/json')
        || str_contains($contentType, 'application/json')
        || $requestedWith === 'xmlhttprequest'
        || isset($_GET['action']);
}

function send_json(array $payload, int $statusCode = 200): void
{
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }

    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function handle_preflight(): void
{
    if (!headers_sent()) {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');
        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

function get_request_json(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function sanitize_input(?string $value): string
{
    return trim((string) $value);
}

function validate_password(string $password): bool
{
    return (bool) preg_match('/^[A-Z](?=.*[!@#$%^&*()_+\-=\[\]{};\':"\\|,.<>\/?]).{7,}$/', $password);
}

function validate_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function get_request_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
}

function check_rate_limit(string $identifier): bool
{
    $conn = get_db_connection();
    $ip = get_request_ip();

    $stmt = $conn->prepare(
        "SELECT COUNT(*) AS attempt_count
         FROM login_attempts
         WHERE (identifier = ? OR ip_address = ?)
           AND attempt_time > (NOW() - INTERVAL 15 MINUTE)"
    );
    $stmt->bind_param('ss', $identifier, $ip);
    $stmt->execute();
    $count = (int) ($stmt->get_result()->fetch_assoc()['attempt_count'] ?? 0);
    $stmt->close();
    $conn->close();

    return $count < 10;
}

function record_login_attempt(string $identifier): void
{
    $conn = get_db_connection();
    $ip = get_request_ip();
    $stmt = $conn->prepare('INSERT INTO login_attempts (identifier, ip_address) VALUES (?, ?)');
    $stmt->bind_param('ss', $identifier, $ip);
    $stmt->execute();
    $stmt->close();
    $conn->close();
}

function clear_login_attempts(string $identifier): void
{
    $conn = get_db_connection();
    $ip = get_request_ip();
    $stmt = $conn->prepare('DELETE FROM login_attempts WHERE identifier = ? OR ip_address = ?');
    $stmt->bind_param('ss', $identifier, $ip);
    $stmt->execute();
    $stmt->close();
    $conn->close();
}

function add_notification(int $userId, string $title, string $message, string $type = 'Job', string $link = '#'): void
{
    $conn = get_db_connection();
    $stmt = $conn->prepare(
        'INSERT INTO notifications (user_id, title, message, notif_type, link) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('issss', $userId, $title, $message, $type, $link);
    $stmt->execute();
    $stmt->close();
    $conn->close();
}

function require_auth(?string $role = null, bool $json = true): void
{
    if (empty($_SESSION['user_id']) || empty($_SESSION['role'])) {
        if ($json || expects_json()) {
            send_json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        header('Location: ../login.php');
        exit;
    }

    if ($role !== null && $_SESSION['role'] !== $role) {
        if ($json || expects_json()) {
            send_json(['status' => 'error', 'message' => 'Forbidden'], 403);
        }

        header('Location: ../login.php');
        exit;
    }
}

function verify_csrf(?string $token): void
{
    if (!$token || !hash_equals((string) ($_SESSION['csrf_token'] ?? ''), $token)) {
        send_json(['status' => 'error', 'message' => 'Security token mismatch. Refresh and try again.'], 419);
    }
}

function branch_alias_map(): array
{
    return [
        'CS' => 'Computer Science',
        'CSE' => 'Computer Science',
        'COMPUTER SCIENCE' => 'Computer Science',
        'IT' => 'Information Technology',
        'INFORMATION TECHNOLOGY' => 'Information Technology',
        'MECH' => 'Mechanical Engineering',
        'MECHANICAL' => 'Mechanical Engineering',
        'MECHANICAL ENGINEERING' => 'Mechanical Engineering',
        'CIVIL' => 'Civil Engineering',
        'CIVIL ENGINEERING' => 'Civil Engineering',
        'EE' => 'Electrical Engineering',
        'ELECTRICAL' => 'Electrical Engineering',
        'ELECTRICAL ENGINEERING' => 'Electrical Engineering',
        'EC' => 'Electronics Engineering',
        'ECE' => 'Electronics Engineering',
        'ELECTRONICS' => 'Electronics Engineering',
        'ELECTRONICS ENGINEERING' => 'Electronics Engineering',
    ];
}

function normalize_branch(?string $branch): string
{
    $branch = trim((string) $branch);
    if ($branch === '') {
        return '';
    }

    $map = branch_alias_map();
    $upper = strtoupper($branch);

    return $map[$upper] ?? $branch;
}

function branch_variants(?string $branch): array
{
    $normalized = normalize_branch($branch);
    if ($normalized === '') {
        return [];
    }

    $map = branch_alias_map();
    $variants = [$normalized];

    foreach ($map as $alias => $fullName) {
        if ($fullName === $normalized) {
            $variants[] = $alias;
        }
    }

    return array_values(array_unique($variants));
}

function short_branch(?string $branch): string
{
    $normalized = normalize_branch($branch);
    $reverse = [
        'Computer Science' => 'CS',
        'Information Technology' => 'IT',
        'Mechanical Engineering' => 'Mech',
        'Civil Engineering' => 'Civil',
        'Electrical Engineering' => 'EE',
        'Electronics Engineering' => 'EC',
    ];

    return $reverse[$normalized] ?? ($normalized !== '' ? $normalized : 'N/A');
}

function decode_json_field($value, array $default = []): array
{
    if (is_array($value)) {
        return $value;
    }

    if (!is_string($value) || trim($value) === '') {
        return $default;
    }

    $decoded = json_decode($value, true);
    return is_array($decoded) ? $decoded : $default;
}

function current_user_redirect(string $role): string
{
    return match ($role) {
        'admin' => '../admin-dashboard.php',
        'recruiter' => '../recruiter-dashboard.php',
        default => '../student-dashboard.php',
    };
}

require_once __DIR__ . '/cpms_core.php';
?>
