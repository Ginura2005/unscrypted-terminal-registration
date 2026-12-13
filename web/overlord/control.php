<?php
session_start();

$overlordCfg = is_file(dirname(__DIR__) . '/config.php') ? (require dirname(__DIR__) . '/config.php') : [];
$overlordPin = (string) ($overlordCfg['OVERLORD_PIN'] ?? '');
$overlordMasterPassword = (string) ($overlordCfg['OVERLORD_MASTER_PASSWORD'] ?? '');

$authorized = false;
if (isset($_SESSION['overlord_auth']) && $_SESSION['overlord_auth'] === true) {
    $authorized = true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = 0;
        $_SESSION['lockout_time'] = 0;
    }

    if (time() < $_SESSION['lockout_time']) {
        $error = "SYSTEM LOCKED. PLEASE WAIT " . ($_SESSION['lockout_time'] - time()) . " SECONDS.";
    } else {
        $pass = trim($_POST['password']);
        if (($overlordPin !== '' && hash_equals($overlordPin, $pass)) || ($overlordMasterPassword !== '' && hash_equals($overlordMasterPassword, $pass))) {
            $_SESSION['overlord_auth'] = true;
            $authorized = true;
            $_SESSION['login_attempts'] = 0;
        } else {
            $_SESSION['login_attempts']++;
            if ($_SESSION['login_attempts'] >= 5) {
                $_SESSION['lockout_time'] = time() + 60; // 60 seconds lockout
                $error = "MAX ATTEMPTS REACHED. SYSTEM LOCKED FOR 60 SECONDS.";
            } else {
                $error = "ACCESS SIGNATURE INVALID. DETECTING COGNITIVE TAMPERING. ATTEMPTS REMAINING: " . (5 - $_SESSION['login_attempts']);
            }
        }
    }
}

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: control.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>UNSCRYPTED 2035 - Overlord Command Panel</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'JetBrains Mono', monospace;
            -webkit-font-smoothing: antialiased;
        }

        :root {
            --bg-base: #050505;
            --bg-surface: #111111;
            --bg-surface-elevated: #1a1a1a;
            --accent-green: #00ff88;
            --accent-cyan: #00e5ff;
            --accent-red: #ff3366;
            --accent-amber: #ffb020;
            --border-color: rgba(0, 229, 255, 0.15);
            --border-glow: 0 4px 20px rgba(0, 229, 255, 0.1);
            --radius-md: 8px;
            --radius-lg: 12px;
        }

        /* Light Theme Overrides */
        body.light-theme {
            --bg-base: #f4f6f8;
            --bg-surface: #ffffff;
            --bg-surface-elevated: #e9ecef;
            --accent-green: #00994d;
            --accent-cyan: #007799;
            --accent-red: #cc0033;
            --accent-amber: #e65100;
            --border-color: rgba(0, 119, 153, 0.3);
            --border-glow: 0 4px 15px rgba(0, 119, 153, 0.15);
            color: #111111;
        }
        body.light-theme .header {
            border-bottom-color: #ddd;
        }
        body.light-theme .target-screen-btn {
            color: #555;
        }
        body.light-theme .target-screen-btn.active {
            color: #fff;
        }

        body {
            background-color: var(--bg-base);
            color: #ffffff;
            font-size: 15px;
            overflow-x: hidden;
            padding: 16px;
            min-height: 100vh;
        }

        /* Scanlines overlay */
        body::before {
            content: " ";
            display: block;
            position: fixed;
            top: 0; left: 0; bottom: 0; right: 0;
            background: linear-gradient(rgba(18, 16, 16, 0) 50%, rgba(0, 0, 0, 0.25) 50%);
            z-index: 9999;
            background-size: 100% 4px;
            pointer-events: none;
        }

        .auth-container {
            max-width: 400px;
            margin: 80px auto 0;
            background: var(--bg-surface);
            border: 1px solid var(--border-color);
            padding: 32px;
            box-shadow: var(--border-glow);
            border-radius: var(--radius-lg);
        }

        .auth-title {
            color: var(--accent-cyan);
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 24px;
            text-align: center;
            letter-spacing: 1px;
        }

        .form-group {
            margin-bottom: 24px;
        }

        .form-group label {
            display: block;
            margin-bottom: 10px;
            color: var(--text-secondary);
            font-size: 13px;
            text-transform: uppercase;
        }

        .terminal-input {
            width: 100%;
            background: var(--bg-base);
            border: 1px solid var(--border-color);
            padding: 16px;
            color: #fff;
            font-size: 18px;
            text-align: center;
            border-radius: var(--radius-md);
            transition: border-color 0.3s;
        }

        .terminal-input:focus {
            outline: none;
            border-color: var(--accent-cyan);
            box-shadow: var(--border-glow);
        }

        .btn {
            display: block;
            width: 100%;
            background: rgba(0, 229, 255, 0.05);
            border: 1px solid var(--border-color);
            color: var(--accent-cyan);
            padding: 16px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.2s;
            border-radius: var(--radius-md);
            text-align: center;
        }

        .btn:active, .btn.active {
            background: var(--accent-cyan);
            color: #000 !important;
            box-shadow: var(--border-glow);
        }

        .error-message {
            color: var(--accent-red);
            font-size: 12px;
            margin-top: 12px;
            text-align: center;
        }

        /* Header Ticker */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            padding-bottom: 16px;
            margin-bottom: 20px;
        }

        .logo {
            font-weight: 700;
            color: var(--accent-cyan);
            font-size: 15px;
            letter-spacing: 1px;
        }

        .status-badge {
            font-size: 11px;
            padding: 6px 10px;
            border: 1px solid var(--border-color);
            background: rgba(0, 229, 255, 0.05);
            color: var(--accent-cyan);
            border-radius: 100px;
            font-weight: 700;
        }

        .dashboard-grid {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .screen-toggle-wrapper {
            display: flex;
            background: var(--bg-surface);
            border: 1px solid var(--accent-cyan);
            border-radius: 24px;
            overflow: hidden;
            margin: 16px 0;
            width: 100%;
        }

        .target-screen-btn {
            flex: 1;
            padding: 12px;
            background: transparent;
            border: none;
            color: #888;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
            text-transform: uppercase;
        }

        .target-screen-btn.active {
            background: var(--accent-cyan);
            color: #000;
        }

        .card {
            background: var(--bg-surface);
            border: 1px solid var(--border-color);
            padding: 20px;
            border-radius: var(--radius-lg);
            box-shadow: 0 4px 20px rgba(0,0,0,0.5);
        }

        .card-title {
            color: #fff;
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 16px;
            text-transform: uppercase;
            letter-spacing: 1px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            padding-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .mode-btn-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }

        .btn-mode {
            font-size: 15px;
            padding: 20px 8px;
            border-color: rgba(255,255,255,0.1);
            color: #aaa;
            font-weight: 700;
        }

        .btn-mode.active {
            border-color: var(--accent-cyan);
            color: #000 !important;
            background: var(--accent-cyan);
            box-shadow: var(--border-glow);
        }

        /* Timer Deck */
        .timer-display {
            font-size: 48px;
            text-align: center;
            color: #ffffff;
            margin: 12px 0;
            font-weight: 700;
            letter-spacing: 2px;
        }

        .timer-status {
            text-align: center;
            font-size: 12px;
            color: #888;
            margin-bottom: 16px;
            text-transform: uppercase;
        }

        .timer-btn-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 16px;
        }

        .btn-timer-action {
            font-size: 14px;
            padding: 16px;
            background: rgba(0, 255, 136, 0.05);
            border-color: rgba(0, 255, 136, 0.3);
            color: var(--accent-green);
            font-weight: 700;
        }

        .quick-add-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 16px;
        }

        .btn-quick-add {
            font-size: 13px;
            padding: 14px 2px;
            border-color: rgba(255, 255, 255, 0.1);
            color: #fff;
            font-weight: 700;
        }

        .manual-timer-row {
            display: flex;
            gap: 10px;
        }

        .input-compact {
            flex-grow: 1;
            background: var(--bg-base);
            border: 1px solid var(--border-color);
            padding: 16px;
            color: #fff;
            font-size: 16px;
            border-radius: var(--radius-md);
        }

        .btn-compact {
            padding: 16px 24px;
            font-size: 14px;
            border-color: var(--accent-cyan);
            color: var(--accent-cyan);
            width: auto;
            font-weight: 700;
        }

        /* Slide Controller */
        .slide-status {
            font-size: 16px;
            color: #fff;
            text-align: center;
            margin-bottom: 16px;
            font-weight: 700;
        }

        .slide-btn-row {
            display: flex;
            gap: 16px;
        }

        .btn-slide {
            flex: 1;
            padding: 24px;
            font-size: 16px;
            border-color: rgba(255,255,255,0.2);
            color: #fff;
            font-weight: 700;
        }

        /* Alert Panel */
        .alert-btn {
            background: rgba(255, 51, 102, 0.05);
            border-color: var(--accent-red);
            color: var(--accent-red);
        }

        .alert-btn.active {
            background: var(--accent-red) !important;
            color: #000 !important;
            box-shadow: 0 0 20px rgba(255, 51, 102, 0.4);
        }

        /* Auto alarm switch */
        .switch-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 16px;
            font-size: 13px;
            color: #888;
            border-top: 1px dashed rgba(255,255,255,0.05);
            padding-top: 16px;
        }

        .switch-label {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #ccc;
            cursor: pointer;
        }

        /* Announcement text */
        .announcement-input {
            width: 100%;
            background: var(--bg-base);
            border: 1px solid var(--border-color);
            padding: 14px;
            color: #fff;
            font-size: 14px;
            border-radius: var(--radius-md);
            margin-bottom: 12px;
            resize: none;
            height: 60px;
        }

        .announcement-btn-row {
            display: flex;
            gap: 12px;
        }

        .btn-clear {
            border-color: rgba(255,255,255,0.1);
            color: #aaa;
            width: auto;
            padding: 14px 20px;
        }

        /* Challenge Timeline options */
        .timeline-select {
            width: 100%;
            background: var(--bg-base);
            border: 1px solid var(--border-color);
            color: #fff;
            padding: 14px;
            font-size: 14px;
            border-radius: var(--radius-md);
            outline: none;
            margin-bottom: 12px;
        }

        /* Granular Timeline States Table */
        .timeline-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            max-height: 250px;
            overflow-y: auto;
            display: block;
        }

        .timeline-row {
            display: grid;
            grid-template-columns: 1fr 200px;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid rgba(255,255,255,0.03);
        }

        .timeline-row-name {
            font-size: 13px;
            color: #ddd;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .timeline-row-name.active-task {
            color: var(--accent-cyan);
            font-weight: 700;
        }

        .timeline-row-controls {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 6px;
        }

        .btn-mini-status {
            font-size: 12px;
            padding: 12px 0;
            border: 1px solid rgba(255,255,255,0.1);
            color: #888;
            text-align: center;
            background: transparent;
            cursor: pointer;
            border-radius: 4px;
            font-weight: 700;
            transition: all 0.2s;
        }

        .btn-mini-status.state-ok.active { background: var(--accent-green); color: #000; border-color: var(--accent-green); }
        .btn-mini-status.state-run.active { background: var(--accent-cyan); color: #000; border-color: var(--accent-cyan); }
        .btn-mini-status.state-pend.active { background: #333; color: #fff; border-color: #555; }
        .btn-mini-status.state-hide.active { background: var(--accent-red); color: #000; border-color: var(--accent-red); }

        /* Helpful Info Card */
        .info-panel {
            background: rgba(0, 229, 255, 0.05);
            border: 1px solid rgba(0, 229, 255, 0.2);
            padding: 16px;
            border-radius: var(--radius-md);
            font-size: 13px;
            color: #aaa;
            line-height: 1.6;
        }

        .info-panel strong {
            color: var(--accent-cyan);
        }

        .logout-link {
            display: block;
            text-align: center;
            margin-top: 24px;
            font-size: 13px;
            color: #666;
            text-decoration: none;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 1px;
        }
    </style>
</head>
<body>

<?php if (!$authorized): ?>
    <div class="auth-container">
        <div class="auth-title">CORE OVERLORD GATEWAY</div>
        <form method="POST">
            <div class="form-group">
                <label>INPUT SECURE SECTOR CLEARANCE SIGNATURE (PIN)</label>
                <input type="password" name="password" class="terminal-input" placeholder="••••" required autofocus autocomplete="off">
            </div>
            <button type="submit" class="btn">VERIFY IDENTITY</button>
            <?php if (isset($error)): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>
        </form>
    </div>
<?php else: ?>
    <!-- Header -->
    <div class="header">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
            <div class="logo">UNSCRYPTED // COMMANDER</div>
            <div class="status-badge" id="sync-status">UPLINK: ACTIVE</div>
        </div>

        <!-- Target Screen Pill Toggle -->
        <div class="screen-toggle-wrapper">
            <button class="target-screen-btn active" data-target="main">MAIN HALL</button>
            <button class="target-screen-btn" data-target="overlord">OVERLORD ROOM</button>
        </div>
    </div>

    <div class="dashboard-grid">

        <!-- Display Mode -->
        <div class="card">
            <div class="card-title">Projector Display Mode</div>
            <div class="mode-btn-grid">
                <button class="btn btn-mode" data-mode="intro">INTRO / ASCII</button>
                <button class="btn btn-mode" data-mode="briefing_main">MAIN BRIEFING</button>
                <button class="btn btn-mode" data-mode="briefing_overlord">OVERLORD BRIEFING</button>
                <button class="btn btn-mode" data-mode="challenge">CHALLENGE VIEW</button>
                <button class="btn btn-mode" data-mode="schedule" style="grid-column: span 2;">TIMELINE SCHEDULE</button>
            </div>
        </div>

        <!-- Slides Control -->
        <div class="card" id="slides-deck-card" style="opacity: 0.5; pointer-events: none;">
            <div class="card-title">Briefing Navigation</div>
            <div class="slide-status">Current Active Slide: <span id="active-slide-num" style="color: var(--accent-green); font-weight:700;">1</span></div>
            <div class="slide-btn-row">
                <button class="btn btn-slide" id="btn-prev-slide">&lt;&lt; PREVIOUS</button>
                <button class="btn btn-slide" id="btn-next-slide">NEXT &gt;&gt;</button>
            </div>
        </div>

        <!-- Timer -->
        <div class="card">
            <div class="card-title">Sector Timer Dashboard</div>
            <div class="timer-display" id="timer-val">00:00</div>
            <div class="timer-status"><span id="timer-mode-lbl" style="color: var(--accent-cyan);">COUNTDOWN</span> - <span id="timer-active-lbl" style="color: var(--accent-green);">PAUSED</span></div>
            
            <div class="timer-btn-grid">
                <button class="btn btn-timer-action" id="btn-timer-toggle">START</button>
                <button class="btn btn-timer-action" id="btn-timer-reset">RESET</button>
                <button class="btn btn-timer-action" id="btn-timer-mode" style="border-color: #888; color: #ccc;">TOGGLE C/U</button>
            </div>

            <div class="quick-add-grid">
                <button class="btn btn-quick-add" data-add="10">+10s</button>
                <button class="btn btn-quick-add" data-add="30">+30s</button>
                <button class="btn btn-quick-add" data-add="60">+1m</button>
                <button class="btn btn-quick-add" data-add="300">+5m</button>
                <button class="btn btn-quick-add" data-add="600">+10m</button>
                <button class="btn btn-quick-add" data-add="900">+15m</button>
                <button class="btn btn-quick-add" data-add="1800">+30m</button>
                <button class="btn btn-quick-add" data-add="-60" style="border-color: rgba(255, 51, 102, 0.4); color: var(--accent-red);">-1m</button>
            </div>

            <div class="manual-timer-row">
                <input type="text" id="manual-seconds-input" class="input-compact" placeholder="Set duration (MM:SS or HH:MM:SS)">
                <button class="btn btn-compact" id="btn-timer-set">SET TIME</button>
            </div>
        </div>

        <!-- Timeline Manager (Granular Controls - Whats Completed / Left / Show or Hide) -->
        <div class="card">
            <div class="card-title">
                <span>Timeline Coordinator</span>
                <span style="color:#666; font-size:10px;">[OK=COMPL | RUN=ACTV | PEND=WAIT | HIDE]</span>
            </div>
            
            <!-- Quick Macro Action -->
            <select class="timeline-select" id="challenge-select" style="margin-bottom: 8px;">
                <option value="perimeter_check">08:30 - Perimeter Check</option>
                <option value="squad_cohesion">09:30 - Squad Cohesion (Ice Breaker)</option>
                <option value="the_breach">10:00 - The Breach (Staircase)</option>
                <option value="general_briefing">10:15 - General Briefing</option>
                <option value="the_split">10:30 - The Split (Leaders vs Nodes)</option>
                <option value="pen_paper">10:45 - Pen & Paper Challenge</option>
                <option value="egg_drop_build">11:15 - Egg Drop - Build</option>
                <option value="egg_drop_execute">11:35 - Egg Drop - Execute</option>
                <option value="main_hackathon">11:45 - Main Hackathon & Rations</option>
                <option value="coolant_failure">14:30 - Coolant Failure (Bottle Flip)</option>
                <option value="final_sprint">14:45 - Main Hackathon - Final Sprint</option>
                <option value="code_freeze">15:30 - Code Freeze</option>
                <option value="final_evaluations">15:45 - Final Evaluations</option>
                <option value="selection">16:45 - Core Architect Selection</option>
            </select>
            <button class="btn" id="btn-push-challenge" style="border-color: var(--accent-cyan); color: var(--accent-cyan); margin-bottom:12px; padding:6px;">MACRO PUSH ACTIVE PHASE</button>
            
            <!-- Granular List Control (choose what to show, completed vs left) -->
            <div class="timeline-table" id="timeline-granular-list">
                <!-- Populated dynamically via JS -->
            </div>
        </div>

        <!-- Broadcaster -->
        <div class="card">
            <div class="card-title">Sector Broadcaster</div>
            <textarea class="announcement-input" id="announcement-text" placeholder="Type custom announcement ticker..."></textarea>
            <div class="announcement-btn-row">
                <button class="btn" id="btn-broadcast-announcement">BROADCAST</button>
                <button class="btn btn-clear" id="btn-clear-announcement">CLEAR</button>
            </div>
        </div>

        <!-- Security & Siren Alarm -->
        <div class="card">
            <div class="card-title" style="color: var(--accent-red);">System Security</div>
            <button class="btn alert-btn" id="btn-panic-alarm">SIREN ALARM: STANDBY</button>
            
            <!-- Scheduled siren alarm toggle at 00:00 -->
            <div class="switch-container">
                <label class="switch-label">
                    <input type="checkbox" id="chk-auto-alarm" checked style="accent-color: var(--accent-red);">
                    AUTO-SIREN AT 00:00 EXPIRED
                </label>
                <span id="auto-alarm-lbl" style="color: var(--accent-red);">ENABLED</span>
            </div>
        </div>

        <!-- Local Hotspot Info Panel -->
        <div class="card info-panel">
            <strong>OFFLINE LOCAL LINK FALLBACK:</strong><br>
            If internet drops at the venue, connect both laptop and phone to the <strong>phone hotspot</strong> (or same Wi-Fi). Spin up a local PHP server on the laptop: <code>php -S 0.0.0.0:8000</code>. Then open <code>http://[LAPTOP_IP]:8000/overlord/control.php</code> on your phone for instant, bulletproof offline control!
        </div>
    </div>

    <div style="text-align:center; margin-top: 40px; padding-bottom: 40px;">
        <button id="theme-toggle-btn" class="btn" style="padding: 12px 24px; font-size: 12px; border-color: #888; color: #aaa; background: transparent;">TOGGLE THEME: LIGHT / DARK</button>
    </div>

    <a href="?logout=1" class="logout-link">TERMINATE SESSION</a>

    <script>
        let currentState = {};
        const syncUrl = 'sync.php';
        let pollTimer = null;
        let isWriting = false;

        // Challenge schedule metadata
        const challenges = {
            perimeter_check: "08:30 - Perimeter Check",
            squad_cohesion: "09:30 - Squad Cohesion",
            the_breach: "10:00 - The Breach (Staircase)",
            general_briefing: "10:15 - General Briefing",
            the_split: "10:30 - The Split",
            pen_paper: "10:45 - Pen & Paper",
            egg_drop_build: "11:15 - Egg Drop - Build",
            egg_drop_execute: "11:35 - Egg Drop - Execute",
            main_hackathon: "11:45 - Main Hackathon",
            coolant_failure: "14:30 - Coolant Failure",
            final_sprint: "14:45 - Final Sprint",
            code_freeze: "15:30 - Code Freeze",
            final_evaluations: "15:45 - Evaluations",
            selection: "16:45 - Selection"
        };

        // Screen Target logic
        let currentTargetScreen = 'main';

        // DOM elements
        const syncStatusEl = document.getElementById('sync-status');
        const targetScreenBtns = document.querySelectorAll('.target-screen-btn');
        const modeButtons = document.querySelectorAll('.btn-mode');
        const slidesDeckCard = document.getElementById('slides-deck-card');
        const activeSlideNumEl = document.getElementById('active-slide-num');
        const btnPrevSlide = document.getElementById('btn-prev-slide');
        const btnNextSlide = document.getElementById('btn-next-slide');
        const timerValEl = document.getElementById('timer-val');
        const timerModeLblEl = document.getElementById('timer-mode-lbl');
        const timerActiveLblEl = document.getElementById('timer-active-lbl');
        const btnTimerToggle = document.getElementById('btn-timer-toggle');
        const btnTimerReset = document.getElementById('btn-timer-reset');
        const btnTimerMode = document.getElementById('btn-timer-mode');
        const btnTimerSet = document.getElementById('btn-timer-set');
        const manualSecondsInput = document.getElementById('manual-seconds-input');
        const challengeSelect = document.getElementById('challenge-select');
        const btnPushChallenge = document.getElementById('btn-push-challenge');
        const timelineGranularList = document.getElementById('timeline-granular-list');
        const announcementText = document.getElementById('announcement-text');
        const btnBroadcastAnnouncement = document.getElementById('btn-broadcast-announcement');
        const btnClearAnnouncement = document.getElementById('btn-clear-announcement');
        const btnPanicAlarm = document.getElementById('btn-panic-alarm');
        const chkAutoAlarm = document.getElementById('chk-auto-alarm');
        const autoAlarmLbl = document.getElementById('auto-alarm-lbl');

        // Fetch state polling
        async function fetchState() {
            if (isWriting) return;
            try {
                const tsQuery = currentState.update_timestamp ? `?ts=${currentState.update_timestamp}` : '';
                const response = await fetch(syncUrl + tsQuery);
                if (!response.ok) throw new Error('Offline');
                
                const data = await response.json();
                
                if (data.status === 'unchanged') {
                    updateLocalTimer();
                    return;
                }
                
                currentState = data;
                updateUIWithState();
                syncStatusEl.textContent = 'UPLINK: ONLINE';
                syncStatusEl.style.borderColor = 'var(--accent-green)';
                syncStatusEl.style.color = 'var(--accent-green)';
            } catch (err) {
                console.error('Sync failure:', err);
                syncStatusEl.textContent = 'UPLINK: OFFLINE';
                syncStatusEl.style.borderColor = 'var(--accent-red)';
                syncStatusEl.style.color = 'var(--accent-red)';
            }
        }

        async function pushState(updates) {
            isWriting = true;
            try {
                const response = await fetch(syncUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(updates)
                });
                if (!response.ok) throw new Error('Push failed');
                const result = await response.json();
                if (result.success) {
                    currentState = result.state;
                    updateUIWithState();
                }
            } catch (err) {
                console.error('Push error:', err);
            } finally {
                isWriting = false;
            }
        }

        // Apply state updates to Controller Dashboard UI elements
        function updateUIWithState() {
            // Screen targeted state
            const targetState = (currentState.screens && currentState.screens[currentTargetScreen]) 
                                    ? currentState.screens[currentTargetScreen] 
                                    : { mode: currentState.mode || 'intro', slide_index: currentState.slide_index || 0 };

            // Screen modes active state
            modeButtons.forEach(btn => {
                const m = btn.getAttribute('data-mode');
                btn.classList.toggle('active', targetState.mode === m);
            });

            // Lock slide deck if not inside a briefing mode
            const isBriefing = (targetState.mode === 'briefing_main' || targetState.mode === 'briefing_overlord');
            if (isBriefing) {
                slidesDeckCard.style.opacity = '1';
                slidesDeckCard.style.pointerEvents = 'auto';
                activeSlideNumEl.textContent = (targetState.slide_index + 1);
            } else {
                slidesDeckCard.style.opacity = '0.5';
                slidesDeckCard.style.pointerEvents = 'none';
            }

            // Master timer configs
            timerModeLblEl.textContent = currentState.timer_mode.toUpperCase();
            timerActiveLblEl.textContent = currentState.timer_active ? 'RUNNING' : 'PAUSED';
            timerActiveLblEl.style.color = currentState.timer_active ? 'var(--accent-green)' : 'var(--accent-red)';
            btnTimerToggle.textContent = currentState.timer_active ? 'PAUSE' : 'START';
            btnTimerToggle.style.borderColor = currentState.timer_active ? 'var(--accent-red)' : 'var(--accent-green)';
            btnTimerToggle.style.color = currentState.timer_active ? 'var(--accent-red)' : 'var(--accent-green)';

            // Active challenge dropdown selection
            challengeSelect.value = currentState.active_challenge;

            // Red Panic Alarm button state
            btnPanicAlarm.classList.toggle('active', currentState.alarm_active);
            btnPanicAlarm.textContent = currentState.alarm_active ? 'SIREN ALARM: ACTIVE (TAP TO DEACTIVATE)' : 'SIREN ALARM: STANDBY';

            // Auto-alarm zero configurations
            chkAutoAlarm.checked = !!currentState.auto_alarm_at_zero;
            autoAlarmLbl.textContent = currentState.auto_alarm_at_zero ? 'ENABLED' : 'DISABLED';
            autoAlarmLbl.style.color = currentState.auto_alarm_at_zero ? 'var(--accent-red)' : '#666';

            // Broadcast Ticker Announcement input
            if (!isWriting) {
                announcementText.value = currentState.custom_announcement || '';
            }

            // Draw individual timeline phase controls dynamically
            renderGranularTimelineControls();
            
            updateLocalTimer();
        }

        // Draw the complete timeline manager table allowing granular completed/left/hidden toggles
        function renderGranularTimelineControls() {
            if (isWriting) return;
            
            const timelineStates = currentState.timeline_states || {};
            timelineGranularList.innerHTML = '';

            Object.keys(challenges).forEach(key => {
                const row = document.createElement('div');
                row.className = 'timeline-row';
                
                const isCurrentActive = (key === currentState.active_challenge);
                const activeClass = isCurrentActive ? ' active-task' : '';
                
                const nameCol = document.createElement('div');
                nameCol.className = 'timeline-row-name' + activeClass;
                nameCol.textContent = (isCurrentActive ? '▶ ' : '') + challenges[key];

                const controlsCol = document.createElement('div');
                controlsCol.className = 'timeline-row-controls';

                const states = ['completed', 'active', 'pending', 'hidden'];
                const labels = ['OK', 'RUN', 'PEND', 'HIDE'];
                const classes = ['state-ok', 'state-run', 'state-pend', 'state-hide'];

                states.forEach((state, i) => {
                    const btn = document.createElement('button');
                    btn.className = `btn-mini-status ${classes[i]}`;
                    btn.textContent = labels[i];
                    
                    const currentVal = timelineStates[key] || 'pending';
                    if (currentVal === state) {
                        btn.classList.add('active');
                    }

                    btn.addEventListener('click', () => {
                        // Create deep clone of timeline states object
                        const updatedStates = Object.assign({}, currentState.timeline_states || {});
                        updatedStates[key] = state;
                        
                        // Micro action: if marked active, set active_challenge automatically!
                        const stateUpdates = { timeline_states: updatedStates };
                        if (state === 'active') {
                            stateUpdates.active_challenge = key;
                        }

                        pushState(stateUpdates);
                    });

                    controlsCol.appendChild(btn);
                });

                row.appendChild(nameCol);
                row.appendChild(controlsCol);
                timelineGranularList.appendChild(row);
            });
        }

        function updateLocalTimer() {
            if (!currentState.update_timestamp) return;

            let elapsedSeconds = currentState.timer_elapsed;
            if (currentState.timer_active) {
                const delta = (Date.now() - currentState.timer_start_time) / 1000;
                elapsedSeconds += delta;
            }

            let displayTime = Math.floor(currentState.timer_mode === 'countdown' ? Math.max(0, currentState.timer_duration - elapsedSeconds) : elapsedSeconds);

            const hrs = Math.floor(displayTime / 3600);
            const mins = Math.floor((displayTime % 3600) / 60);
            const secs = displayTime % 60;

            if (hrs > 0) {
                timerValEl.textContent = `${hrs.toString().padStart(2, '0')}:${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
            } else {
                timerValEl.textContent = `${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
            }
        }

        // Listeners for triggers
        document.addEventListener('DOMContentLoaded', () => {
        
        // Theme Toggle Logic
        const themeBtn = document.getElementById('theme-toggle-btn');
        if (themeBtn) {
            themeBtn.addEventListener('click', () => {
                document.body.classList.toggle('light-theme');
            });
        }

        // UI Event Listeners
        
        // Target Screen Selector
        targetScreenBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                targetScreenBtns.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                currentTargetScreen = btn.getAttribute('data-target');
                updateUIWithState(); // Refresh buttons to reflect the new target screen
            });
        });

        // Modes
        modeButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                const mode = btn.getAttribute('data-mode');
                
                // Fetch existing screens state to preserve other screens
                let screens = currentState.screens ? Object.assign({}, currentState.screens) : {};
                if (!screens.main) screens.main = { mode: currentState.mode || 'intro', slide_index: currentState.slide_index || 0 };
                if (!screens.overlord) screens.overlord = { mode: currentState.mode || 'intro', slide_index: currentState.slide_index || 0 };
                
                // Update target screen
                if (!screens[currentTargetScreen]) screens[currentTargetScreen] = {};
                screens[currentTargetScreen].mode = mode;
                
                pushState({ screens: screens });
            });
        });

        // Briefings
        btnPrevSlide.addEventListener('click', () => {
            const targetState = (currentState.screens && currentState.screens[currentTargetScreen]) 
                                    ? currentState.screens[currentTargetScreen] 
                                    : { mode: currentState.mode, slide_index: currentState.slide_index || 0 };

            const nextIndex = Math.max(0, targetState.slide_index - 1);
            
            let screens = currentState.screens ? Object.assign({}, currentState.screens) : {};
            if (!screens[currentTargetScreen]) screens[currentTargetScreen] = Object.assign({}, targetState);
            screens[currentTargetScreen].slide_index = nextIndex;

            pushState({ screens: screens });
        });
        
        btnNextSlide.addEventListener('click', () => {
            const targetState = (currentState.screens && currentState.screens[currentTargetScreen]) 
                                    ? currentState.screens[currentTargetScreen] 
                                    : { mode: currentState.mode, slide_index: currentState.slide_index || 0 };

            const isOverlord = (targetState.mode === 'briefing_overlord');
            const maxSlideIndex = isOverlord ? 9 : 5; // 10 slides for Overlord, 6 slides for Main briefing
            const nextIndex = Math.min(maxSlideIndex, targetState.slide_index + 1);
            
            let screens = currentState.screens ? Object.assign({}, currentState.screens) : {};
            if (!screens[currentTargetScreen]) screens[currentTargetScreen] = Object.assign({}, targetState);
            screens[currentTargetScreen].slide_index = nextIndex;

            pushState({ screens: screens });
        });

            // Master timers
            btnTimerToggle.addEventListener('click', () => {
                let elapsedSeconds = currentState.timer_elapsed;
                if (currentState.timer_active) {
                    const delta = (Date.now() - currentState.timer_start_time) / 1000;
                    elapsedSeconds += delta;
                    pushState({
                        timer_active: false,
                        timer_elapsed: elapsedSeconds
                    });
                } else {
                    pushState({
                        timer_active: true,
                        timer_start_time: Date.now()
                    });
                }
            });

            btnTimerReset.addEventListener('click', () => {
                pushState({
                    timer_active: false,
                    timer_elapsed: 0,
                    timer_start_time: 0
                });
            });

            btnTimerMode.addEventListener('click', () => {
                const nextMode = currentState.timer_mode === 'countdown' ? 'countup' : 'countdown';
                pushState({ timer_mode: nextMode });
            });

            // Quick add durations
            document.querySelectorAll('.btn-quick-add').forEach(btn => {
                btn.addEventListener('click', () => {
                    const amount = parseInt(btn.getAttribute('data-add'), 10);
                    let newDuration = Math.max(0, currentState.timer_duration + amount);
                    pushState({ timer_duration: newDuration });
                });
            });

            // Manual time duration input
            btnTimerSet.addEventListener('click', () => {
                const val = manualSecondsInput.value.trim();
                if (!val) return;
                
                const parts = val.split(':').map(n => parseInt(n, 10));
                let secs = 0;
                
                if (parts.length === 3 && !parts.some(isNaN)) {
                    secs = parts[0] * 3600 + parts[1] * 60 + parts[2];
                } else if (parts.length === 2 && !parts.some(isNaN)) {
                    secs = parts[0] * 60 + parts[1];
                } else {
                    secs = parseInt(val, 10);
                }

                if (!isNaN(secs) && secs >= 0) {
                    pushState({
                        timer_duration: secs,
                        timer_elapsed: 0,
                        timer_start_time: currentState.timer_active ? Date.now() : 0
                    });
                    manualSecondsInput.value = '';
                }
            });

            // Macro Push Active Challenge (automatically manages the granular lists)
            btnPushChallenge.addEventListener('click', () => {
                const val = challengeSelect.value;
                const keys = Object.keys(challenges);
                const updatedStates = {};
                
                let activePassed = false;
                keys.forEach(k => {
                    if (k === val) {
                        updatedStates[k] = 'active';
                        activePassed = true;
                    } else if (!activePassed) {
                        updatedStates[k] = 'completed'; // auto-complete past stages
                    } else {
                        updatedStates[k] = 'pending'; // auto-pend future stages
                    }
                });

                const durations = {
                    perimeter_check: 3600,
                    squad_cohesion: 1800,
                    the_breach: 900,
                    general_briefing: 900,
                    the_split: 900,
                    pen_paper: 1800,
                    egg_drop_build: 1200,
                    egg_drop_execute: 600,
                    main_hackathon: 9900,
                    coolant_failure: 900,
                    final_sprint: 2700,
                    code_freeze: 0,
                    final_evaluations: 3600,
                    selection: 0
                };

                const timerModes = {
                    perimeter_check: 'countup',
                    squad_cohesion: 'countdown',
                    the_breach: 'countdown',
                    general_briefing: 'countdown',
                    the_split: 'countdown',
                    pen_paper: 'countdown',
                    egg_drop_build: 'countdown',
                    egg_drop_execute: 'countdown',
                    main_hackathon: 'countup',
                    coolant_failure: 'countdown',
                    final_sprint: 'countdown',
                    code_freeze: 'countdown',
                    final_evaluations: 'countup',
                    selection: 'countup'
                };

                pushState({
                    active_challenge: val,
                    mode: 'challenge',
                    timer_duration: durations[val] || 600,
                    timer_mode: timerModes[val] || 'countdown',
                    timer_active: false,
                    timer_elapsed: 0,
                    timer_start_time: 0,
                    timeline_states: updatedStates
                });
            });

            // Announcements broad ticker
            btnBroadcastAnnouncement.addEventListener('click', () => {
                const text = announcementText.value.trim();
                pushState({ custom_announcement: text });
            });

            btnClearAnnouncement.addEventListener('click', () => {
                announcementText.value = '';
                pushState({ custom_announcement: '' });
            });

            // Panic Siren alarm
            btnPanicAlarm.addEventListener('click', () => {
                const targetAlarm = !currentState.alarm_active;
                pushState({ alarm_active: targetAlarm });
            });

            // Auto-alarm switch toggle
            chkAutoAlarm.addEventListener('change', () => {
                pushState({ auto_alarm_at_zero: chkAutoAlarm.checked });
            });

            // Poller loops
            fetchState();
            pollTimer = setInterval(fetchState, 1000);
            setInterval(updateLocalTimer, 200);
        });
    </script>
</body>
</html>
<?php endif; ?>
