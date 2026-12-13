<?php

function unscrypted_apps_script_call(string $action, array $payload): array
{
    $cfg = unscrypted_config();
    $url = $cfg['APPS_SCRIPT_URL'] ?? '';
    if ($url === '' || strpos($url, 'PLACEHOLDER') !== false) {
        return ['ok' => false, 'error' => 'Registration backend not configured. Set APPS_SCRIPT_URL in config.php.'];
    }

    $body = json_encode(array_merge([
        'action' => $action,
        'registration_secret' => $cfg['REGISTRATION_SECRET'] ?? '',
    ], $payload));
    if (!function_exists('curl_init')) {
        // Fallback for local environments without php-curl extension.
        // Google Apps Script does 302 redirects. curl -L re-POSTs which fails.
        // Two-step: POST to get redirect URL, then GET it.
        $tmpFile = tempnam(sys_get_temp_dir(), 'gap_');
        file_put_contents($tmpFile, $body);

        $curlBin = PHP_OS_FAMILY === 'Windows' ? 'curl.exe' : 'curl';
        $secret = $cfg['REGISTRATION_SECRET'] ?? '';

        // Step 1: POST and capture redirect headers
        $args1 = [
            $curlBin, '-sS', '-D', '-', '-o', (PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null'),
            '--max-time', '30',
            '-X', 'POST',
            '-H', 'Content-Type: application/json',
            '-H', 'X-Registration-Secret: ' . $secret,
            '--data-binary', '@' . $tmpFile,
            $url
        ];

        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $proc = proc_open($args1, $descriptors, $pipes);
        if (!is_resource($proc)) {
            @unlink($tmpFile);
            return ['ok' => false, 'error' => 'Unable to launch curl for registration.'];
        }
        fclose($pipes[0]);
        $headers = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($proc);
        @unlink($tmpFile);

        // Extract redirect URL
        $redirectUrl = '';
        if (preg_match('/Location:\s*(\S+)/i', $headers, $m)) {
            $redirectUrl = trim($m[1]);
        }

        if (!$redirectUrl) {
            return ['ok' => false, 'error' => 'Registration service did not return a redirect.'];
        }

        // Step 2: GET the redirect URL to get the actual JSON response
        $args2 = [$curlBin, '-sS', '--max-time', '30', $redirectUrl];
        $proc2 = proc_open($args2, $descriptors, $pipes2);
        if (!is_resource($proc2)) {
            return ['ok' => false, 'error' => 'Unable to follow registration redirect.'];
        }
        fclose($pipes2[0]);
        $raw = stream_get_contents($pipes2[1]);
        $stderr2 = stream_get_contents($pipes2[2]);
        fclose($pipes2[1]);
        fclose($pipes2[2]);
        $exitCode2 = proc_close($proc2);

        if ($exitCode2 !== 0 || $raw === '') {
            return ['ok' => false, 'error' => 'Unable to reach registration service: ' . trim($stderr2 ?: 'curl exit code ' . $exitCode2)];
        }
    } else {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'X-Registration-Secret: ' . ($cfg['REGISTRATION_SECRET'] ?? ''),
        ]);

        $raw = curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            return ['ok' => false, 'error' => 'Unable to reach registration service: ' . $error];
        }

        if ($httpCode >= 400) {
            return ['ok' => false, 'error' => "Registration service returned status $httpCode."];
        }
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        return ['ok' => false, 'error' => 'Invalid JSON from registration service.'];
    }
    return $data;
}
