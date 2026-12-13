<?php

function unscrypted_rate_limit_check(string $bucket, int $maxPerHour): ?string
{
    $dir = dirname(__DIR__) . '/data/ratelimit';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $ip = preg_replace('/[^a-zA-Z0-9._-]/', '_', unscrypted_client_ip());
    $file = $dir . '/' . $bucket . '_' . $ip . '.json';
    $now = time();

    // Simple cleanup: delete files older than 24h (1 in 10 chance)
    if (rand(1, 10) === 1) {
        foreach (glob($dir . '/*.json') as $f) {
            if ($now - filemtime($f) > 86400) {
                @unlink($f);
            }
        }
    }
    $window = 3600;
    $entries = [];
    if (is_file($file)) {
        $decoded = json_decode((string) file_get_contents($file), true);
        if (is_array($decoded)) {
            $entries = $decoded;
        }
    }
    $entries = array_values(array_filter($entries, static fn($t) => is_int($t) && ($now - $t) < $window));
    if (count($entries) >= $maxPerHour) {
        return 'Rate limit exceeded. Try again later.';
    }
    $entries[] = $now;
    file_put_contents($file, json_encode($entries), LOCK_EX);
    return null;
}
