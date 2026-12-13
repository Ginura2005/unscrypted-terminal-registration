<?php
$user_agent = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
if (strpos($user_agent, 'mozilla') !== false || strpos($user_agent, 'applewebkit') !== false || strpos($user_agent, 'safari') !== false) {
    if (strpos($user_agent, 'curl') === false && strpos($user_agent, 'powershell') === false && strpos($user_agent, 'wget') === false) {
        http_response_code(403);
        die('ERROR 403: Standard web protocols blocked. Secure terminal access required.');
    }
}
require __DIR__ . '/includes/payload.php';
$cfgPath = __DIR__ . '/config.php';
$apiBase = 'https://unscrypted.thegenerationalpha.com';
$cfg = [];
if (is_file($cfgPath)) {
    $cfg = require $cfgPath;
    $apiBase = $cfg['SITE_BASE'] ?? $apiBase;
}
$payload = unscrypted_marketing_payload();
$colors = unscrypted_color_map();
if (isset($_GET['os']) && $_GET['os'] === 'mac') {
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    ob_start();
    echo "#!/bin/bash\nclear\n";
    echo "type_line() {\n  text=\"\$1\"; color=\"\$2\"; speed=\"\$3\"; delay=\"\$4\"\n";
    echo "  printf \"%b\" \"\$color\"\n";
    echo "  if [ \"\$speed\" = \"0\" ]; then\n    printf \"%s\\n\" \"\$text\"\n  else\n";
    echo "    for (( i=0; i<\${#text}; i++ )); do\n      printf \"%s\" \"\${text:\$i:1}\"\n      sleep \"\$speed\"\n    done\n    printf \"\\n\"\n  fi\n";
    echo "  printf \"\\033[0m\"\n  sleep \"\$delay\"\n}\n\n";
    foreach ($payload as $cmd) {
        if ($cmd['action'] === 'clear') {
            echo "clear\n";
        } elseif ($cmd['action'] === 'print') {
            $text = escapeshellarg($cmd['text']);
            $color = $colors[$cmd['color']] ?? "\033[0m";
            $speed = isset($cmd['speed']) && $cmd['speed'] > 0 ? $cmd['speed'] / 1000 : '0';
            $delay = isset($cmd['delay']) && $cmd['delay'] > 0 ? $cmd['delay'] / 1000 : '0';
            if (!empty($cmd['beep'])) {
                echo "printf \"\\a\"\n";
            }
            echo "type_line $text \"$color\" \"$speed\" \"$delay\"\n";
        }
    }
    require __DIR__ . '/includes/mac_register.php';
    unscrypted_emit_mac_registration($apiBase, $cfg['REGISTRATION_DEADLINE'] ?? '', $cfg['SUPPORT_WHATSAPP'] ?? '', $cfg['SUPPORT_EMAIL'] ?? '');
    $script = ob_get_clean();
    echo str_replace(["\r\n", "\r"], "\n", $script);
    exit;
}
if (isset($_GET['format']) && $_GET['format'] === 'register_ps1') {
    header('Content-Type: text/plain; charset=utf-8');
    require __DIR__ . '/includes/win_register.ps1.php';
    unscrypted_emit_win_register_ps1($apiBase, $cfg['REGISTRATION_DEADLINE'] ?? '', $cfg['SUPPORT_WHATSAPP'] ?? '', $cfg['SUPPORT_EMAIL'] ?? '');
    exit;
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
$out = array_merge($payload, [
    ['action' => 'register', 'api_base' => $apiBase],
]);
echo json_encode($out);
