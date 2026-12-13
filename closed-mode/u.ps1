[Console]::OutputEncoding = [System.Text.Encoding]::UTF8
$oldColor = $Host.UI.RawUI.ForegroundColor
$oldBgColor = $Host.UI.RawUI.BackgroundColor
$Host.UI.RawUI.BackgroundColor = "Black"
$Host.UI.RawUI.ForegroundColor = "Green"
Clear-Host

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

$Host.UI.RawUI.ForegroundColor = $oldColor
$Host.UI.RawUI.BackgroundColor = $oldBgColor
Read-Host "Press Enter to exit"
