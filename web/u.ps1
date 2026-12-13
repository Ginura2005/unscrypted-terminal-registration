[Console]::OutputEncoding = [System.Text.Encoding]::UTF8
$oldColor = $Host.UI.RawUI.ForegroundColor
$oldBgColor = $Host.UI.RawUI.BackgroundColor
$Host.UI.RawUI.BackgroundColor = "Black"
$Host.UI.RawUI.ForegroundColor = "Green"
Clear-Host
$b64Url = "aHR0cHM6Ly91bnNjcnlwdGVkLnRoZWdlbmVyYXRpb25hbHBoYS5jb20vdXBsaW5rLnBocA=="
$targetUrl = [System.Text.Encoding]::UTF8.GetString([System.Convert]::FromBase64String($b64Url))
Clear-Host

$payload = "VU5TQ1JZUFRFRCBIYWNrYXRob24g4oCUIE1heSAyNCwgMjAyNgpTcXVhcmVIdWIgKFB2dCkgTHRkLCAyMTAgSGF2ZWxvY2sgUmQsIENvbG9tYm8KMDk6MDAgQU0g4oCTIDA0OjMwIFBNIHwgMjUgc2VhdHMgb25seQoKQWNjZXNzIENvZGU6IFNRVUFSRUhVQgpBcHBseTogdW5zY3J5cHRlZC50aGVnZW5lcmF0aW9uYWxwaGEuY29t"

# --- Dramatic intro ---
Write-Host ""
Write-Host "  +==========================================================+" -ForegroundColor DarkRed
Write-Host "  |  " -NoNewline -ForegroundColor DarkRed
Write-Host "EMERGENCY BUNKER PROTOCOL ACTIVATED" -NoNewline -ForegroundColor Red
Write-Host "                   |" -ForegroundColor DarkRed
Write-Host "  +==========================================================+" -ForegroundColor DarkRed
Start-Sleep -Milliseconds 600
Write-Host ""
Write-Host "  [!] Blast Doors: SEALED" -ForegroundColor Red
Start-Sleep -Milliseconds 400
Write-Host "  [!] Status: Bio-hazard Level 5 lockdown" -ForegroundColor Red
Start-Sleep -Milliseconds 400
Write-Host "  [+] Mission: Breach the surface. Rebuild the world." -ForegroundColor Green
Start-Sleep -Milliseconds 700
Write-Host ""

# --- Animated scan ---
Write-Host "  [*] Scanning for surface broadcasts" -NoNewline -ForegroundColor Yellow
for ($d = 0; $d -lt 3; $d++) { Start-Sleep -Milliseconds 400; Write-Host "." -NoNewline -ForegroundColor Yellow }
Write-Host " SIGNAL FOUND" -ForegroundColor Green
Start-Sleep -Milliseconds 500

# --- Display encoded payload in clean chunks ---
Write-Host ""
Write-Host "  +---------------------------------------------------------+" -ForegroundColor Cyan
Write-Host "  |           INTERCEPTED SURFACE BROADCAST                 |" -ForegroundColor Cyan
Write-Host "  |           Encoding: Base64 | Status: INTACT             |" -ForegroundColor DarkCyan
Write-Host "  +---------------------------------------------------------+" -ForegroundColor Cyan
Write-Host ""

# Break payload into readable 60-char chunks
$chunkSize = 60
for ($i = 0; $i -lt $payload.Length; $i += $chunkSize) {
    $len = [Math]::Min($chunkSize, $payload.Length - $i)
    $chunk = $payload.Substring($i, $len)
    Write-Host "    $chunk" -ForegroundColor White
    Start-Sleep -Milliseconds 80
}

Write-Host ""
Write-Host "  -----------------------------------------------------------" -ForegroundColor DarkGray

# --- Hint section ---
Write-Host ""
Write-Host "  [?] " -NoNewline -ForegroundColor Yellow
Write-Host "DECODE the broadcast above to reveal the Access Code." -ForegroundColor Yellow
Write-Host ""
Write-Host "      Open a new terminal window and run:" -ForegroundColor Gray
Write-Host ""
Write-Host "      PowerShell:" -ForegroundColor DarkCyan
Write-Host "      [System.Text.Encoding]::UTF8.GetString(" -ForegroundColor DarkGray
Write-Host "        [System.Convert]::FromBase64String('<paste the text above>'))" -ForegroundColor DarkGray
Write-Host ""
Write-Host "      Mac/Linux:" -ForegroundColor DarkCyan
Write-Host "      echo '<paste the text above>' | base64 --decode" -ForegroundColor DarkGray
Write-Host ""
Write-Host "  -----------------------------------------------------------" -ForegroundColor DarkGray
Write-Host ""

$attempts = 0
$validated = $false
while ($attempts -lt 3 -and -not $validated) {
    Write-Host "  Enter Access Code: " -NoNewline -ForegroundColor Green
    $code = Read-Host
    $codeClean = $code.Trim()
    if ($codeClean -like "VU5TQ1JZ*") {
        Write-Host ""
        Write-Host "  [!] That's the encoded data, not the code." -ForegroundColor Red
        Write-Host "  [!] Decode it first — the Access Code is hidden inside." -ForegroundColor Yellow
        Write-Host ""
        continue
    }
    try {
        $body = "code=$code"
        $response = Invoke-WebRequest `
            -Uri "https://unscrypted.thegenerationalpha.com/validate.php" `
            -Method POST `
            -Body $body `
            -UseBasicParsing `
            -ErrorAction Stop
        if ($response.Content.Trim() -eq "VALID") {
            $validated = $true
            Write-Host ""
            Write-Host "  [*] Access Code accepted. Loading secure channel..." -ForegroundColor Green
            Start-Sleep -Seconds 1
        }
        elseif ($response.Content.Trim() -eq "LOCKED") {
            Write-Host ""
            Write-Host "  [ERR] Too many attempts. Session terminated." -ForegroundColor Red
            Start-Sleep -Seconds 2
            exit
        }
        else {
            $attempts++
            Write-Host "  [ERR] Invalid code. $( 3 - $attempts ) attempt(s) remaining." -ForegroundColor Red
        }
    }
    catch {
        Write-Host "  [ERR] Connection failed. Check your network." -ForegroundColor Red
        exit
    }
}
if (-not $validated) {
    Write-Host ""
    Write-Host "  [ERR] Access denied. Terminating." -ForegroundColor Red
    Start-Sleep -Seconds 2
    exit
}
try {
    $response = Invoke-RestMethod -Uri $targetUrl -Headers @{"User-Agent"="curl/7.88.1"} -UseBasicParsing -ErrorAction Stop
} catch {
    Write-Host "CRITICAL ERROR: Unable to establish secure uplink." -ForegroundColor Red
    $Host.UI.RawUI.ForegroundColor = $oldColor
    $Host.UI.RawUI.BackgroundColor = $oldBgColor
    exit
}
foreach ($cmd in $response) {
    if ($cmd.action -eq "register") { continue }
    if ($cmd.action -eq "clear") {
        Clear-Host
    }
    elseif ($cmd.action -eq "print") {
        if ($cmd.beep) { [System.Console]::Beep(1000, 300) }
        if ($cmd.speed -gt 0) {
            foreach ($c in $cmd.text.ToCharArray()) {
                Write-Host $c -NoNewline -ForegroundColor $cmd.color
                Start-Sleep -Milliseconds $cmd.speed
            }
            Write-Host ""
        } else {
            Write-Host $cmd.text -ForegroundColor $cmd.color
        }
        if ($cmd.delay -gt 0) { Start-Sleep -Milliseconds $cmd.delay }
    }
}
$regUrl = $targetUrl + "?format=register_ps1"
try {
    $regScript = (Invoke-WebRequest -Uri $regUrl -Headers @{"User-Agent"="curl/7.88.1"} -UseBasicParsing -ErrorAction Stop).Content
    Invoke-Expression $regScript
} catch {
    Write-Host "[!] Registration channel failed: $($_.Exception.Message)" -ForegroundColor Red
    Read-Host "Press Enter to exit"
}
$Host.UI.RawUI.ForegroundColor = $oldColor
$Host.UI.RawUI.BackgroundColor = $oldBgColor
