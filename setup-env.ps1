param([string]$EnvFile)
$lines = Get-Content $EnvFile | Where-Object { $_ -notmatch '^\s*#?\s*(DB_[A-Z_]+|APP_URL|FRONTEND_URL|REQUIRE_APPROVAL)=' }
$lines += @('APP_URL=http://localhost:8000', 'DB_CONNECTION=mysql', 'DB_HOST=127.0.0.1', 'DB_PORT=3306', 'DB_DATABASE=farmtrace', 'DB_USERNAME=root', 'DB_PASSWORD=', 'FRONTEND_URL=http://localhost:3000', 'REQUIRE_APPROVAL=false')
[System.IO.File]::WriteAllLines($EnvFile, $lines)
