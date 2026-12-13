<?php
$name = htmlspecialchars($_GET['name'] ?? 'Authorized Agent', ENT_QUOTES, 'UTF-8');
$regId = htmlspecialchars($_GET['id'] ?? 'N/A', ENT_QUOTES, 'UTF-8');
$code = htmlspecialchars($_GET['code'] ?? ($_GET['c'] ?? 'XXXXXXXX'), ENT_QUOTES, 'UTF-8');
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
$host = $_SERVER['HTTP_HOST'] ?? 'unscrypted.thegenerationalpha.com';
$requestUri = $_SERVER['REQUEST_URI'] ?? '/clearance/XXXXXXXX?id=N/A&name=Agent';
$fullUrl = $protocol . "://" . $host . $requestUri;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UNSCRYPTED — Sector Clearance Pass</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700;900&family=Share+Tech+Mono&family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --neon-green: #00ff66;
            --neon-green-glow: rgba(0, 255, 102, 0.4);
            --neon-cyan: #00f0ff;
            --neon-cyan-glow: rgba(0, 240, 255, 0.4);
            --dark-bg: #0a0a0f;
            --glass-bg: rgba(16, 16, 24, 0.65);
            --glass-border: rgba(255, 255, 255, 0.08);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background-color: var(--dark-bg);
            color: #ffffff;
            font-family: 'Outfit', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow-x: hidden;
            position: relative;
            padding: 20px;
        }
        .background-grid {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background-image: 
                linear-gradient(rgba(0, 255, 102, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(0, 255, 102, 0.03) 1px, transparent 1px);
            background-size: 30px 30px;
            z-index: 1;
            pointer-events: none;
        }
        .glow-sphere {
            position: fixed;
            width: 600px; height: 600px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(0, 255, 102, 0.05) 0%, transparent 70%);
            top: -200px; left: -200px;
            z-index: 1;
            pointer-events: none;
            filter: blur(80px);
        }
        .glow-sphere-2 {
            position: fixed;
            width: 500px; height: 500px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(0, 240, 255, 0.05) 0%, transparent 70%);
            bottom: -150px; right: -150px;
            z-index: 1;
            pointer-events: none;
            filter: blur(80px);
        }
        .crt-scanlines {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: linear-gradient(rgba(18, 16, 16, 0) 50%, rgba(0, 0, 0, 0.25) 50%), linear-gradient(90deg, rgba(255, 0, 0, 0.06), rgba(0, 255, 0, 0.02), rgba(0, 0, 255, 0.06));
            background-size: 100% 4px, 6px 100%;
            z-index: 999;
            pointer-events: none;
            opacity: 0.85;
        }
        @keyframes scanline {
            0% { transform: translateY(-100%); }
            100% { transform: translateY(100vh); }
        }
        .scanline-bar {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 6px;
            background: rgba(0, 255, 102, 0.08);
            box-shadow: 0 0 10px rgba(0, 255, 102, 0.2);
            animation: scanline 8s linear infinite;
            z-index: 2;
            pointer-events: none;
        }
        .ticket-wrapper {
            position: relative;
            z-index: 10;
            max-width: 480px;
            width: 100%;
            animation: fadeIn 1s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        .cyber-ticket {
            background: var(--glass-bg);
            backdrop-filter: blur(25px);
            -webkit-backdrop-filter: blur(25px);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 
                0 30px 60px rgba(0, 0, 0, 0.6),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .cyber-ticket::before {
            content: '';
            position: absolute;
            top: 0; left: 0;
            width: 40px; height: 40px;
            border-top: 3px solid var(--neon-green);
            border-left: 3px solid var(--neon-green);
            border-top-left-radius: 20px;
        }
        .cyber-ticket::after {
            content: '';
            position: absolute;
            bottom: 0; right: 0;
            width: 40px; height: 40px;
            border-bottom: 3px solid var(--neon-cyan);
            border-right: 3px solid var(--neon-cyan);
            border-bottom-right-radius: 20px;
        }
        .glow-accent {
            position: absolute;
            top: 0; right: 0;
            width: 40px; height: 40px;
            border-top: 3px solid var(--neon-cyan);
            border-right: 3px solid var(--neon-cyan);
            border-top-right-radius: 20px;
        }
        .glow-accent-2 {
            position: absolute;
            bottom: 0; left: 0;
            width: 40px; height: 40px;
            border-bottom: 3px solid var(--neon-green);
            border-left: 3px solid var(--neon-green);
            border-bottom-left-radius: 20px;
        }
        .header-logo {
            font-family: 'Share Tech Mono', monospace;
            color: var(--neon-green);
            letter-spacing: 3px;
            font-size: 13px;
            margin-bottom: 5px;
            text-transform: uppercase;
            text-shadow: 0 0 10px var(--neon-green-glow);
        }
        .clearance-status {
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(0, 255, 102, 0.08);
            border: 1px solid rgba(0, 255, 102, 0.25);
            padding: 8px 16px;
            border-radius: 30px;
            margin-bottom: 25px;
            box-shadow: 0 0 15px rgba(0, 255, 102, 0.05);
        }
        .pulse-dot {
            width: 8px; height: 8px;
            border-radius: 50%;
            background-color: var(--neon-green);
            box-shadow: 0 0 8px var(--neon-green);
            animation: pulse 1.8s infinite;
        }
        .status-text {
            font-family: 'Orbitron', sans-serif;
            font-size: 11px;
            font-weight: 700;
            color: var(--neon-green);
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }
        .approved-stamp {
            position: absolute;
            right: 20px; top: 20px;
            border: 2px dashed rgba(0, 255, 102, 0.3);
            color: rgba(0, 255, 102, 0.3);
            font-family: 'Share Tech Mono', monospace;
            padding: 4px 8px;
            font-size: 10px;
            border-radius: 4px;
            transform: rotate(8deg);
            pointer-events: none;
            letter-spacing: 1px;
        }
        .agent-details {
            width: 100%;
            border-top: 1px dashed rgba(255, 255, 255, 0.12);
            border-bottom: 1px dashed rgba(255, 255, 255, 0.12);
            padding: 20px 0;
            margin-bottom: 25px;
        }
        .detail-row {
            display: flex;
            flex-direction: column;
            margin-bottom: 15px;
        }
        .detail-row:last-child { margin-bottom: 0; }
        .detail-label {
            font-family: 'Share Tech Mono', monospace;
            font-size: 11px;
            color: #8c8c9e;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin-bottom: 4px;
        }
        .detail-value {
            font-size: 18px;
            font-weight: 800;
            color: #ffffff;
            letter-spacing: 0.5px;
            word-break: break-word;
            overflow-wrap: break-word;
        }
        .detail-value.name-highlight {
            font-family: 'Orbitron', sans-serif;
            color: #ffffff;
            font-size: 20px;
            text-shadow: 0 0 10px rgba(255, 255, 255, 0.1);
        }
        .detail-value.code-highlight {
            font-family: 'Share Tech Mono', monospace;
            color: var(--neon-cyan);
            font-size: 22px;
            text-shadow: 0 0 10px var(--neon-cyan-glow);
            letter-spacing: 2px;
        }
        .detail-value.id-highlight {
            font-family: 'Share Tech Mono', monospace;
            font-size: 12px;
            color: #a5a5c5;
            word-break: break-all;
        }
        .qr-frame {
            border: 2px solid rgba(0, 240, 255, 0.2);
            background: rgba(0, 240, 255, 0.02);
            padding: 15px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 
                0 0 25px rgba(0, 240, 255, 0.05),
                inset 0 0 15px rgba(0, 240, 255, 0.02);
            position: relative;
        }
        .qr-frame::before {
            content: '';
            position: absolute;
            top: -2px; left: -2px;
            width: 15px; height: 15px;
            border-top: 2px solid var(--neon-cyan);
            border-left: 2px solid var(--neon-cyan);
        }
        .qr-frame::after {
            content: '';
            position: absolute;
            bottom: -2px; right: -2px;
            width: 15px; height: 15px;
            border-bottom: 2px solid var(--neon-cyan);
            border-right: 2px solid var(--neon-cyan);
        }
        .qr-code-img {
            display: block;
            width: 160px; height: 160px;
            border-radius: 6px;
        }
        .event-info {
            width: 100%;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.04);
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .info-cell { display: flex; flex-direction: column; }
        .info-label {
            font-family: 'Share Tech Mono', monospace;
            font-size: 10px;
            color: #8c8c9e;
            text-transform: uppercase;
            margin-bottom: 3px;
        }
        .info-value {
            font-size: 12px;
            font-weight: 600;
            color: #ffffff;
        }

        /* Action buttons row */
        .btn-row {
            display: flex;
            gap: 10px;
            width: 100%;
        }
        .btn-action {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            flex: 1;
            background: linear-gradient(135deg, rgba(0, 255, 102, 0.15) 0%, rgba(0, 240, 255, 0.15) 100%);
            border: 1px solid rgba(0, 255, 102, 0.3);
            color: #ffffff;
            font-family: 'Orbitron', sans-serif;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1px;
            padding: 12px 16px;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            text-decoration: none;
            text-transform: uppercase;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
            position: relative;
            overflow: hidden;
        }
        .btn-action::before {
            content: '';
            position: absolute;
            top: 0; left: -100%;
            width: 100%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.15), transparent);
            transition: 0.5s;
        }
        .btn-action:hover {
            border-color: var(--neon-cyan);
            box-shadow: 0 0 25px rgba(0, 240, 255, 0.25), inset 0 0 10px rgba(0, 240, 255, 0.1);
            transform: translateY(-2px);
        }
        .btn-action:hover::before { left: 100%; }
        .btn-action:active { transform: scale(0.98); }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 255, 255, 0.15);
        }

        /* Save instruction */
        .save-tip {
            margin-top: 15px;
            text-align: center;
            font-size: 0.7rem;
            color: rgba(255, 255, 255, 0.3);
            letter-spacing: 1px;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes pulse {
            0% { transform: scale(1); opacity: 0.7; }
            50% { transform: scale(1.15); opacity: 1; box-shadow: 0 0 12px var(--neon-green); }
            100% { transform: scale(1); opacity: 0.7; }
        }

        /* ── Responsive ── */
        @media (max-width: 768px) {
            body { padding: 16px; }
            .cyber-ticket { padding: 24px; }
        }
        @media (max-width: 480px) {
            body { padding: 12px; }
            .cyber-ticket { padding: 18px; border-radius: 16px; }
            .cyber-ticket::before, .cyber-ticket::after,
            .glow-accent, .glow-accent-2 {
                width: 30px; height: 30px;
            }
            .detail-value { font-size: 15px; }
            .detail-value.name-highlight { font-size: 16px; }
            .detail-value.code-highlight { font-size: 18px; }
            .detail-value.id-highlight { font-size: 11px; }
            .qr-code-img { width: 140px; height: 140px; }
            .approved-stamp { font-size: 8px; right: 14px; top: 14px; padding: 3px 6px; }
            .header-logo { font-size: 11px; letter-spacing: 2px; }
            .btn-row { flex-direction: column; }
            .btn-action { font-size: 10px; padding: 11px 14px; }
            .event-info { gap: 10px; padding: 12px; }
            .info-value { font-size: 11px; }
        }

        /* Print styles */
        @media print {
            body { background: white; padding: 0; }
            .crt-scanlines, .scanline-bar, .background-grid, .glow-sphere, .glow-sphere-2 { display: none; }
            .cyber-ticket { 
                background: white; 
                border: 2px solid #333; 
                box-shadow: none;
                color: #000;
            }
            .detail-value, .status-text, .header-logo { color: #000; text-shadow: none; }
            .detail-value.code-highlight { color: #006666; }
            .btn-row, .save-tip { display: none; }
        }
    </style>
</head>
<body>
    <div class="crt-scanlines"></div>
    <div class="scanline-bar"></div>
    <div class="background-grid"></div>
    <div class="glow-sphere"></div>
    <div class="glow-sphere-2"></div>
    <div class="ticket-wrapper">
        <div class="cyber-ticket">
            <div class="glow-accent"></div>
            <div class="glow-accent-2"></div>
            <div class="approved-stamp">SECTOR CLEARANCE</div>
            <div class="header-logo">// WASTELAND.ACCESS.UPLINK</div>
            <div class="clearance-status">
                <div class="pulse-dot"></div>
                <div class="status-text">Clearance Granted</div>
            </div>
            <div class="qr-frame">
                <img class="qr-code-img" src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&color=00ff66&bgcolor=0a0a0f&data=<?php echo urlencode($fullUrl); ?>" alt="Access QR Code">
            </div>
            <div class="agent-details">
                <div class="detail-row">
                    <div class="detail-label">Survivor Name</div>
                    <div class="detail-value name-highlight"><?php echo $name; ?></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Completion Code</div>
                    <div class="detail-value code-highlight"><?php echo $code; ?></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Registration Hash</div>
                    <div class="detail-value id-highlight"><?php echo $regId; ?></div>
                </div>
            </div>
            <div class="event-info">
                <div class="info-cell">
                    <div class="info-label">Sector Time</div>
                    <div class="info-value">May 24th, 2026 @ 09:00 AM</div>
                </div>
                <div class="info-cell">
                    <div class="info-label">Coordinates</div>
                    <div class="info-value">SquareHub, Colombo</div>
                </div>
            </div>
            <div class="btn-row">
                <a href="javascript:window.print();" class="btn-action" id="printBtn">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                    Save Pass
                </a>
                <button class="btn-action btn-secondary" id="shareBtn" onclick="sharePass()">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line></svg>
                    Share
                </button>
            </div>
            <div class="save-tip">Screenshot this pass or save it for event check-in</div>
        </div>
    </div>
    <script>
        function sharePass() {
            if (navigator.share) {
                navigator.share({
                    title: 'UNSCRYPTED — Sector Clearance Pass',
                    text: 'My UNSCRYPTED clearance pass. Completion Code: <?php echo $code; ?>',
                    url: window.location.href
                }).catch(() => {});
            } else {
                navigator.clipboard.writeText(window.location.href).then(() => {
                    const btn = document.getElementById('shareBtn');
                    btn.innerHTML = '<span>LINK COPIED!</span>';
                    setTimeout(() => {
                        btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line></svg> Share';
                    }, 2000);
                });
            }
        }
    </script>
</body>
</html>
