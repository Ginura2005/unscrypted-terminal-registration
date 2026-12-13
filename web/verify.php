<?php
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/rate_limit.php';
require __DIR__ . '/lib/apps_script.php';
$cfg = unscrypted_config();
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['token'])) {
    if ($err = unscrypted_rate_limit_check('verify_link', (int) ($cfg['RATE_LIMIT_PER_IP_PER_HOUR'] ?? 30))) {
        die('Rate limit exceeded. Try again later.');
    }
    $token = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $_GET['token']);
    $result = unscrypted_apps_script_call('confirm_verification', [
        'token' => $token,
        'via' => 'link',
    ]);
    header('Content-Type: text/html; charset=utf-8');
    if (!empty($result['ok'])) {
        $code = htmlspecialchars((string) ($result['completion_code'] ?? ''), ENT_QUOTES, 'UTF-8');
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
        echo '<title>UNSCRYPTED | Verified</title><style>body{background:#0c0c0c;color:#0f0;font-family:Courier New,monospace;';
        echo 'display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}';
        echo 'div{text-align:center;max-width:560px;padding:28px;border:1px solid #0f0}.code{font-size:1.5rem;color:#fff}</style></head><body><div>';
        echo '<h1>ACCESS GRANTED</h1><p>Email verified. Return to your terminal.</p>';
        if ($code !== '') {
            echo '<p>Completion code:</p><p class="code">' . $code . '</p>';
        }
        echo '<p>Registration complete.</p></div></body></html>';
        exit;
    }
    http_response_code(400);
    $err = htmlspecialchars((string) ($result['error'] ?? 'Invalid or expired link.'), ENT_QUOTES, 'UTF-8');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>UNSCRYPTED</title>';
    echo '<style>body{background:#0c0c0c;color:#f55;font-family:monospace;display:flex;align-items:center;justify-content:center;height:100vh}</style>';
    echo '</head><body><div><h1>VERIFICATION FAILED</h1><p>' . $err . '</p></div></body></html>';
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    unscrypted_json_response(['ok' => false, 'error' => 'POST or GET ?token= required.'], 405);
}
unscrypted_require_terminal_ua();
if ($err = unscrypted_rate_limit_check('verify', (int) ($cfg['RATE_LIMIT_PER_IP_PER_HOUR'] ?? 30))) {
    unscrypted_json_response(['ok' => false, 'error' => $err], 429);
}
$body = unscrypted_read_json_body();
$action = strtolower(trim((string) ($body['action'] ?? 'confirm')));
if ($action === 'resend') {
    $registrationId = trim((string) ($body['registration_id'] ?? ''));
    if ($registrationId === '') {
        unscrypted_json_response(['ok' => false, 'error' => 'registration_id required.'], 400);
    }
    $result = unscrypted_apps_script_call('send_verification', [
        'registration_id' => $registrationId,
        'resend' => true,
        'site_base' => $cfg['SITE_BASE'] ?? '',
        'otp_expiry_minutes' => (int) ($cfg['OTP_EXPIRY_MINUTES'] ?? 20),
        'cooldown_seconds' => (int) ($cfg['RESEND_COOLDOWN_SECONDS'] ?? 60),
        'verify_path' => 'verify.php',
    ]);
    if (empty($result['ok'])) {
        unscrypted_json_response(['ok' => false, 'error' => $result['error'] ?? 'Resend failed.'], 400);
    }
    unscrypted_json_response(['ok' => true, 'message' => $result['message'] ?? 'Verification email resent.']);
}
$registrationId = trim((string) ($body['registration_id'] ?? ''));
$otp = preg_replace('/\D/', '', (string) ($body['otp'] ?? ''));
$token = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($body['token'] ?? ''));
if ($registrationId === '') {
    unscrypted_json_response(['ok' => false, 'error' => 'registration_id required.'], 400);
}
if ($otp === '' && $token === '') {
    unscrypted_json_response(['ok' => false, 'error' => 'Provide otp or token.'], 400);
}
$result = unscrypted_apps_script_call('confirm_verification', [
    'registration_id' => $registrationId,
    'otp' => $otp,
    'token' => $token,
    'via' => 'terminal',
    'max_attempts' => (int) ($cfg['OTP_MAX_ATTEMPTS'] ?? 3),
]);
if (empty($result['ok'])) {
    $code = 400;
    if (!empty($result['locked'])) {
        $code = 423;
    }
    unscrypted_json_response([
        'ok' => false,
        'error' => $result['error'] ?? 'Verification failed.',
        'attempts_remaining' => $result['attempts_remaining'] ?? null,
        'locked' => !empty($result['locked']),
    ], $code);
}
    unscrypted_json_response([
        'ok' => true,
        'message' => $result['message'] ?? 'Registration verified. ACCESS GRANTED.',
        'registration_id' => $registrationId,
        'completion_code' => $result['completion_code'] ?? null,
    ]);
