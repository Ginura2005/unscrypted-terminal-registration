<?php
session_start();
require_once __DIR__ . '/../lib/bootstrap.php';
require_once __DIR__ . '/../lib/rate_limit.php';

$cfg = unscrypted_config();

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: ' . rtrim($cfg['SITE_BASE'], '/'));
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'POST required.']);
    exit;
}

$err = unscrypted_rate_limit_check('scanner', 100); // Allow 100 scans per hour per IP
if ($err) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Rate limit exceeded.']);
    exit;
}

$input = unscrypted_read_json_body();

// Staff PIN gate. The original build checked the PIN in browser JS only;
// this copy checks it here and keeps the result in the PHP session.
if (($input['action'] ?? '') === 'login') {
    $pin = (string) ($cfg['SCANNER_PIN'] ?? '');
    $ok = $pin !== '' && hash_equals($pin, (string) ($input['pin'] ?? ''));
    if ($ok) {
        session_regenerate_id(true);
        $_SESSION['scanner_auth'] = true;
    }
    echo json_encode(['ok' => $ok]);
    exit;
}
if (empty($_SESSION['scanner_auth'])) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Scanner login required.']);
    exit;
}

if (empty($input['registration_id'])) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid data. registration_id required.']);
    exit;
}

$payload = [
    'action' => 'mark_attendance',
    'registration_id' => $input['registration_id'],
    'name' => $input['name'] ?? 'Participant',
    'registration_secret' => $cfg['REGISTRATION_SECRET']
];

$ch = curl_init($cfg['APPS_SCRIPT_URL']);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($error) {
    http_response_code(502);
    echo json_encode(['ok' => false, 'error' => 'Server communication error.']);
    exit;
}

$responseData = json_decode($response, true);
if (is_array($responseData)) {
    http_response_code(200);
    echo json_encode($responseData);
} else {
    http_response_code(502);
    echo json_encode(['ok' => false, 'error' => 'Invalid response from upstream.']);
}
