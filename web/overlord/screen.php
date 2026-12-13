<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UNSCRYPTED 2035 - Event Digital Screen</title>
    
    <!-- Clean, modern fonts: JetBrains Mono for advanced cyber terminal vibes -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
    
    <style>
        /* CSS Reset & Core Styling */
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
            --accent-green: #00ff88;
            --accent-cyan: #00b4d8;
            --accent-red: #ff3366;
            --accent-amber: #ffb020;
            --border-color: rgba(0, 255, 136, 0.15);
            --border-glow: 0 0 15px rgba(0, 255, 136, 0.15);
        }

        body {
            background-color: var(--bg-base);
            color: #ffffff;
            overflow: hidden;
            width: 100vw;
            height: 100vh;
            position: relative;
        }

        /* Mouse Pointer Auto-Hiding Style */
        body.hide-cursor {
            cursor: none !important;
        }

        /* Ambient scanline and CRT filter overlays */
        body::before {
            content: " ";
            display: block;
            position: absolute;
            top: 0; left: 0; bottom: 0; right: 0;
            background: linear-gradient(rgba(18, 16, 16, 0) 50%, rgba(0, 0, 0, 0.25) 50%), linear-gradient(90deg, rgba(255, 0, 0, 0.04), rgba(0, 255, 0, 0.01), rgba(0, 0, 255, 0.04));
            z-index: 9999;
            background-size: 100% 4px, 6px 100%;
            pointer-events: none;
        }

        .ambient-glow {
            position: fixed;
            top: -20%;
            left: 50%;
            transform: translateX(-50%);
            width: 90vw;
            height: 50vh;
            background: radial-gradient(ellipse at center, rgba(0, 255, 136, 0.03) 0%, transparent 70%);
            z-index: 1;
            pointer-events: none;
        }

        /* System Info Header Ticker */
        .system-ticker {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            color: #888;
            z-index: 100;
            letter-spacing: 1.5px;
            border-bottom: 1px solid rgba(255,255,255,0.03);
            background: rgba(5,5,5,0.8);
            backdrop-filter: blur(10px);
        }

        .ticker-logo {
            color: var(--accent-green);
            font-weight: 700;
            text-shadow: var(--border-glow);
        }

        .status-pulse {
            display: inline-block;
            width: 8px;
            height: 8px;
            background-color: var(--accent-green);
            border-radius: 50%;
            margin-right: 8px;
            box-shadow: 0 0 8px var(--accent-green);
            animation: pulse-glow 2s infinite;
        }

        @keyframes pulse-glow {
            0% { opacity: 1; box-shadow: 0 0 0 0 rgba(0, 255, 136, 0.5); }
            70% { opacity: 0.5; box-shadow: 0 0 0 10px rgba(0, 255, 136, 0); }
            100% { opacity: 1; box-shadow: 0 0 0 0 rgba(0, 255, 136, 0); }
        }

        /* Main Screen Container */
        .screen-container {
            width: 100%;
            height: 100%;
            padding-top: 60px; /* Offset for header */
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            z-index: 10;
        }

        /* Frame shell for sub views */
        .view-panel {
            display: none;
            width: 100%;
            height: 100%;
            padding: 40px;
        }

        .view-panel.active {
            display: block;
        }

        /* Mode 1: ASCII Art Intro View */
        .intro-layout {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
            text-align: center;
        }

        .ascii-art {
            color: var(--accent-green);
            font-size: 14px;
            line-height: 1.1;
            white-space: pre;
            margin-bottom: 40px;
            text-shadow: var(--border-glow);
            animation: ascii-glitch 5s infinite;
        }

        .intro-card {
            background: var(--bg-surface);
            border: 1px solid var(--border-color);
            padding: 24px 40px;
            max-width: 600px;
            text-align: left;
            box-shadow: var(--border-glow);
        }

        .intro-card p {
            color: #aaa;
            font-size: 13px;
            margin-bottom: 12px;
            line-height: 1.6;
        }

        /* Mode 2 & 3: Briefing presentation iframe styles */
        .iframe-container {
            width: 100%;
            height: 100%;
            position: relative;
            background: #000;
        }

        .briefing-iframe {
            width: 100%;
            height: 100%;
            border: none;
            background: #000;
        }

        /* Mode 4: Challenge Screen Layout */
        .challenge-layout {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 40px;
            align-items: center;
            height: 100%;
            padding: 20px;
        }

        .challenge-details {
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .challenge-badge {
            display: inline-block;
            color: var(--accent-cyan);
            border: 1px solid var(--accent-cyan);
            padding: 6px 16px;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 24px;
            width: fit-content;
        }

        .challenge-title {
            font-size: 54px;
            font-weight: 700;
            color: #ffffff;
            margin-bottom: 24px;
            line-height: 1.1;
            letter-spacing: -1px;
        }

        .challenge-card {
            background: var(--bg-surface);
            border: 1px solid var(--border-color);
            padding: 30px;
            border-radius: 4px;
            box-shadow: var(--border-glow);
        }

        .challenge-card h4 {
            color: var(--accent-green);
            font-size: 14px;
            margin-bottom: 16px;
            letter-spacing: 1px;
            text-transform: uppercase;
            border-bottom: 1px dashed rgba(0, 255, 136, 0.2);
            padding-bottom: 6px;
        }

        .challenge-card ul {
            list-style: none;
        }

        .challenge-card ul li {
            position: relative;
            padding-left: 20px;
            margin-bottom: 14px;
            color: #ccc;
            font-size: 16px;
            line-height: 1.5;
        }

        .challenge-card ul li::before {
            content: ">";
            position: absolute;
            left: 0;
            color: var(--accent-green);
        }

        /* Large Ticking Clock styles */
        .clock-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
        }

        .clock-lbl {
            font-size: 12px;
            color: #888;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 16px;
        }

        .giant-clock {
            font-size: 120px;
            font-weight: 700;
            color: #ffffff;
            letter-spacing: 2px;
            text-shadow: 0 0 20px rgba(255,255,255,0.05);
        }

        .clock-status {
            font-size: 14px;
            margin-top: 16px;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        /* Mode 5: Timeline schedule Layout */
        .schedule-layout {
            max-width: 1100px;
            margin: 0 auto;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .schedule-title {
            font-size: 32px;
            color: var(--accent-cyan);
            margin-bottom: 30px;
            text-align: center;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .timeline-container {
            border-left: 2px dashed rgba(255,255,255,0.1);
            padding-left: 40px;
            margin-left: 40px;
            display: flex;
            flex-direction: column;
            gap: 20px;
            max-height: 70vh;
            overflow-y: hidden;
            position: relative;
        }

        .timeline-item {
            display: grid;
            grid-template-columns: 120px 240px 1fr;
            align-items: center;
            position: relative;
            opacity: 0.4;
            transition: all 0.5s;
        }

        .timeline-item::before {
            content: " ";
            display: block;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #444;
            position: absolute;
            left: -47px;
            border: 2px solid var(--bg-base);
            transition: all 0.5s;
        }

        .timeline-item.completed {
            opacity: 0.7;
        }

        .timeline-item.completed::before {
            background: var(--accent-cyan);
            box-shadow: 0 0 10px var(--accent-cyan);
        }

        .timeline-item.active {
            opacity: 1;
            transform: scale(1.03);
            background: rgba(0, 255, 136, 0.03);
            border-left: 3px solid var(--accent-green);
            padding: 10px 20px;
            margin-left: -20px;
            box-shadow: var(--border-glow);
        }

        .timeline-item.active::before {
            background: var(--accent-green);
            box-shadow: 0 0 12px var(--accent-green);
            left: -48px;
            width: 14px;
            height: 14px;
        }

        .timeline-time {
            font-weight: 700;
            color: #888;
        }

        .timeline-item.active .timeline-time {
            color: var(--accent-green);
        }

        .timeline-name {
            font-size: 18px;
            font-weight: 700;
            color: #fff;
        }

        .timeline-desc {
            color: #888;
            font-size: 14px;
        }

        .timeline-item.active .timeline-desc {
            color: #ccc;
        }

        .status-tag {
            font-size: 11px;
            padding: 2px 8px;
            border-radius: 4px;
            text-transform: uppercase;
            width: fit-content;
            margin-top: 4px;
        }

        .status-tag.ok { border: 1px solid var(--accent-cyan); color: var(--accent-cyan); }
        .status-tag.run { border: 1px solid var(--accent-green); color: var(--accent-green); animation: pulse-glow 1.5s infinite; }
        .status-tag.pend { border: 1px solid #444; color: #666; }

        /* Announcement Ticker Overlay banner */
        .announcement-bar {
            position: fixed;
            top: -120px; /* Initially hidden */
            left: 0;
            width: 100%;
            background: rgba(0, 180, 216, 0.95);
            color: #000;
            padding: 24px 60px;
            display: flex;
            align-items: center;
            gap: 30px;
            z-index: 500;
            box-shadow: 0 5px 30px rgba(0, 180, 216, 0.3);
            border-bottom: 4px solid #fff;
            transition: top 0.5s cubic-bezier(0.19, 1, 0.22, 1);
        }

        .announcement-bar.visible {
            top: 0;
        }

        .announcement-badge {
            background: #000;
            color: var(--accent-cyan);
            font-weight: 700;
            padding: 6px 16px;
            font-size: 12px;
            letter-spacing: 2px;
            text-transform: uppercase;
            box-shadow: 0 0 10px rgba(0,0,0,0.3);
        }

        .announcement-content {
            font-size: 24px;
            font-weight: 700;
            letter-spacing: -0.5px;
            flex-grow: 1;
        }

        /* Panic Screen Flashing Alert Overlay */
        .alarm-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100vw; height: 100vh;
            background: rgba(0, 0, 0, 0.95);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            border: 20px solid var(--accent-red);
            animation: border-flash 0.5s infinite alternate;
        }

        .alarm-overlay.active {
            display: flex;
        }

        .alarm-title {
            color: var(--accent-red);
            font-size: 72px;
            font-weight: 700;
            letter-spacing: 2px;
            margin-bottom: 20px;
            animation: text-pulse 0.5s infinite alternate;
            text-shadow: 0 0 30px rgba(255, 51, 102, 0.6);
            text-align: center;
        }

        .alarm-subtitle {
            color: #ffffff;
            font-size: 24px;
            letter-spacing: 4px;
            text-transform: uppercase;
            margin-bottom: 60px;
            text-align: center;
        }

        .alarm-warning-icon {
            font-size: 120px;
            color: var(--accent-red);
            margin-bottom: 40px;
            animation: rotate-shake 1s infinite;
        }

        @keyframes border-flash {
            0% { border-color: var(--accent-red); box-shadow: inset 0 0 50px rgba(255, 51, 102, 0.8); }
            100% { border-color: #000; box-shadow: inset 0 0 0px rgba(0,0,0,0); }
        }

        @keyframes text-pulse {
            0% { transform: scale(0.98); opacity: 0.8; }
            100% { transform: scale(1.02); opacity: 1; }
        }

        @keyframes rotate-shake {
            0%, 100% { transform: rotate(0deg); }
            20% { transform: rotate(-8deg); }
            40% { transform: rotate(6deg); }
            60% { transform: rotate(-5deg); }
            80% { transform: rotate(4deg); }
        }

        /* ASCII Glitch Animation */
        @keyframes ascii-glitch {
            0%, 95%, 98% { transform: skew(0deg); opacity: 1; }
            96% { transform: skew(30deg); opacity: 0.5; color: var(--accent-cyan); }
            97% { transform: skew(-20deg); opacity: 0.8; color: var(--accent-red); }
            99% { transform: skew(10deg); opacity: 0.9; }
        }
    </style>
</head>
<body>

    <div class="ambient-glow"></div>

    <!-- Header Diagnostic Bar -->
    <div class="system-ticker">
        <div><span class="status-pulse"></span>SYS_UPLINK: <span id="ticker-uplink" class="ticker-logo">CONNECTING</span></div>
        <div>LATENCY: <span id="ticker-latency">0ms</span></div>
        <div>SYS: <span id="ticker-time">00:00:00</span></div>
    </div>

    <!-- Container for dynamic views -->
    <div class="screen-container">

        <!-- VIEW 1: INTRO ASCII SCREEN -->
        <div id="view-intro" class="view-panel view-layout">
            <div class="intro-layout">
                <div class="ascii-art">
  _    _ _   _  _____  _____ _______     _______ _______ ______ _____  
 | |  | | \ | |/ ____|/ ____|  __ \ \   / /  __ \__   __|  ____|  __ \ 
 | |  | |  \| | (___ | |    | |__) \ \_/ /| |__) | | |  | |__  | |  | |
 | |  | | . ` |\___ \| |    |  _  / \   / |  ___/  | |  |  __| | |  | |
 | |__| | |\  |____) | |____| | \ \  | |  | |      | |  | |____| |__| |
  \____/|_| \_|_____/ \_____|_|  \_\ |_|  |_|      |_|  |______|_____/ 
                </div>
                <div class="intro-card">
                    <p style="color: var(--accent-green); font-weight:700;">> RESTORATION SEQUENCE INITIATED...</p>
                    <p>> Target sector location: SquareHub Colombo Bunker</p>
                    <p>> Grid isolation: Active (Physical connections severed)</p>
                    <p>> Emergency generators initialized. System status: AWAITING ARCHITECT CLEARANCE...</p>
                </div>
            </div>
        </div>

        <!-- VIEW 2: MAIN BRIEFING presentation -->
        <div id="view-briefing_main" class="view-panel" style="padding:0;">
            <div class="iframe-container">
                <iframe id="iframe-main" class="briefing-iframe" src="../unscrypted_main_briefing.html"></iframe>
            </div>
        </div>

        <!-- VIEW 3: OVERLORD BRIEFING presentation -->
        <div id="view-briefing_overlord" class="view-panel" style="padding:0;">
            <div class="iframe-container">
                <iframe id="iframe-overlord" class="briefing-iframe" src="../unscrypted_overlord_briefing.html"></iframe>
            </div>
        </div>

        <!-- VIEW 4: ACTIVE CHALLENGE SCREEN -->
        <div id="view-challenge" class="view-panel">
            <div class="challenge-layout">
                <div class="challenge-details">
                    <div class="challenge-badge">ACTIVE PHASES OVERLAY</div>
                    <div class="challenge-title" id="disp-challenge-name">LOADING OBJECTIVES</div>
                    <div class="challenge-card">
                        <h4 id="disp-challenge-phase-lbl">MISSION MANDATES</h4>
                        <ul id="disp-challenge-rules">
                            <!-- Populated dynamically -->
                        </ul>
                    </div>
                </div>
                
                <div class="clock-container">
                    <div class="clock-lbl" id="disp-clock-lbl">TIME SECURED</div>
                    <div class="giant-clock" id="disp-clock">00:00</div>
                    <div class="clock-status" id="disp-clock-status" style="color: var(--accent-green);">SYSTEM ACTIVE</div>
                </div>
            </div>
        </div>

        <!-- VIEW 5: EVENT SCHEDULE TIMELINE -->
        <div id="view-schedule" class="view-panel">
            <div class="schedule-layout">
                <h3 class="schedule-title">UNSCRYPTED SYSTEM TIMELINE</h3>
                <div class="timeline-container" id="timeline-list">
                    <!-- Populated dynamically from script -->
                </div>
            </div>
        </div>

    </div>

    <!-- Announcement slide panel -->
    <div class="announcement-bar" id="announcement-overlay">
        <div class="announcement-badge">BROADCAST SIGNAL</div>
        <div class="announcement-content" id="announcement-msg">ATTENTION OPERATIVES: SYSTEM UPDATE DEPLOYING IN SECTOR 2.</div>
    </div>

    <!-- Panic Red Alert Fullscreen overlay -->
    <div class="alarm-overlay" id="alarm-panel">
        <div class="alarm-warning-icon">⚠</div>
        <div class="alarm-title">SYSTEM COMPROMISED</div>
        <div class="alarm-subtitle">!!! SECTOR THERMAL VENT COLLAPSE !!! STOP WORK & VENT COOLANT CELLS !!!</div>
    </div>

    <!-- Audio Initialization Overlay -->
    <div id="audio-init-overlay" style="position:fixed; top:0; left:0; width:100vw; height:100vh; background:var(--bg-base); z-index:9999; display:flex; align-items:center; justify-content:center; flex-direction:column; cursor:pointer;">
        <div style="color:var(--accent-cyan); font-size:24px; font-weight:700; border:2px solid var(--accent-cyan); padding:24px 48px; border-radius:4px; box-shadow:0 0 20px rgba(0,229,255,0.2); animation:pulse-glow 2s infinite;">
            [CLICK ANYWHERE TO INITIALIZE AUDIO SUBSYSTEMS]
        </div>
        <div style="color:#666; font-size:12px; margin-top:20px;">Browser autoplay policy override required.</div>
    </div>

    <!-- Offline Indicator Ticker -->
    <div id="offline-indicator" style="position:fixed; bottom:10px; right:20px; font-size:9px; color:var(--accent-red); font-weight:700; z-index:2000; letter-spacing:1px; display:none; text-transform:uppercase;">[!] OFFLINE MODE: SIGNAL INTERRUPTED - RUNNING AUTONOMOUS SECURE STATE</div>

    <!-- Synthesizer, Polling, and dynamic page controllers -->
    <script>
        // Web Audio API Synthesized Siren Engine
        class SirenSynthesizer {
            constructor() {
                this.audioCtx = null;
                this.osc1 = null;
                this.osc2 = null;
                this.lfo = null;
                this.gainNode = null;
                this.isPlaying = false;
            }

            init() {
                if (this.audioCtx) return;
                // Create context
                const AudioContextClass = window.AudioContext || window.webkitAudioContext;
                this.audioCtx = new AudioContextClass();
                
                // Gain Master Volume Node
                this.gainNode = this.audioCtx.createGain();
                this.gainNode.gain.setValueAtTime(0.001, this.audioCtx.currentTime); // fade-in from 0
                this.gainNode.connect(this.audioCtx.destination);
            }

            start() {
                this.init();
                if (this.isPlaying) return;
                
                // Resume context if suspended (browser security block)
                if (this.audioCtx.state === 'suspended') {
                    this.audioCtx.resume();
                }

                const now = this.audioCtx.currentTime;

                // Osc 1: Core Frequency Tone (Sawtooth)
                this.osc1 = this.audioCtx.createOscillator();
                this.osc1.type = 'sawtooth';
                this.osc1.frequency.setValueAtTime(550, now);

                // Osc 2: Chorused detune (Square)
                this.osc2 = this.audioCtx.createOscillator();
                this.osc2.type = 'square';
                this.osc2.frequency.setValueAtTime(554, now);

                // LFO: Creates the sweeping "WEE-WOO" sweep modulation
                this.lfo = this.audioCtx.createOscillator();
                this.lfo.type = 'sine';
                this.lfo.frequency.setValueAtTime(1.5, now); // Sweep rate: 1.5 sweeps per second

                // LFO depth multiplier gain
                const lfoGain = this.audioCtx.createGain();
                lfoGain.gain.setValueAtTime(250, now); // frequency modulation sweep offset (+/- 250Hz)

                // Wire sweep to oscillator frequencies
                this.lfo.connect(lfoGain);
                lfoGain.connect(this.osc1.frequency);
                lfoGain.connect(this.osc2.frequency);

                // Wire output to master gain
                this.osc1.connect(this.gainNode);
                this.osc2.connect(this.gainNode);

                // Fire sources
                this.osc1.start(now);
                this.osc2.start(now);
                this.lfo.start(now);

                // Soft fade in to prevent sudden click pops
                this.gainNode.gain.cancelScheduledValues(now);
                this.gainNode.gain.linearRampToValueAtTime(0.15, now + 0.3); // max target volume 15%

                this.isPlaying = true;
            }

            stop() {
                if (!this.isPlaying) return;
                const now = this.audioCtx.currentTime;

                // Soft fade out
                this.gainNode.gain.cancelScheduledValues(now);
                this.gainNode.gain.linearRampToValueAtTime(0.001, now + 0.5);

                setTimeout(() => {
                    if (this.osc1) { this.osc1.stop(); this.osc1.disconnect(); }
                    if (this.osc2) { this.osc2.stop(); this.osc2.disconnect(); }
                    if (this.lfo) { this.lfo.stop(); this.lfo.disconnect(); }
                    this.isPlaying = false;
                }, 600);
            }
        }

        const siren = new SirenSynthesizer();

        // Audio initialization click handler
        document.getElementById('audio-init-overlay').addEventListener('click', function() {
            // Touch the audio context to unlock it
            siren.init();
            if (siren.audioCtx.state === 'suspended') {
                siren.audioCtx.resume();
            }
            this.style.display = 'none';
        });

        // Parse screen ID from URL (e.g. ?id=main or ?id=overlord)
        const urlParams = new URLSearchParams(window.location.search);
        const myScreenId = urlParams.get('id') || 'main'; // Default to main

        // System Constants & Variables
        const syncUrl = 'sync.php';
        let serverState = {};
        let activeView = 'intro';
        let lastAnnouncement = '';

        // Schedule Data schema matching controller
        const scheduleData = {
            perimeter_check: { time: "08:30", name: "Perimeter Check", desc: "Badge scans, biometric registrations, and sector triage.", mandates: ["Present confirmation QR code for authentication.", "Verify badge placement with bunker coordinators.", "Assemble in primary sector coordinate limits."] },
            squad_cohesion: { time: "09:30", name: "Squad Cohesion (Ice Breaker)", desc: "Quick rapid-scavenge squad warm-up.", mandates: ["Locate hidden signal node markers inside the Havlock bunker.", "Assemble squad in quadrant core.", "Verify team channel connectivity."] },
            the_breach: { time: "10:00", name: "The Breach (Staircase)", desc: "The physical stair challenge upward.", mandates: ["Squads climb the physical stairs under gravity simulations.", "Avoid elevator pathways; grid power collapsed.", "Acquire the initial analog Logic Notes at the summit."] },
            general_briefing: { time: "10:15", name: "General Briefing", desc: "System restoration guidelines mapping.", mandates: ["Listen to the core reactor restoration directive.", "Analyze system dependency paths.", "Prepare blueprint assets."] },
            the_split: { time: "10:30", name: "The Split (Leaders vs Nodes)", desc: "Dividing command and scavenger nodes.", mandates: ["Overlords partition systems into sector domains.", "Scavengers isolate build components.", "Formulate transmission protocols."] },
            pen_paper: { time: "10:45", name: "Pen & Paper Challenge", desc: "Analog logic drafting session.", mandates: ["Draw database entity relationship diagrams completely on paper.", "Draft full REST API request/response contracts on sheets.", "Keyboards strictly disabled during this phase."] },
            egg_drop_build: { time: "11:15", name: "Egg Drop - Build", desc: "Constructing containment cells.", mandates: ["Build shockproof cells using waste materials.", "Enforce cargo shock absorption dynamics.", "Log capsule weight specs."] },
            egg_drop_execute: { time: "11:35", name: "Egg Drop - Execute", desc: "Gravitational stress testing.", mandates: ["Drop containment cells down vertical bunker shafts.", "Extract cargo to confirm structural integrity.", "Penalty minutes added if cargo cracks."] },
            main_hackathon: { time: "11:45", name: "Main Hackathon & Rations", desc: "The 2.75-hour server code sprints.", mandates: ["Rebuild depleted reactor microservices in sandbox.", "Implement verification logic and scan portals.", "Rations distributed in quadrant 3."] },
            coolant_failure: { time: "14:30", name: "Coolant Failure (Bottle Flip)", desc: "Emergency physical coolant task.", mandates: ["Reactor coolant valves stuck. Step away from terminals immediately.", "Manually rotate coolant bottles 360 degrees to land upright.", "Stabilize cell levels before terminal lockouts trigger."] },
            final_sprint: { time: "14:45", name: "Main Hackathon - Final Sprint", desc: "Final reactor assembly run.", mandates: ["Polish codebase implementations.", "Sanitize terminal parameters.", "Push final master codes to repository."] },
            code_freeze: { time: "15:30", name: "Code Freeze", desc: "Blast doors locked; servers shut down.", mandates: ["All keyboard activity ceases instantly.", "Push access revoked. Terminal signals offline.", "Prepare presentations for Council review."] },
            final_evaluations: { time: "15:45", name: "Final Evaluations", desc: "Demonstrations to Overlord Council.", mandates: ["Present restored system architecture.", "Trigger check-in and clearance test cases.", "Evaluate UI response and speed index ratings."] },
            selection: { time: "16:45", name: "Core Architect Selection", desc: "Victory integration ceremony.", mandates: ["Review overall hackathon score tables.", "Anoint the winning Master Core Architect.", "Final reactor connection ceremony."] }
        };

        // Pointer Auto-Hiding Controller
        let cursorTimer;
        document.addEventListener('mousemove', () => {
            document.body.classList.remove('hide-cursor');
            clearTimeout(cursorTimer);
            cursorTimer = setTimeout(() => {
                document.body.classList.add('hide-cursor');
            }, 2000);
        });

        // Polling Sync Routine
        let consecutiveFailures = 0;
        async function fetchSystemState() {
            try {
                const startFetch = Date.now();
                const tsQuery = serverState.update_timestamp ? `?ts=${serverState.update_timestamp}` : '';
                const response = await fetch(syncUrl + tsQuery);
                if (!response.ok) throw new Error('Gateway Offline');
                
                const data = await response.json();
                
                consecutiveFailures = 0;
                document.getElementById('offline-indicator').style.display = 'none';

                // Keep latency metrics up to date
                const latency = Date.now() - startFetch;
                document.getElementById('ticker-latency').textContent = `${latency}ms`;
                document.getElementById('ticker-uplink').textContent = 'SECURED';
                document.getElementById('ticker-uplink').style.color = 'var(--accent-green)';
                
                if (data.status === 'unchanged') {
                    updateProjectorTimer();
                    return;
                }
                
                serverState = data;
                applyStateToProjector();
            } catch (err) {
                console.error('Projector sync error:', err);
                consecutiveFailures++;
                if (consecutiveFailures >= 3) {
                    document.getElementById('offline-indicator').style.display = 'block';
                }
                document.getElementById('ticker-uplink').textContent = 'BROKEN';
                document.getElementById('ticker-uplink').style.color = 'var(--accent-red)';
            }
        }

        // Apply incoming state parameters to Projector Displays
        function applyStateToProjector() {
            // Retrieve target screen state (fallback to legacy root if migrating)
            const targetState = (serverState.screens && serverState.screens[myScreenId]) 
                                    ? serverState.screens[myScreenId] 
                                    : { mode: serverState.mode || 'intro', slide_index: serverState.slide_index || 0 };

            // 1. Toggle screen layouts
            if (activeView !== targetState.mode) {
                document.querySelectorAll('.view-panel').forEach(p => p.classList.remove('active'));
                const newPanel = document.getElementById(`view-${targetState.mode}`);
                if (newPanel) {
                    newPanel.classList.add('active');
                    activeView = targetState.mode;
                }
            }

            // 2. Control active briefing slides via iframe messages
            if (targetState.mode === 'briefing_main') {
                const frame = document.getElementById('iframe-main');
                if (frame && frame.contentWindow) {
                    frame.contentWindow.postMessage({ action: 'goToSlide', index: targetState.slide_index }, '*');
                }
            } else if (targetState.mode === 'briefing_overlord') {
                const frame = document.getElementById('iframe-overlord');
                if (frame && frame.contentWindow) {
                    frame.contentWindow.postMessage({ action: 'goToSlide', index: targetState.slide_index }, '*');
                }
            }

            // 3. Challenge Screen dynamic details
            if (serverState.mode === 'challenge') {
                const challengeKey = serverState.active_challenge;
                const challenge = scheduleData[challengeKey] || { name: "SYSTEM OBJECTIVE", mandates: ["Follow commander orders."] };
                
                document.getElementById('disp-challenge-name').textContent = challenge.name.toUpperCase();
                document.getElementById('disp-challenge-phase-lbl').textContent = `${challengeKey.replace('_', ' ').toUpperCase()} PARAMETERS`;
                
                const rulesUl = document.getElementById('disp-challenge-rules');
                rulesUl.innerHTML = '';
                challenge.mandates.forEach(m => {
                    const li = document.createElement('li');
                    li.textContent = m;
                    rulesUl.appendChild(li);
                });
            }

            // 4. Update timeline schedules
            if (serverState.mode === 'schedule') {
                renderTimeline();
            }

            // 5. Broadcast Announcements Banner
            const announceBar = document.getElementById('announcement-overlay');
            const announceMsg = document.getElementById('announcement-msg');
            
            if (serverState.custom_announcement && serverState.custom_announcement.trim() !== '') {
                if (lastAnnouncement !== serverState.custom_announcement) {
                    announceMsg.textContent = serverState.custom_announcement.toUpperCase();
                    announceBar.classList.add('visible');
                    // Play alert chirp sound via quick web audio synth
                    playAlertChirp();
                    lastAnnouncement = serverState.custom_announcement;
                }
            } else {
                announceBar.classList.remove('visible');
                lastAnnouncement = '';
            }

            // 6. Security Panic Alarm
            const alarmPanel = document.getElementById('alarm-panel');
            if (serverState.alarm_active) {
                alarmPanel.classList.add('active');
                siren.start();
            } else {
                alarmPanel.classList.remove('active');
                siren.stop();
            }

            updateProjectorTimer();
        }

        // Ticks and displays massive clocks
        let alarmTriggered = false;
        function updateProjectorTimer() {
            if (!serverState.update_timestamp) return;

            let elapsedSeconds = serverState.timer_elapsed;
            if (serverState.timer_active) {
                const now = Date.now();
                const delta = (now - serverState.timer_start_time) / 1000;
                elapsedSeconds += delta;
            }

            let displayTime = 0;
            if (serverState.timer_mode === 'countdown') {
                displayTime = Math.max(0, serverState.timer_duration - elapsedSeconds);
                
                // Auto trigger siren alarm when countdown hits 00:00 (Scheduled Alarm)
                if (displayTime <= 0 && serverState.timer_active && serverState.auto_alarm_at_zero) {
                    if (!serverState.alarm_active && !alarmTriggered) {
                        alarmTriggered = true;
                        serverState.alarm_active = true;
                        serverState.timer_active = false;
                        serverState.timer_elapsed = serverState.timer_duration;
                        applyStateToProjector();
                        
                        // Push alarm activation to PHP server
                        fetch(syncUrl, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                alarm_active: true,
                                timer_active: false,
                                timer_elapsed: serverState.timer_duration
                            })
                        }).catch(e => console.error("Auto-alarm sync failure:", e));
                    }
                }
            } else {
                displayTime = elapsedSeconds;
            }
            if (displayTime > 0) {
                alarmTriggered = false;
            }

            displayTime = Math.floor(displayTime);
            const hrs = Math.floor(displayTime / 3600);
            const mins = Math.floor((displayTime % 3600) / 60);
            const secs = displayTime % 60;
            
            const clockEl = document.getElementById('disp-clock');
            if (hrs > 0) {
                clockEl.textContent = `${hrs.toString().padStart(2, '0')}:${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
            } else {
                clockEl.textContent = `${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
            }

            // Warn visually when countdown timer hits critical bounds (< 60s)
            if (serverState.timer_mode === 'countdown' && displayTime < 60 && displayTime > 0) {
                clockEl.style.color = 'var(--accent-red)';
                clockEl.style.animation = 'pulse-glow 0.8s infinite alternate';
                document.getElementById('disp-clock-status').textContent = 'CRITICAL MARGIN';
                document.getElementById('disp-clock-status').style.color = 'var(--accent-red)';
            } else {
                clockEl.style.color = '#ffffff';
                clockEl.style.animation = 'none';
                document.getElementById('disp-clock-status').textContent = serverState.timer_active ? 'TIMER RUNNING' : 'TIMER PAUSED';
                document.getElementById('disp-clock-status').style.color = serverState.timer_active ? 'var(--accent-green)' : 'var(--accent-amber)';
            }
        }

        // Timeline drawing loop
        function renderTimeline() {
            const container = document.getElementById('timeline-list');
            container.innerHTML = '';
            
            const keys = Object.keys(scheduleData);
            const timelineStates = serverState.timeline_states || {};
            let activeFound = false;

            keys.forEach(k => {
                const item = scheduleData[k];
                const customState = timelineStates[k];
                
                // Hide timeline item if chosen to hide
                if (customState === 'hidden') {
                    return;
                }
                
                const div = document.createElement('div');
                div.className = 'timeline-item';
                
                let statusTag = '';
                if (customState) {
                    if (customState === 'completed') {
                        div.classList.add('completed');
                        statusTag = '<span class="status-tag ok">[OK]</span>';
                    } else if (customState === 'active') {
                        div.classList.add('active');
                        statusTag = '<span class="status-tag run">[ACTIVE]</span>';
                        activeFound = true;
                    } else if (customState === 'pending') {
                        statusTag = '<span class="status-tag pend">[PENDING]</span>';
                    }
                } else {
                    // Fallback to legacy index calculation
                    if (k === serverState.active_challenge) {
                        div.classList.add('active');
                        statusTag = '<span class="status-tag run">[ACTIVE]</span>';
                        activeFound = true;
                    } else if (!activeFound) {
                        div.classList.add('completed');
                        statusTag = '<span class="status-tag ok">[OK]</span>';
                    } else {
                        statusTag = '<span class="status-tag pend">[PENDING]</span>';
                    }
                }

                div.innerHTML = `
                    <div class="timeline-time">${item.time}</div>
                    <div class="timeline-name">${item.name} ${statusTag}</div>
                    <div class="timeline-desc">${item.desc}</div>
                `;
                container.appendChild(div);
            });
        }

        // Quick alert synthesizer chirp for notification arrivals
        function playAlertChirp() {
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                const ctx = new AudioCtx();
                const now = ctx.currentTime;
                
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                
                osc.type = 'sine';
                osc.frequency.setValueAtTime(880, now); // high pitch A
                osc.frequency.exponentialRampToValueAtTime(1760, now + 0.15); // sweep upward
                
                gain.gain.setValueAtTime(0.1, now);
                gain.gain.exponentialRampToValueAtTime(0.001, now + 0.18);
                
                osc.connect(gain);
                gain.connect(ctx.destination);
                
                osc.start(now);
                osc.stop(now + 0.2);
            } catch(e) {}
        }

        // Header time clocks
        setInterval(() => {
            const date = new Date();
            const hrs = date.getHours().toString().padStart(2, '0');
            const mins = date.getMinutes().toString().padStart(2, '0');
            const secs = date.getSeconds().toString().padStart(2, '0');
            document.getElementById('ticker-time').textContent = `${hrs}:${mins}:${secs}`;
        }, 1000);

        // Core loops
        document.addEventListener('DOMContentLoaded', () => {
            // First fetch
            fetchSystemState();
            
            // Tight sync loop polling every 400ms
            setInterval(fetchSystemState, 400);

            // Clock smooth rendering loop running every 200ms
            setInterval(updateProjectorTimer, 200);

            // Ensure slides sync immediately when iframes finish loading (resolves display:none load lag)
            document.getElementById('iframe-main').addEventListener('load', () => {
                const targetState = (serverState.screens && serverState.screens[myScreenId]) ? serverState.screens[myScreenId] : serverState;
                const frame = document.getElementById('iframe-main');
                if (frame && frame.contentWindow && targetState.slide_index !== undefined) {
                    frame.contentWindow.postMessage({ action: 'goToSlide', index: targetState.slide_index }, '*');
                }
            });
            document.getElementById('iframe-overlord').addEventListener('load', () => {
                const targetState = (serverState.screens && serverState.screens[myScreenId]) ? serverState.screens[myScreenId] : serverState;
                const frame = document.getElementById('iframe-overlord');
                if (frame && frame.contentWindow && targetState.slide_index !== undefined) {
                    frame.contentWindow.postMessage({ action: 'goToSlide', index: targetState.slide_index }, '*');
                }
            });
        });
    </script>
</body>
</html>
