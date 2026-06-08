<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

handle_preflight();
header('Content-Type: application/json; charset=utf-8');

require_auth(null, true);

$request = get_request_json();
$message = trim((string) ($request['message'] ?? ''));

if ($message === '') {
    send_json(['status' => 'error', 'message' => 'Please enter a message first.'], 422);
}

$role = (string) ($_SESSION['role'] ?? 'student');
$systemPrompt = match ($role) {
    'admin' => 'You are the CPMS admin assistant. Help the placement officer with analytics, broadcasts, drive planning, approvals, and placement workflow questions.',
    'recruiter' => 'You are the CPMS recruiter assistant. Help recruiters with job descriptions, candidate evaluation, interview process design, and hiring communication.',
    default => 'You are the CPMS student assistant. Help students with resume improvement, placement preparation, aptitude, interviews, and career guidance.',
};

function ai_demo_reply(string $role, string $message): string
{
    $messageLower = strtolower($message);

    if (str_contains($messageLower, 'resume')) {
        return $role === 'student'
            ? 'Resume tip: keep one page, add quantified project outcomes, and place your top 5 skills near the top.'
            : 'Resume screening tip: shortlist profiles with strong project impact, relevant skills, and clear ownership.';
    }

    if (str_contains($messageLower, 'interview')) {
        return 'Interview prep tip: structure answers as Situation, Action, Result, and always connect your answer to the target role.';
    }

    if (str_contains($messageLower, 'job') || str_contains($messageLower, 'drive')) {
        return $role === 'recruiter'
            ? 'Try a role description with: responsibilities, required skills, CGPA threshold, branches eligible, and clear deadline.'
            : 'Check eligibility first, then apply early and tailor your resume summary to the role.';
    }

    return 'AI key is not configured yet, so demo mode is active. Add your key in `php/config.php` under `GEMINI_API_KEY` or `OPENAI_API_KEY` to enable live responses.';
}

function call_gemini(string $systemPrompt, string $message): ?string
{
    if (GEMINI_API_KEY === 'YOUR_GEMINI_API_KEY_HERE' || GEMINI_API_KEY === '') {
        return null;
    }

    $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=' . rawurlencode(GEMINI_API_KEY);
    $payload = [
        'contents' => [
            [
                'role' => 'user',
                'parts' => [
                    ['text' => $systemPrompt . "\n\nUser: " . $message],
                ],
            ],
        ],
        'generationConfig' => [
            'temperature' => 0.7,
            'maxOutputTokens' => 400,
        ],
    ];

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT => 30,
    ]);
    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200 || !$response) {
        return null;
    }

    $decoded = json_decode($response, true);
    return $decoded['candidates'][0]['content']['parts'][0]['text'] ?? null;
}

function call_openai(string $systemPrompt, string $message): ?string
{
    if (OPENAI_API_KEY === 'YOUR_OPENAI_API_KEY_HERE' || OPENAI_API_KEY === '') {
        return null;
    }

    $payload = [
        'model' => OPENAI_MODEL,
        'messages' => [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $message],
        ],
        'temperature' => 0.7,
        'max_tokens' => 400,
    ];

    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . OPENAI_API_KEY,
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT => 30,
    ]);
    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200 || !$response) {
        return null;
    }

    $decoded = json_decode($response, true);
    return $decoded['choices'][0]['message']['content'] ?? null;
}

$reply = null;
$providerUsed = AI_PROVIDER;

if (AI_PROVIDER === 'openai') {
    $reply = call_openai($systemPrompt, $message);
} else {
    $reply = call_gemini($systemPrompt, $message);
}

if ($reply === null || trim($reply) === '') {
    $reply = ai_demo_reply($role, $message);
    $providerUsed = 'demo';
}

send_json([
    'status' => 'success',
    'reply' => trim($reply),
    'provider' => $providerUsed,
]);
