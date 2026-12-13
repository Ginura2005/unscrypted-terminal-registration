<?php

function unscrypted_ascii_art(): string
{
    return <<<'EOT'
  _    _ _   _  _____  _____ _______     _______ _______ ______ _____  
 | |  | | \ | |/ ____|/ ____|  __ \ \   / /  __ \__   __|  ____|  __ \ 
 | |  | |  \| | (___ | |    | |__) \ \_/ /| |__) | | |  | |__  | |  | |
 | |  | | . ` |\___ \| |    |  _  / \   / |  ___/  | |  |  __| | |  | |
 | |__| | |\  |____) | |____| | \ \  | |  | |      | |  | |____| |__| |
  \____/|_| \_|_____/ \_____|_|  \_\ |_|  |_|      |_|  |______|_____/ 

EOT;
}

function unscrypted_marketing_payload(): array
{
    $ascii = unscrypted_ascii_art();
    return [
        ['action' => 'print', 'text' => 'Establishing uplink to wasteland relay...', 'color' => 'Green', 'speed' => 30, 'delay' => 1000],
        ['action' => 'print', 'text' => 'Signal locked. Routing through Sector-07.', 'color' => 'DarkGreen', 'speed' => 15, 'delay' => 800],
        ['action' => 'print', 'text' => 'Decrypting incoming transmission...', 'color' => 'Green', 'speed' => 20, 'delay' => 1500],
        ['action' => 'print', 'text' => '⚠ WARNING: PERIMETER BREACH — HOSTILE TRACE DETECTED', 'color' => 'Red', 'speed' => 40, 'delay' => 1500, 'beep' => true],
        ['action' => 'print', 'text' => 'Deploying counter-trace... [NEUTRALIZED]', 'color' => 'Green', 'speed' => 15, 'delay' => 1000],
        ['action' => 'print', 'text' => 'Loading survivor enrollment protocol...', 'color' => 'Green', 'speed' => 10, 'delay' => 800],
        ['action' => 'clear'],
        ['action' => 'print', 'text' => $ascii, 'color' => 'Cyan', 'speed' => 2, 'delay' => 1000],
        ['action' => 'print', 'text' => 'OPERATION   : UNSCRYPTED Hackathon', 'color' => 'White', 'speed' => 20, 'delay' => 500],
        ['action' => 'print', 'text' => 'CLEARANCE   : RESTRICTED — SURVIVORS ONLY', 'color' => 'Yellow', 'speed' => 20, 'delay' => 500],
        ['action' => 'print', 'text' => 'INTEL       : Confirmation and prep details will be transmitted to your email upon verification.', 'color' => 'Cyan', 'speed' => 20, 'delay' => 500],
        ['action' => 'print', 'text' => 'PROTOCOL    : INITIATE gap_register', 'color' => 'DarkGray', 'speed' => 20, 'delay' => 800],
        ['action' => 'print', 'text' => 'Scanning environment for threats...', 'color' => 'DarkGray', 'speed' => 30, 'delay' => 600],
        ['action' => 'print', 'text' => 'Opening secure enrollment channel...', 'color' => 'Green', 'speed' => 25, 'delay' => 600],
    ];
}

function unscrypted_color_map(): array
{
    return [
        'Green' => "\033[0;32m",
        'DarkGreen' => "\033[2;32m",
        'Red' => "\033[0;31m",
        'Cyan' => "\033[0;36m",
        'White' => "\033[1;37m",
        'Yellow' => "\033[1;33m",
        'DarkGray' => "\033[1;30m",
    ];
}
