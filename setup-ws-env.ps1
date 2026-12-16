param([string]$EnvFile, [string]$OutFile)
$keep = Get-Content $EnvFile | Where-Object { $_ -notmatch '^\s*(BROADCAST_CONNECTION|REVERB_HOST|REVERB_PORT|REVERB_SCHEME|REVERB_SERVER_HOST|REVERB_SERVER_PORT)=' }
$keep += @('BROADCAST_CONNECTION=reverb', 'REVERB_HOST=localhost', 'REVERB_PORT=8080', 'REVERB_SCHEME=http', 'REVERB_SERVER_HOST=0.0.0.0', 'REVERB_SERVER_PORT=8080')
[System.IO.File]::WriteAllLines($EnvFile, $keep)
$key = ($keep | Where-Object { $_ -match '^REVERB_APP_KEY=' } | Select-Object -First 1) -replace '^REVERB_APP_KEY=', ''
if (-not $key) { Write-Host 'REVERB_APP_KEY was not found in .env. Run: php artisan reverb:install'; exit 1 }
$lines = @("NEXT_PUBLIC_REVERB_KEY=$($key.Trim('"'))", 'NEXT_PUBLIC_REVERB_HOST=localhost', 'NEXT_PUBLIC_REVERB_PORT=8080', 'NEXT_PUBLIC_REVERB_SCHEME=http')
[System.IO.File]::WriteAllLines($OutFile, $lines)
