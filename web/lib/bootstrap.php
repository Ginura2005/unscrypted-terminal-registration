<?php

function unscrypted_config(): array
{
    static $cfg = null;
    if ($cfg !== null) {
        return $cfg;
    }
    $path = dirname(__DIR__) . '/config.php';
    if (!is_file($path)) {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'error' => 'Server configuration missing.']);
        exit;
    }
    $cfg = require $path;
    return $cfg;
}

function unscrypted_json_response(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function unscrypted_client_ip(): string
{
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        return $_SERVER['HTTP_CF_CONNECTING_IP'];
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function unscrypted_require_terminal_ua(): void
{
    $ua = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
    if (strpos($ua, 'mozilla') !== false && strpos($ua, 'curl') === false) {
        if (strpos($ua, 'applewebkit') !== false || strpos($ua, 'chrome') !== false || strpos($ua, 'safari') !== false) {
            if (!($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['token']))) {
                unscrypted_json_response(['ok' => false, 'error' => 'Terminal access required.'], 403);
            }
        }
    }
}

function unscrypted_read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}
