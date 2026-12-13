$ErrorActionPreference = "Stop"

function Gap-NormalizeInput([string]$Text) {
    if ($null -eq $Text) { return '' }
    return $Text.Trim().TrimEnd('.', ',', ';')
}

function GapTestAge([string]$Birthday) {
    $Birthday = Gap-NormalizeInput $Birthday
    if ($Birthday -notmatch '^\d{4}-\d{2}-\d{2}$') {
        return "Birthday must be YYYY-MM-DD (example: 2005-10-11)."
    }
    $culture = [System.Globalization.CultureInfo]::InvariantCulture
    $styles = [System.Globalization.DateTimeStyles]::None
    $parsed = [datetime]::MinValue
    $ok = [datetime]::TryParseExact($Birthday, 'yyyy-MM-dd', $culture, $styles, [ref]$parsed)
    if (-not $ok) { return "Invalid date." }
    $today = [datetime]::Today
    $age = $today.Year - $parsed.Year
    if ($today.Month -lt $parsed.Month -or ($today.Month -eq $parsed.Month -and $today.Day -lt $parsed.Day)) { $age-- }
    if ($age -lt 18) { return "Must be at least 18." }
    if ($age -gt 30) { return "Must be 30 or younger." }
    return $null
}

$tests = @(
    @{ in = '2005-10-11'; expect = $null },
    @{ in = '2005-10-11.'; expect = $null },
    @{ in = '2010-01-01'; expect = 'Must be at least 18' },
    @{ in = '1990-01-01'; expect = 'Must be 30' },
    @{ in = 'bad'; expect = 'YYYY-MM-DD' }
)

$failed = 0
foreach ($t in $tests) {
    $r = GapTestAge $t.in
    $pass = ($null -eq $r -and $null -eq $t.expect) -or ($null -ne $r -and $t.expect -and $r -like "*$($t.expect)*")
    if (-not $pass) {
        Write-Host "FAIL: '$($t.in)' -> '$r' (expected like '$($t.expect)')"
        $failed++
    } else {
        Write-Host "OK: '$($t.in)'"
    }
}

if ($failed -gt 0) { exit 1 }
Write-Host "All PowerShell birthday tests passed."
