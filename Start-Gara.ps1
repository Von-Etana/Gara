param([switch]$Lan)
$ErrorActionPreference = 'Stop'
$root = $PSScriptRoot
$server = Join-Path $root 'services/laravel'
$mobile = Join-Path $root 'apps/mobile'
$address = if ($Lan) { '0.0.0.0' } else { '127.0.0.1' }
$listener = Get-NetTCPConnection -LocalPort 8765 -State Listen -ErrorAction SilentlyContinue
if ($listener) { throw 'Port 8765 is already in use. Stop the existing server or run Expo separately.' }
$php = Start-Process php -ArgumentList @('artisan','serve',"--host=$address",'--port=8765','--no-reload') -WorkingDirectory $server -WindowStyle Hidden -PassThru
Push-Location $mobile
try {
    if ($Lan) { npm.cmd start } else { npm.cmd run web -- --localhost }
} finally {
    Pop-Location
    if (!$php.HasExited) { taskkill /PID $php.Id /T /F | Out-Null }
}
