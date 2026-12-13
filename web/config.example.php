<?php
/**
 * Copy to config.php (same folder) and fill in values. config.php is gitignored
 * and blocked from the web by .htaccess.
 *
 * Every value can also come from an environment variable of the same name,
 * which is handy for `php -S` on a laptop. See ../.env.example.
 */
$env = static function (string $name, $default = '') {
    $v = getenv($name);
    return ($v === false || $v === '') ? $default : $v;
};

return [
    // Google Apps Script web app URL (Deploy > Web app > URL ending in /exec)
    'APPS_SCRIPT_URL' => $env('APPS_SCRIPT_URL'),
    // Shared secret. Must match the REGISTRATION_SECRET Script Property.
    'REGISTRATION_SECRET' => $env('REGISTRATION_SECRET'),
    // Public base URL of this site, no trailing slash
    'SITE_BASE' => $env('SITE_BASE', 'http://localhost:8000'),

    // Answer to the Base64 gate. Must match the text encoded in u.sh / u.ps1 / signal.php.
    'ACCESS_CODE' => $env('ACCESS_CODE'),

    // Overlord event-day control panel login
    'OVERLORD_PIN' => $env('OVERLORD_PIN'),
    'OVERLORD_MASTER_PASSWORD' => $env('OVERLORD_MASTER_PASSWORD'),

    // Check-in scanner (/scanner/) staff PIN, 4 digits
    'SCANNER_PIN' => $env('SCANNER_PIN'),

    // Shown on terminal error / success screens
    'SUPPORT_EMAIL' => $env('SUPPORT_EMAIL'),
    'SUPPORT_WHATSAPP' => $env('SUPPORT_WHATSAPP'),

    'OTP_EXPIRY_MINUTES' => (int) $env('OTP_EXPIRY_MINUTES', 20),
    'OTP_MAX_ATTEMPTS' => (int) $env('OTP_MAX_ATTEMPTS', 3),
    'RESEND_COOLDOWN_SECONDS' => (int) $env('RESEND_COOLDOWN_SECONDS', 60),
    'RATE_LIMIT_PER_IP_PER_HOUR' => (int) $env('RATE_LIMIT_PER_IP_PER_HOUR', 30),
    // 'YYYY-MM-DD HH:MM:SS' in the server timezone. Empty means no deadline.
    'REGISTRATION_DEADLINE' => $env('REGISTRATION_DEADLINE'),
];
