<?php
function unscrypted_ps_quote(string $value): string
{
    // PowerShell single-quoted literal: a quote is escaped by doubling it.
    return "'" . str_replace("'", "''", $value) . "'";
}

function unscrypted_emit_win_register_ps1(string $apiBase, string $deadline = '', string $supportWhatsApp = '', string $supportEmail = ''): void
{
    $registerUrl = rtrim($apiBase, '/') . '/register.php';
    $verifyUrl = rtrim($apiBase, '/') . '/verify.php';
    echo '$SiteBase = ' . unscrypted_ps_quote(rtrim($apiBase, '/')) . "\n";
    echo '$RegisterUrl = ' . unscrypted_ps_quote($registerUrl) . "\n";
    echo '$VerifyUrl = ' . unscrypted_ps_quote($verifyUrl) . "\n";
    echo '$Deadline = ' . unscrypted_ps_quote($deadline) . "\n";
    echo '$SupportWhatsApp = ' . unscrypted_ps_quote($supportWhatsApp) . "\n";
    echo '$SupportEmail = ' . unscrypted_ps_quote($supportEmail) . "\n\n";
    echo <<<'PS1'
function Gap-NormalizeInput([string]$Text) {
    if ($null -eq $Text) { return '' }
    return $Text.Trim().TrimEnd('.', ',', ';')
}
function GapPrompt([string]$Label) {
    do {
        $v = Read-Host $Label
        $v = Gap-NormalizeInput $v
        if ($v) { return $v }
        Write-Host "[!] Required." -ForegroundColor Red
    } while ($true)
}
function GapTestName([string]$Name) {
    $Name = Gap-NormalizeInput $Name
    if ($Name.Length -lt 2) { return "Name is too short." }
    if ($Name.Length -gt 100) { return "Name is too long." }
    if ($Name -notmatch '\s') { return "Please provide First and Last name." }
    if ($Name -match '\d') { return "Name cannot contain numbers." }
    if ($Name -notmatch '^[a-zA-Z\s''\-\.]+$') { return "Name can only contain letters, spaces, hyphens, and apostrophes." }
    foreach ($part in ($Name -split '\s+')) {
        if ($part.Length -lt 2) { return "Each name part must be at least 2 characters." }
    }
    return $null
}
function GapTestInstitute([string]$Val) {
    $Val = Gap-NormalizeInput $Val
    if ($Val.Length -lt 2) { return "Too short." }
    if ($Val.Length -gt 150) { return "Too long (max 150 characters)." }
    if ($Val -match '^\d+$') { return "Cannot be only numbers." }
    if ($Val -notmatch '[a-zA-Z]') { return "Must contain letters." }
    return $null
}
function GapTestEmail([string]$Email) {
    $Email = Gap-NormalizeInput $Email
    if ($Email -match '^[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}$') { return $null }
    return "Invalid email format. Example: name@example.com"
}
function GapTestPhone([string]$Phone) {
    $Phone = Gap-NormalizeInput $Phone
    if ($Phone -match '^(\+94|0)?7\d{8}$') { return $null }
    return "Invalid phone format. Use a Sri Lankan number (e.g. 07XXXXXXXX or +947XXXXXXXX)."
}
function GapTestAge([string]$Birthday) {
    $Birthday = Gap-NormalizeInput $Birthday
    if ($Birthday -notmatch '^\d{4}-\d{2}-\d{2}$') {
        return "Invalid date. Use YYYY-MM-DD."
    }
    $culture = [System.Globalization.CultureInfo]::InvariantCulture
    $styles = [System.Globalization.DateTimeStyles]::None
    $parsed = [datetime]::MinValue
    $ok = [datetime]::TryParseExact($Birthday, 'yyyy-MM-dd', $culture, $styles, [ref]$parsed)
    if (-not $ok) { return "Invalid calendar date." }
    $today = [datetime]::Today
    if ($parsed -gt $today) { return "Birthday cannot be in the future." }
    $age = $today.Year - $parsed.Year
    if ($today.Month -lt $parsed.Month -or ($today.Month -eq $parsed.Month -and $today.Day -lt $parsed.Day)) { $age-- }
    if ($age -lt 18) { return "Must be at least 18 years old." }
    if ($age -gt 30) { return "Must be 30 years old or younger." }
    return $null
}
function GapReadBirthday {
    Write-Host "Birthday: " -NoNewline
    $digits = ""
    while ($digits.Length -lt 8) {
        $key = $host.UI.RawUI.ReadKey("NoEcho,IncludeKeyDown")
        if ($key.VirtualKeyCode -eq 8 -and $digits.Length -gt 0) {
            $digits = $digits.Substring(0, $digits.Length - 1)
        } elseif ([char]::IsDigit($key.Character)) {
            $digits += $key.Character
        } else { continue }
        $display = ""
        for ($c = 0; $c -lt $digits.Length; $c++) {
            $display += $digits[$c]
            if ($c -eq 3 -or $c -eq 5) { $display += "-" }
        }
        Write-Host "`rBirthday: $display   " -NoNewline
        Write-Host "`rBirthday: $display" -NoNewline
    }
    Write-Host ""
    return $digits.Substring(0,4) + "-" + $digits.Substring(4,2) + "-" + $digits.Substring(6,2)
}
function GapEmailPrompt([string]$Label) {
    do {
        $e = GapPrompt $Label
        $err = GapTestEmail $e
        if ($err) { Write-Host "[!] $err" -ForegroundColor Red } else { return $e }
    } while ($true)
}
function GapNamePrompt([string]$Label) {
    do {
        $n = GapPrompt $Label
        $err = GapTestName $n
        if ($err) { Write-Host "[!] $err" -ForegroundColor Red } else { return $n }
    } while ($true)
}
function GapInstitutePrompt([string]$Label) {
    do {
        $inst = GapPrompt $Label
        $err = GapTestInstitute $inst
        if ($err) { Write-Host "[!] $err" -ForegroundColor Red } else { return $inst }
    } while ($true)
}
function GapPhonePrompt([string]$Label) {
    do {
        $p = GapPrompt $Label
        $err = GapTestPhone $p
        if ($err) { Write-Host "[!] $err" -ForegroundColor Red } else { return $p }
    } while ($true)
}
function GapBdayPrompt {
    do {
        $b = GapReadBirthday
        $err = GapTestAge $b
        if ($err) { Write-Host "[!] $err" -ForegroundColor Red } else { return $b }
    } while ($true)
}
function GapProgressBar {
    $steps = @("Analyzing bandwidth...", "Encrypting payload...", "Routing through secure tunnel...", "Transmitting registration packet...")
    $width = 30
    foreach ($step in $steps) {
        Write-Host "`n[*] $step" -ForegroundColor Gray
        for ($i = 0; $i -le $width; $i++) {
            $p = [int](($i / $width) * 100)
            $bar = ("#" * $i) + ("." * ($width - $i))
            Write-Host "`r[$bar] $p%" -NoNewline -ForegroundColor Green
            Start-Sleep -Milliseconds (Get-Random -Minimum 10 -Maximum 40)
        }
        Write-Host ""
    }
}
# --- Deadline Countdown ---
if ($Deadline) {
    try {
        $dl = [datetime]::ParseExact($Deadline, 'yyyy-MM-dd HH:mm:ss', [System.Globalization.CultureInfo]::InvariantCulture)
        $rem = $dl - [datetime]::Now
        if ($rem.TotalSeconds -gt 0) {
            Write-Host "[*] Registration closes in $($rem.Days)d $($rem.Hours)h $($rem.Minutes)m" -ForegroundColor Yellow
        } else {
            Write-Host "[!] Registration deadline has passed." -ForegroundColor Red
            Read-Host "Press Enter to exit"
            exit 0
        }
    } catch {}
}
Write-Host "(Press Ctrl+C at any time to cancel)" -ForegroundColor DarkGray
Write-Host ""
Write-Host "[ENROLLMENT] Secure registration channel" -ForegroundColor Green
Write-Host ""
$enrollmentDone = $false
while (-not $enrollmentDone) {
    $lead = @{}
    $lead.name = GapNamePrompt "Full Name"
    $lead.email = (GapEmailPrompt "Email").ToLower()
    $lead.phone = GapPhonePrompt "Phone (07xxxxxxxx)"
    $lead.birthday = GapBdayPrompt
    do {
        $confirmEmail = Gap-NormalizeInput (Read-Host "Confirm Email: $($lead.email) - correct? [Y/N]")
        if ($confirmEmail -match '^[Yy]$') { break }
        if ($confirmEmail -match '^[Nn]$') {
            $lead.email = (GapEmailPrompt "Email").ToLower()
        }
    } while ($true)
    do {
        Write-Host "Student status: [1] Undergraduate  [2] School leaver"
        $st = Gap-NormalizeInput (Read-Host "Select [1/2]")
        if ($st -eq "1") { $lead.student_type = "undergraduate"; $lead.institute_or_school = GapInstitutePrompt "Institute name"; break }
        elseif ($st -eq "2") { $lead.student_type = "school_leaver"; $lead.institute_or_school = GapInstitutePrompt "School name"; break }
        Write-Host "[!] Enter 1 or 2." -ForegroundColor Red
    } while ($true)
    do {
        Write-Host "Team: [1] Alone  [2] Team (max 5 including you)"
        $tm = Gap-NormalizeInput (Read-Host "Select [1/2]")
        if ($tm -eq "1") { $teamMode = "alone"; break }
        elseif ($tm -eq "2") { $teamMode = "team"; break }
        Write-Host "[!] Enter 1 or 2." -ForegroundColor Red
    } while ($true)
    $members = @()
    if ($teamMode -eq "team") {
        do {
            $countStr = Gap-NormalizeInput (Read-Host "How many additional members (1-4)?")
            if ($countStr -match '^[1-4]$') { break }
            Write-Host "[!] Enter a number between 1 and 4." -ForegroundColor Red
        } while ($true)
        for ($i = 0; $i -lt [int]$countStr; $i++) {
            Write-Host ""
            Write-Host "--- Team member $($i+1) ---"
            $m = @{}
            $m.name = GapNamePrompt "Member Full Name"
            $m.email = (GapEmailPrompt "Member Email").ToLower()
            $m.phone = GapPhonePrompt "Member Phone (07xxxxxxxx)"
            $m.birthday = GapBdayPrompt
            $members += $m
        }
    }
    Write-Host "`n--- REGISTRATION SUMMARY ---" -ForegroundColor Cyan
    Write-Host "Name    : $($lead.name)"
    Write-Host "Email   : $($lead.email)"
    Write-Host "Phone   : $($lead.phone)"
    Write-Host "Birthday: $($lead.birthday)"
    Write-Host "Status  : $($lead.student_type) ($($lead.institute_or_school))"
    if ($teamMode -eq "team") {
        Write-Host "Team    : $($members.Count) member(s)"
        foreach ($m in $members) {
            Write-Host "  - $($m.name) | $($m.email) | $($m.phone)"
        }
    } else {
        Write-Host "Team    : Solo"
    }
    Write-Host "----------------------------`n" -ForegroundColor Cyan
    Write-Host "NOTE: Upon confirmation, an email containing the above information will be shared to all the given emails.`n" -ForegroundColor Yellow
    do {
        $confirm = Gap-NormalizeInput (Read-Host "[Y] Confirm  [R] Restart  [N] Cancel")
        if ($confirm -match '^[Yy]$') {
            $enrollmentDone = $true
            Write-Host "[*] Synchronizing with GAP database..." -ForegroundColor Gray
            Start-Sleep -Milliseconds 400
            Write-Host "[*] Encrypting biometric footprint..." -ForegroundColor Gray
            Start-Sleep -Milliseconds 400
            break
        }
        if ($confirm -match '^[Rr]$') {
            Write-Host "`n[*] Restarting enrollment..." -ForegroundColor Yellow
            Write-Host ""
            break
        }
        if ($confirm -match '^[Nn]$') {
            Write-Host "`n[!] Registration cancelled." -ForegroundColor Red
            Read-Host "Press Enter to exit"
            exit 0
        }
    } while ($true)
}
$body = @{
    name = $lead.name
    email = $lead.email
    phone = $lead.phone
    birthday = $lead.birthday
    student_type = $lead.student_type
    institute_or_school = $lead.institute_or_school
    team_mode = $teamMode
    source = "win_terminal"
    members = $members
} | ConvertTo-Json -Depth 5 -Compress
Write-Host ""
GapProgressBar
$regId = $null
$isAlreadyRegistered = $false
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12 -bor [Net.SecurityProtocolType]::Tls11
try {
    $resp = Invoke-RestMethod -Uri $RegisterUrl -Method Post -Body $body -ContentType "application/json" -Headers @{"User-Agent"="curl/7.88.1"} -ErrorAction Stop
    $regId = $resp.registration_id
    if ($resp.pending -eq $true -and $resp.registration_id) {
        $regId = $resp.registration_id
        $isAlreadyRegistered = $true
        Write-Host "`n[*] $($resp.error)" -ForegroundColor Yellow
    }
} catch {
    $rawResp = ""
    $respBody = $null
    $statusCode = 0
    if ($_.ErrorDetails -and $_.ErrorDetails.Message) {
        $rawResp = $_.ErrorDetails.Message
    }
    if (-not $rawResp -and $_.Exception.Response) {
        try {
            $errStream = $_.Exception.Response.GetResponseStream()
            if ($errStream) {
                $reader = New-Object System.IO.StreamReader($errStream)
                $rawResp = $reader.ReadToEnd()
                $reader.Close()
            }
        } catch { }
    }
    if ($_.Exception.Response) {
        $statusCode = [int]$_.Exception.Response.StatusCode
    }
    if ($rawResp) {
        try { $respBody = $rawResp | ConvertFrom-Json } catch { $respBody = $null }
    }
    if ($statusCode -eq 409 -and $respBody) {
        Write-Host "`n[*] $($respBody.error)" -ForegroundColor Yellow
        $regId = $respBody.registration_id
        $isAlreadyRegistered = $true
    } elseif ($statusCode -gt 0 -and $respBody) {
        Write-Host "`n[CRITICAL ERROR] Registration rejected (Status: $statusCode):" -ForegroundColor Red
        if ($respBody.errors) {
            foreach ($e in $respBody.errors) { Write-Host ">> $e" -ForegroundColor Red }
        } elseif ($respBody.error) {
            Write-Host ">> $($respBody.error)" -ForegroundColor Red
        } else {
            Write-Host ">> $rawResp" -ForegroundColor Red
        }
    } elseif ($statusCode -gt 0) {
        Write-Host "`n[CRITICAL ERROR] Registration rejected (Status: $statusCode):" -ForegroundColor Red
        if ($rawResp) { Write-Host ">> $rawResp" -ForegroundColor Red }
        else { Write-Host ">> No response body." -ForegroundColor Red }
    } else {
        Write-Host "`n[CRITICAL ERROR] Could not connect to registration server:" -ForegroundColor Red
        Write-Host ">> $($_.Exception.Message)" -ForegroundColor Red
        Write-Host ">> Check your internet connection and try again." -ForegroundColor Yellow
    }
    if (-not $regId) {
        Write-Host "`nFor inquiries/support:" -ForegroundColor Cyan
        Write-Host "WhatsApp: $SupportWhatsApp" -ForegroundColor Cyan
        Write-Host "Email   : $SupportEmail" -ForegroundColor Cyan
        Write-Host "`n>> Please resolve this issue and try again." -ForegroundColor Red
        Read-Host "Press Enter to exit"
        exit 1
    }
}
if ($regId) {
    if (-not $isAlreadyRegistered) {
        Write-Host "[OK] Check email for OTP and verification link." -ForegroundColor Green
    }
    Write-Host "[*] Handshake finalized. Awaiting credentials..." -ForegroundColor Gray
    Write-Host ""
    Write-Host "Enter the 6-digit OTP sent to your email, type 'resend', or paste your completion code." -ForegroundColor DarkGray
while ($true) {
    $otpIn = Gap-NormalizeInput (Read-Host ">")
    if ($otpIn -eq "exit" -or $otpIn -eq "quit") {
        Write-Host "[*] Session terminated."
        exit 0
    }
    if ($otpIn -eq "resend") {
        $rBody = @{ action = "resend"; registration_id = $regId } | ConvertTo-Json -Compress
        try {
            Invoke-RestMethod -Uri $VerifyUrl -Method Post -Body $rBody -ContentType "application/json" -Headers @{"User-Agent"="curl/7.88.1"} -ErrorAction Stop | Out-Null
            Write-Host "[*] OTP resent. Check your email." -ForegroundColor Green
        } catch {
            Write-Host "[!] Could not resend. Wait a moment and try again." -ForegroundColor Red
        }
        continue
    }
    if (-not $otpIn) { continue }
    $digits = ($otpIn -replace '\D', '')
    if ($digits.Length -ge 6) {
        $vBody = @{ registration_id = $regId; otp = $digits } | ConvertTo-Json -Compress
    } else {
        $vBody = @{ registration_id = $regId; token = $otpIn } | ConvertTo-Json -Compress
    }
    try {
        $vresp = Invoke-RestMethod -Uri $VerifyUrl -Method Post -Body $vBody -ContentType "application/json" -Headers @{"User-Agent"="curl/7.88.1"} -ErrorAction Stop
        Write-Host "[*] Bypassing security gate..." -ForegroundColor Gray
        Start-Sleep -Milliseconds 500
        Write-Host "[*] Decrypting access token..." -ForegroundColor Gray
        Start-Sleep -Milliseconds 300
    } catch {
        $vErrMsg = ""
        if ($_.ErrorDetails -and $_.ErrorDetails.Message) {
            try { $vErrBody = $_.ErrorDetails.Message | ConvertFrom-Json; $vErrMsg = $vErrBody.error } catch { }
        }
        if (-not $vErrMsg -and $_.Exception.Response) {
            try {
                $errStream = $_.Exception.Response.GetResponseStream()
                if ($errStream) {
                    $reader = New-Object System.IO.StreamReader($errStream)
                    $vRaw = $reader.ReadToEnd()
                    $reader.Close()
                    $vErrBody = $vRaw | ConvertFrom-Json
                    $vErrMsg = $vErrBody.error
                }
            } catch { }
        }
        if (-not $vErrMsg) { $vErrMsg = $_.Exception.Message }
        Write-Host "[!] $vErrMsg" -ForegroundColor Red
        continue
    }
    if ($vresp.ok) {
        Clear-Host
        Write-Host "`n"
        Write-Host "################################################" -ForegroundColor Green
        Write-Host "  ACCESS GRANTED - REGISTRATION VERIFIED" -ForegroundColor Green
        Write-Host "################################################" -ForegroundColor Green
        Write-Host "`nWelcome to UNSCRYPTED.`n"
        Write-Host "Registration ID : $($vresp.registration_id)"
        Write-Host "Completion Code : $($vresp.completion_code)" -ForegroundColor White
        Write-Host "`n[*] Generating access QR code..." -ForegroundColor Gray
        try {
            $qrData = "$SiteBase/clearance/$($vresp.completion_code)?id=$($vresp.registration_id)&name=$([uri]::EscapeDataString($lead.name))"
            $qrCode = Invoke-RestMethod -Uri "https://qrenco.de/$qrData" -UserAgent "curl/7.88.1" -ErrorAction Stop
            $qrLines = $qrCode -split "`n"
            foreach ($line in $qrLines) {
                Write-Host $line -ForegroundColor White
                Start-Sleep -Milliseconds 65
            }
        } catch {
            Write-Host "[!] QR generation failed. Use the code below." -ForegroundColor Yellow
        }
        Write-Host "`nIndividual QR codes for other team members have been sent to their respective emails." -ForegroundColor Yellow
        Write-Host "`nKeep this code safe. You will need it for on-site check-in."
        Write-Host "Venue  : SquareHub (Pvt) Ltd (210 Havelock Rd, Colombo)"
        Write-Host "Date   : 24th May"
        Write-Host "Time   : 09:00 AM - 04:30 PM"
        Write-Host "`nCheck your email for the preparation guide and setups."
        Write-Host "`nFor inquiries:"
        Write-Host "WhatsApp: $SupportWhatsApp"
        Write-Host "Email   : $SupportEmail"
        Write-Host "`n================================================"
        break
    }
    $errText = $vresp.error
    if ($vresp.attempts_remaining -ne $null) {
        $errText += " ($($vresp.attempts_remaining) attempts remaining)"
    }
    Write-Host "[!] $errText" -ForegroundColor Red
}
}
Read-Host "Press Enter to exit"
Clear-Host
PS1;
}
