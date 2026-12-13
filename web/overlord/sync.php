<?php
session_start();

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$stateFile = __DIR__ . '/data/event_state.json';

// Ensure data directory and default state exist
if (!file_exists(dirname($stateFile))) {
    mkdir(dirname($stateFile), 0755, true);
}
if (!file_exists($stateFile)) {
    $defaultState = [
        "screens" => [
            "main" => ["mode" => "intro", "slide_index" => 0],
            "overlord" => ["mode" => "intro", "slide_index" => 0]
        ],
        "timer_active" => false,
        "timer_start_time" => 0,
        "timer_duration" => 600,
        "timer_elapsed" => 0,
        "timer_mode" => "countdown",
        "active_challenge" => "perimeter_check",
        "custom_announcement" => "",
        "alarm_active" => false,
        "update_timestamp" => round(microtime(true) * 1000)
    ];
    file_put_contents($stateFile, json_encode($defaultState, JSON_PRETTY_PRINT));
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $clientTs = isset($_GET['ts']) ? (float)$_GET['ts'] : 0;
    
    // Read state from disk
    $fileData = file_get_contents($stateFile);
    $state = json_decode($fileData, true);
    
    $serverTs = isset($state['update_timestamp']) ? (float)$state['update_timestamp'] : 0;
    
    // Bandwidth saving check: if client already has the latest state timestamp, send light response
    if ($clientTs > 0 && abs($clientTs - $serverTs) < 1) {
        echo json_encode(["status" => "unchanged", "update_timestamp" => $serverTs]);
        exit;
    }
    
    echo $fileData;
    exit;
}

if ($method === 'POST') {
    if (!isset($_SESSION['overlord_auth']) || $_SESSION['overlord_auth'] !== true) {
        http_response_code(403);
        echo json_encode(["error" => "Unauthorized. Cognitive tampering detected."]);
        exit;
    }

    $input = file_get_contents('php://input');
    $newState = json_decode($input, true);
    
    if (!$newState) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid JSON payload"]);
        exit;
    }
    
    // Maintain concurrency safety via exclusive locking
    $fp = fopen($stateFile, 'c+');
    if ($fp && flock($fp, LOCK_EX)) {
        // Read current state
        $size = filesize($stateFile);
        $currentState = [];
        if ($size > 0) {
            rewind($fp);
            $content = fread($fp, $size);
            $currentState = json_decode($content, true) ?: [];
        }
        
        // Merge state variables to prevent wiping values
        foreach ($newState as $key => $val) {
            $currentState[$key] = $val;
        }
        
        // Force update the timestamp to now in milliseconds
        $currentState['update_timestamp'] = round(microtime(true) * 1000);
        
        // Write back
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($currentState, JSON_PRETTY_PRINT));
        fflush($fp);
        flock($fp, LOCK_UN);
        fclose($fp);
        
        echo json_encode(["success" => true, "state" => $currentState]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Failed to acquire lock for state update"]);
    }
    exit;
}
?>
