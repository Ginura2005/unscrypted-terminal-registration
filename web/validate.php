<?php
$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
$allowed = ['curl', 'PowerShell', 'GAP-Terminal'];
$isAllowed = false;
foreach ($allowed as $agent) {
    if (stripos($ua, $agent) !== false) { $isAllowed = true; break; }
}
if (!$isAllowed) { http_response_code(403); die("ERROR 403: Terminal access only."); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die("ERROR 405: Method not allowed.");
}
require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/lib/rate_limit.php';

$err = unscrypted_rate_limit_check('validate', 20); // 20 attempts per hour per IP
if ($err) {
    http_response_code(429);
    die("LOCKED");
}
// The access code is the answer to the Base64 puzzle printed by u.sh / u.ps1.
$cfg = unscrypted_config();
$correct = strtoupper(trim((string) ($cfg['ACCESS_CODE'] ?? '')));
$submitted = strtoupper(trim($_POST['code'] ?? ''));
if ($correct !== '' && hash_equals($correct, $submitted)) {
    echo "VALID";
} else {
    sleep(2);
    echo "INVALID";
}
