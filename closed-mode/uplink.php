<?php
$user_agent = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
if (strpos($user_agent, 'mozilla') !== false || strpos($user_agent, 'applewebkit') !== false || strpos($user_agent, 'safari') !== false) {
    if (strpos($user_agent, 'curl') === false && strpos($user_agent, 'powershell') === false && strpos($user_agent, 'wget') === false) {
        http_response_code(403);
        die('ERROR 403: Standard web protocols blocked. Secure terminal access required.');
    }
}

if (isset($_GET['os']) && $_GET['os'] === 'mac') {
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    echo <<<'BASH'
#!/bin/bash
clear
echo ""
echo -e "\033[0;31m  +==========================================================+\033[0m"
echo -e "\033[0;31m  |  \033[1;31mEMERGENCY VAL-07 SECURE SHIELD INITIATED\033[0;31m                |\033[0m"
echo -e "\033[0;31m  +==========================================================+\033[0m"
sleep 0.6
echo ""
echo -e "\033[1;31m  [!] Blast Doors : PERMANENTLY SEALED\033[0m"
sleep 0.4
echo -e "\033[1;31m  [!] Airlock     : DEPRESSURIZED & LOCKED\033[0m"
sleep 0.4
echo -e "\033[0;32m  [+] Status      : BIO-SIGNATURE ENROLLMENT COMPLETED\033[0m"
sleep 0.5
echo -e "\033[0;32m  [+] Oxygen      : Internal Loop Stabilized\033[0m"
sleep 0.7
echo ""
echo -e "\033[1;30m  -----------------------------------------------------------\033[0m"
echo ""
echo -e "\033[1;33m  Survivor enrollment window has EXPIRED.\033[0m"
echo -e "\033[1;33m  The surface breach mission has moved to staging phase.\033[0m"
echo ""
echo -e "\033[1;37m  No further biological signatures can be admitted into vault.\033[0m"
echo ""
echo -e "\033[1;30m  -----------------------------------------------------------\033[0m"
echo ""
echo -e "\033[0;32m  [*] Clearance passes (Access QR codes) are locked in database.\033[0m"
echo -e "\033[0;32m  [*] Breach Sequence countdown active. Airlock open time:\033[0m"
echo ""
echo -e "\033[0;36m      SUNDAY, MAY 24TH, 2026 @ 09:00 AM (IST)\033[0m"
echo -e "\033[0;36m      Location: SquareHub Bunker Entrance (Colombo)\033[0m"
echo ""
echo -e "\033[1;30m  -----------------------------------------------------------\033[0m"
echo -e "\033[1;30m  // TRANSMISSION ORIGIN: SECTOR-07 WASTELAND RELAY\033[0m"
echo -e "\033[1;30m  // LAST AUTHENTICATED BROADCAST — END OF LINE.\033[0m"
echo ""
read -r -p "Press Enter to exit..." _ < /dev/tty
clear
BASH;
    exit;
}

if (isset($_GET['format']) && $_GET['format'] === 'register_ps1') {
    header('Content-Type: text/plain; charset=utf-8');
    echo <<<'PS1'
Write-Host ""
Write-Host "  +==========================================================+" -ForegroundColor DarkRed
Write-Host "  |  " -NoNewline -ForegroundColor DarkRed
Write-Host "EMERGENCY VAL-07 SECURE SHIELD INITIATED" -NoNewline -ForegroundColor Red
Write-Host "             |" -ForegroundColor DarkRed
Write-Host "  +==========================================================+" -ForegroundColor DarkRed
Start-Sleep -Milliseconds 600
Write-Host ""
Write-Host "  [!] Blast Doors : PERMANENTLY SEALED" -ForegroundColor Red
Start-Sleep -Milliseconds 400
Write-Host "  [!] Airlock     : DEPRESSURIZED & LOCKED" -ForegroundColor Red
Start-Sleep -Milliseconds 400
Write-Host "  [+] Status      : BIO-SIGNATURE ENROLLMENT COMPLETED" -ForegroundColor Green
Start-Sleep -Milliseconds 500
Write-Host "  [+] Oxygen      : Internal Loop Stabilized" -ForegroundColor Green
Start-Sleep -Milliseconds 700
Write-Host ""
Write-Host "  -----------------------------------------------------------" -ForegroundColor DarkGray
Write-Host ""
Write-Host "  Survivor enrollment window has EXPIRED." -ForegroundColor Yellow
Write-Host "  The surface breach mission has moved to staging phase." -ForegroundColor Yellow
Write-Host ""
Write-Host "  No further biological signatures can be admitted into vault." -ForegroundColor White
Write-Host ""
Write-Host "  -----------------------------------------------------------" -ForegroundColor DarkGray
Write-Host ""
Write-Host "  [*] Clearance passes (Access QR codes) are locked in database." -ForegroundColor Green
Write-Host "  [*] Breach Sequence countdown active. Airlock open time:" -ForegroundColor Green
Write-Host ""
Write-Host "      SUNDAY, MAY 24TH, 2026 @ 09:00 AM (IST)" -ForegroundColor Cyan
Write-Host "      Location: SquareHub Bunker Entrance (Colombo)" -ForegroundColor Cyan
Write-Host ""
Write-Host "  -----------------------------------------------------------" -ForegroundColor DarkGray
Write-Host "  // TRANSMISSION ORIGIN: SECTOR-07 WASTELAND RELAY" -ForegroundColor DarkGray
Write-Host "  // LAST AUTHENTICATED BROADCAST — END OF LINE." -ForegroundColor DarkGray
Write-Host ""
Read-Host "Press Enter to exit"
PS1;
    exit;
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

$out = [
    ['action' => 'clear'],
    ['action' => 'print', 'text' => 'Establishing uplink to wasteland relay...', 'color' => 'Green', 'speed' => 30, 'delay' => 600],
    ['action' => 'print', 'text' => 'Signal locked. Routing through Sector-07.', 'color' => 'DarkGreen', 'speed' => 15, 'delay' => 500],
    ['action' => 'print', 'text' => '⚠ WARNING: SHIELD SHUTDOWN IN PROGRESS', 'color' => 'Red', 'speed' => 45, 'delay' => 1000, 'beep' => true],
    ['action' => 'print', 'text' => 'Blast doors are fully sealed. External streams closed.', 'color' => 'Red', 'speed' => 20, 'delay' => 800],
    ['action' => 'print', 'text' => 'Secure registration channel: DEACTIVATED.', 'color' => 'Yellow', 'speed' => 20, 'delay' => 500],
    ['action' => 'print', 'text' => 'No further operative admission permitted.', 'color' => 'Yellow', 'speed' => 20, 'delay' => 800],
    ['action' => 'print', 'text' => 'Detonation timer aligns on May 24th, 2026, 09:00 AM IST.', 'color' => 'White', 'speed' => 20, 'delay' => 1000],
];

echo json_encode($out);
