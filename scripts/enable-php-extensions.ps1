# Enables the PHP extensions Paws & Stay needs (SQLite, curl, openssl, ...) in php.ini.
$exts = 'curl', 'openssl', 'fileinfo', 'mbstring', 'pdo_sqlite', 'sqlite3', 'sockets', 'zip'

$phpBin = (& php -r 'echo PHP_BINARY;' 2>$null)
if (-not $phpBin) { Write-Host 'Could not run php.'; exit 1 }
$dir = Split-Path $phpBin

$ini = $null
foreach ($l in (& php --ini 2>$null)) {
    if ($l -match 'Loaded Configuration File:\s*(.+)$') {
        $v = $Matches[1].Trim().Trim('"')
        if ($v -ne '(none)') { $ini = $v }
    }
}

try {
    if (-not $ini) {
        $src = Join-Path $dir 'php.ini-development'
        if (-not (Test-Path $src)) { $src = Join-Path $dir 'php.ini-production' }
        if (-not (Test-Path $src)) {
            Write-Host "No php.ini, php.ini-development or php.ini-production found in $dir"
            exit 1
        }
        $ini = Join-Path $dir 'php.ini'
        Copy-Item $src $ini
        Write-Host "Created $ini from $(Split-Path $src -Leaf)"
    }
    Write-Host "Editing $ini"
    if (-not (Test-Path "$ini.bak")) { Copy-Item $ini "$ini.bak" }

    $c = Get-Content $ini
    foreach ($e in $exts) {
        $c = $c -replace ('^\s*;\s*extension\s*=\s*(php_)?' + $e + '(\.dll)?\s*$'), "extension=$e"
    }

    $extDir = Join-Path $dir 'ext'
    if (-not ($c -match '^\s*extension_dir\s*=') -and (Test-Path $extDir)) {
        $c += "extension_dir = `"$extDir`""
    }
    Set-Content -Path $ini -Value $c -Encoding ASCII
}
catch {
    Write-Host "Could not edit php.ini: $($_.Exception.Message)"
    Write-Host 'Try running start.bat as administrator (right-click > Run as administrator).'
    exit 1
}

$loadedDir = ((& php -r "echo ini_get('extension_dir');" 2>$null) | Out-String).Trim()
Write-Host "extension_dir: $loadedDir"
foreach ($e in $exts) {
    if ($loadedDir -and -not (Test-Path -LiteralPath (Join-Path $loadedDir "php_$e.dll"))) {
        Write-Host "WARNING: php_$e.dll not found in $loadedDir"
    }
}
exit 0
