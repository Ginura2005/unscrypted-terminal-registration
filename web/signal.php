<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UNSCRYPTED | Intercepted Wasteland Beacon</title>
    <link href="https://fonts.googleapis.com/css2?family=Share+Tech+Mono&display=swap" rel="stylesheet">
    <style>
        :root {
            --neon-green: #00ff66;
            --dark-bg: #020804;
            --panel-bg: rgba(2, 12, 4, 0.85);
            --border-color: rgba(0, 255, 102, 0.4);
            --scanline: rgba(0, 255, 102, 0.04);
            --amber: #ffaa00;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background-color: var(--dark-bg);
            color: var(--neon-green);
            font-family: 'Share Tech Mono', monospace;
            margin: 0;
            padding: 20px;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            overflow-x: hidden;
            position: relative;
        }
        #matrixCanvas {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            z-index: 1;
            opacity: 0.12;
            pointer-events: none;
        }
        body::before {
            content: " ";
            display: block;
            position: fixed;
            top: 0; left: 0; bottom: 0; right: 0;
            background: linear-gradient(var(--scanline) 50%, rgba(0,0,0,0.3) 50%), linear-gradient(90deg, rgba(255,0,0,0.04), rgba(0,255,0,0.02), rgba(0,0,255,0.04));
            background-size: 100% 4px, 6px 100%;
            z-index: 1000;
            pointer-events: none;
        }
        body::after {
            content: " ";
            display: block;
            position: fixed;
            top: 0; left: 0; bottom: 0; right: 0;
            background: rgba(18, 16, 16, 0.1);
            opacity: 0;
            z-index: 999;
            pointer-events: none;
            animation: flicker 0.15s infinite;
        }
        @keyframes flicker {
            0% { opacity: 0.015; }
            50% { opacity: 0.028; }
            100% { opacity: 0.015; }
        }
        .matrix-container {
            max-width: 750px;
            width: 100%;
            background: var(--panel-bg);
            border: 1px solid var(--neon-green);
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 0 30px rgba(0, 255, 102, 0.25), inset 0 0 20px rgba(0, 255, 102, 0.08);
            backdrop-filter: blur(10px);
            z-index: 10;
            position: relative;
            overflow: hidden;
            animation: containerGlow 4s infinite alternate;
        }
        @keyframes containerGlow {
            from { box-shadow: 0 0 20px rgba(0, 255, 102, 0.15), inset 0 0 15px rgba(0, 255, 102, 0.05); }
            to { box-shadow: 0 0 35px rgba(0, 255, 102, 0.35), inset 0 0 25px rgba(0, 255, 102, 0.12); }
        }
        .header {
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 15px;
            margin-bottom: 25px;
            text-align: center;
        }
        .glitch-text {
            font-size: 1.5rem;
            text-transform: uppercase;
            letter-spacing: 3px;
            text-shadow: 0 0 10px rgba(0, 255, 102, 0.7);
            margin: 0;
            animation: glitch 1.5s linear infinite;
        }
        @keyframes glitch {
            0%, 100% { transform: none; }
            92% { transform: skewX(-2deg); }
            94% { transform: skewX(4deg) scaleY(1.03); }
            96% { transform: skewX(-4deg); }
            98% { transform: skewX(2deg); }
        }
        .status-bar {
            font-size: 0.8rem;
            color: rgba(0, 255, 102, 0.6);
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 5px;
            margin-top: 8px;
        }
        .uplink-indicator {
            display: inline-block;
            width: 8px; height: 8px;
            background-color: var(--neon-green);
            border-radius: 50%;
            margin-right: 5px;
            box-shadow: 0 0 8px var(--neon-green);
            animation: blink 0.8s infinite alternate;
        }
        @keyframes blink {
            from { opacity: 0.2; }
            to { opacity: 1; box-shadow: 0 0 12px var(--neon-green); }
        }
        .terminal-block {
            background: rgba(0, 0, 0, 0.85);
            border: 1px dashed var(--border-color);
            padding: 20px;
            border-radius: 4px;
            margin-bottom: 20px;
            word-wrap: break-word;
            white-space: pre-wrap;
            font-size: 0.95rem;
            line-height: 1.5;
            color: var(--neon-green);
            box-shadow: inset 0 0 20px rgba(0,0,0,0.95);
            letter-spacing: 1px;
            position: relative;
            overflow-x: auto;
        }
        .terminal-block::before {
            content: "ENCRYPTED WASTELAND BROADCAST [BASE64]";
            position: absolute;
            top: -10px;
            left: 15px;
            background: #020804;
            padding: 0 8px;
            font-size: 0.7rem;
            color: rgba(0, 255, 102, 0.7);
            letter-spacing: 1.5px;
        }
        .glow-title {
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
        }
        .glow-title::before {
            content: "";
            display: inline-block;
            width: 8px; height: 8px;
            background-color: var(--neon-green);
            margin-right: 10px;
            border-radius: 50%;
            box-shadow: 0 0 8px var(--neon-green);
            animation: pulse 1s infinite alternate;
        }
        @keyframes pulse {
            from { opacity: 0.4; }
            to { opacity: 1; }
        }

        /* HINT SECTION — makes puzzle easier */
        .hint-block {
            background: rgba(255, 170, 0, 0.06);
            border: 1px solid rgba(255, 170, 0, 0.3);
            border-radius: 6px;
            padding: 16px;
            margin-bottom: 20px;
            color: var(--amber);
            font-size: 0.85rem;
            line-height: 1.6;
        }
        .hint-block .hint-title {
            font-size: 0.9rem;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .hint-block code {
            background: rgba(0, 0, 0, 0.5);
            padding: 2px 6px;
            border-radius: 3px;
            border: 1px solid rgba(255, 170, 0, 0.3);
            color: #fff;
            font-size: 0.85rem;
        }
        .hint-block .hint-cmd {
            display: block;
            background: rgba(0, 0, 0, 0.6);
            padding: 10px 14px;
            border-radius: 4px;
            margin-top: 10px;
            border: 1px dashed rgba(255, 170, 0, 0.25);
            color: #fff;
            cursor: pointer;
            transition: background 0.2s;
            position: relative;
        }
        .hint-block .hint-cmd:hover {
            background: rgba(0, 0, 0, 0.8);
        }
        .hint-block .hint-cmd .copy-tag {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 0.7rem;
            color: rgba(255, 170, 0, 0.5);
            letter-spacing: 1px;
        }

        .action-btn {
            background-color: transparent;
            color: var(--neon-green);
            border: 1px solid var(--neon-green);
            padding: 12px 24px;
            font-family: 'Share Tech Mono', monospace;
            font-size: 1rem;
            letter-spacing: 2px;
            cursor: pointer;
            width: 100%;
            transition: all 0.3s ease;
            text-transform: uppercase;
            box-shadow: 0 0 10px rgba(0, 255, 102, 0.15);
            position: relative;
            overflow: hidden;
        }
        .action-btn::after {
            content: '';
            position: absolute;
            top: 50%; left: 50%;
            width: 0; height: 0;
            background: rgba(0, 255, 102, 0.2);
            border-radius: 50%;
            transform: translate(-50%, -50%);
            transition: width 0.4s ease, height 0.4s ease;
        }
        .action-btn:hover::after {
            width: 300%; height: 300%;
        }
        .action-btn:hover {
            background-color: var(--neon-green);
            color: var(--dark-bg);
            box-shadow: 0 0 25px rgba(0, 255, 102, 0.5);
            font-weight: bold;
            transform: scale(1.01);
        }
        .copy-status {
            text-align: center;
            font-size: 0.85rem;
            color: #ffffff;
            margin-top: 15px;
            height: 35px;
            opacity: 0;
            transition: opacity 0.3s ease;
            text-shadow: 0 0 5px var(--neon-green);
            line-height: 1.4;
        }
        .copy-status code {
            display: inline-block;
            background: rgba(0, 0, 0, 0.6);
            padding: 2px 6px;
            border-radius: 3px;
            border: 1px solid var(--border-color);
            color: var(--neon-green);
            margin-top: 4px;
            font-size: 0.9rem;
            -webkit-user-select: none;
            user-select: none;
            pointer-events: none;
        }
        .lore-panel {
            font-size: 0.8rem;
            color: rgba(0, 255, 102, 0.5);
            line-height: 1.6;
            margin-top: 25px;
            border-top: 1px solid var(--border-color);
            padding-top: 15px;
        }
        .lore-panel p {
            margin: 5px 0;
            opacity: 0.8;
        }
        .feed-item {
            animation: feedFade 0.6s ease forwards;
            opacity: 0;
            transform: translateY(5px);
        }
        @keyframes feedFade {
            to { opacity: 0.8; transform: translateY(0); }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .matrix-container { padding: 20px; }
            .glitch-text { font-size: 1.2rem; letter-spacing: 2px; }
            .terminal-block { font-size: 0.82rem; padding: 15px; letter-spacing: 0.5px; }
            .status-bar { font-size: 0.7rem; }
        }
        @media (max-width: 480px) {
            body { padding: 12px; }
            .matrix-container { padding: 16px; }
            .glitch-text { font-size: 1rem; letter-spacing: 1px; }
            .terminal-block { font-size: 0.72rem; padding: 12px; }
            .terminal-block::before { font-size: 0.6rem; }
            .glow-title { font-size: 0.85rem; }
            .action-btn { font-size: 0.85rem; padding: 10px 16px; }
            .hint-block { font-size: 0.78rem; padding: 12px; }
            .hint-block .hint-cmd { font-size: 0.75rem; }
            .status-bar { flex-direction: column; gap: 3px; }
        }
    </style>
</head>
<body>
<canvas id="matrixCanvas"></canvas>
<div class="matrix-container">
    <div class="header">
        <h1 class="glitch-text">[Wasteland Signal Intercept]</h1>
        <div class="status-bar">
            <span><span class="uplink-indicator"></span>RELAY: ACTIVE</span>
            <span id="frequencyText">FREQ: 984.2 MHz</span>
            <span>CIPHER: BASE64</span>
        </div>
    </div>

    <div class="glow-title">Recovered Transmission</div>
    <div class="terminal-block" id="payloadBlock">VU5TQ1JZUFRFRCBIYWNrYXRob24g4oCUIE1heSAyNCwgMjAyNgpTcXVhcmVIdWIgKFB2dCkgTHRkLCAyMTAgSGF2ZWxvY2sgUmQsIENvbG9tYm8KMDk6MDAgQU0g4oCTIDA0OjMwIFBNIHwgMjUgc2VhdHMgb25seQoKQWNjZXNzIENvZGU6IFNRVUFSRUhVQgpBcHBseTogdW5zY3J5cHRlZC50aGVnZW5lcmF0aW9uYWxwaGEuY29t</div>

    <div class="hint-block">
        <div class="hint-title">⚡ Decryption Intel</div>
        <p>This payload is encoded in <code>Base64</code> — a standard encoding format.</p>
        <p>Decode it using your terminal or any online Base64 decoder to reveal the access code inside.</p>
        <div class="hint-cmd" onclick="copyHintCmd(this)">
            <span class="hint-text">echo "VU5TQ1JZUF..." | base64 --decode</span>
            <span class="copy-tag">CLICK TO COPY</span>
        </div>
    </div>

    <button class="action-btn" onclick="copyPayload()">Copy Encoded Payload</button>
    <div class="copy-status" id="copyStatus" oncopy="trollCopy(event)" onselectstart="trollCopy(event)" onmousedown="trollCopy(event)">
        PAYLOAD COPIED TO BUFFER.<br>
        Decode it with <code>base64 --decode</code> or paste into a decoder.
    </div>

    <div class="lore-panel" id="telemetryFeed">
        <p class="feed-item">// WASTELAND RELAY TELEMETRY</p>
        <p class="feed-item">&gt; ORIGIN: SECTOR-07 ABANDONED BROADCAST TOWER</p>
        <p class="feed-item">&gt; THIS SIGNAL CONTAINS COORDINATES AND AN ACCESS CODE</p>
    </div>
</div>
<script>
    const canvas = document.getElementById('matrixCanvas');
    const ctx = canvas.getContext('2d');
    function resizeCanvas() {
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
    }
    resizeCanvas();
    window.addEventListener('resize', resizeCanvas);
    const chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ$#@%&*+-/=?_'.split('');
    const fontSize = 14;
    let columns = canvas.width / fontSize;
    let drops = Array(Math.floor(columns)).fill(1);
    function drawMatrix() {
        ctx.fillStyle = 'rgba(2, 8, 4, 0.08)';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = '#00ff66';
        ctx.font = fontSize + 'px monospace';
        columns = canvas.width / fontSize;
        if (drops.length < columns) {
            drops = drops.concat(Array(Math.floor(columns) - drops.length).fill(1));
        }
        for (let i = 0; i < drops.length; i++) {
            const text = chars[Math.floor(Math.random() * chars.length)];
            ctx.fillText(text, i * fontSize, drops[i] * fontSize);
            if (drops[i] * fontSize > canvas.height && Math.random() > 0.975) {
                drops[i] = 0;
            }
            drops[i]++;
        }
    }
    setInterval(drawMatrix, 35);
    setInterval(() => {
        const freqText = document.getElementById('frequencyText');
        const drift = (984.0 + Math.random() * 0.4).toFixed(2);
        freqText.innerText = `FREQ: ${drift} MHz`;
    }, 1500);
    const logPool = [
        "&gt; SIGNAL INTEGRITY: 100% — FULL PAYLOAD RECOVERED",
        "&gt; HINT: THE ENCODED DATA IS BASE64. DECODE IT.",
        "&gt; THE ACCESS CODE IS HIDDEN INSIDE THE DECODED TEXT",
        "&gt; TRY: echo \"...payload...\" | base64 --decode",
        "&gt; OR USE AN ONLINE BASE64 DECODER",
        "&gt; ONCE DECODED, FIND THE ACCESS CODE AND USE IT"
    ];
    const feed = document.getElementById('telemetryFeed');
    let poolIndex = 0;
    setInterval(() => {
        if (poolIndex < logPool.length) {
            const p = document.createElement('p');
            p.className = 'feed-item';
            p.innerHTML = logPool[poolIndex];
            feed.appendChild(p);
            poolIndex++;
            if (feed.children.length > 7) {
                feed.removeChild(feed.children[1]);
            }
        } else {
            poolIndex = 0;
        }
    }, 4000);
    function copyPayload() {
        const text = document.getElementById('payloadBlock').innerText.trim();
        const status = document.getElementById('copyStatus');
        navigator.clipboard.writeText(text).then(() => {
            status.style.opacity = 1;
            setTimeout(() => {
                status.style.opacity = 0;
            }, 6000);
        });
    }
    function copyHintCmd(el) {
        const fullPayload = document.getElementById('payloadBlock').innerText.trim();
        const cmd = `echo "${fullPayload}" | base64 --decode`;
        navigator.clipboard.writeText(cmd).then(() => {
            const tag = el.querySelector('.copy-tag');
            tag.textContent = 'COPIED!';
            setTimeout(() => { tag.textContent = 'CLICK TO COPY'; }, 2000);
        });
    }
    function trollCopy(e) {
        if (e) {
            e.preventDefault();
            if (e.clipboardData) {
                e.clipboardData.setData('text/plain', '[REDACTED: LOCAL DECRYPT ONLY]');
            }
        }
        const status = document.getElementById('copyStatus');
        status.style.opacity = 0;
    }
</script>
</body>
</html>
