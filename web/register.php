<?php
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/validation.php';
require __DIR__ . '/lib/rate_limit.php';
require __DIR__ . '/lib/apps_script.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    unscrypted_json_response(['ok' => false, 'error' => 'POST required.'], 405);
}
unscrypted_require_terminal_ua();
$cfg = unscrypted_config();
if ($err = unscrypted_rate_limit_check('register', (int) ($cfg['RATE_LIMIT_PER_IP_PER_HOUR'] ?? 30))) {
    unscrypted_json_response(['ok' => false, 'error' => $err], 429);
}
if (unscrypted_is_past_deadline()) {
    unscrypted_json_response(['ok' => false, 'error' => 'Registration closed. The deadline has passed.'], 403);
}
$body = unscrypted_read_json_body();
$validated = unscrypted_validate_registration_payload($body);
if (!$validated['ok']) {
    unscrypted_json_response([
        'ok' => false, 
        'error' => 'Validation error.',
        'errors' => $validated['errors']
    ], 400);
}
$result = unscrypted_apps_script_call('submit_registration', [
    'lead' => $validated['lead'],
    'members' => $validated['members'],
    'source' => $validated['source'],
    'site_base' => $cfg['SITE_BASE'] ?? '',
    'otp_expiry_minutes' => (int) ($cfg['OTP_EXPIRY_MINUTES'] ?? 20),
    'verify_path' => 'verify.php',
]);
if (empty($result['ok'])) {
    $code = 400;
    if (!empty($result['error']) && stripos($result['error'], 'already registered') !== false) {
        $code = 409;
    }
    if (!empty($result['error']) && stripos($result['error'], 'pending verification') !== false) {
        $code = 409;
    }
    if (!empty($result['pending']) && !empty($result['registration_id'])) {
        unscrypted_json_response([
            'ok' => false,
            'pending' => true,
            'registration_id' => $result['registration_id'],
            'error' => $result['error'] ?? 'Email pending verification.',
            'next' => 'verify_email',
        ], 409);
    }
    $errResp = [
        'ok' => false,
        'error' => $result['error'] ?? 'Registration failed.',
    ];
    if (!empty($result['debug'])) {
        $errResp['debug'] = $result['debug'];
    }
    unscrypted_json_response($errResp, $code);
}
unscrypted_json_response([
    'ok' => true,
    'registration_id' => $result['registration_id'] ?? null,
    'next' => 'verify_email',
    'message' => $result['message'] ?? 'Check your email for OTP and verification link.',
]);
