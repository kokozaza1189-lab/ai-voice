# ============================================================
#  HyperShorts — Setup Script (Windows / MAMP)
#  รัน: powershell -ExecutionPolicy Bypass -File .\install.ps1
# ============================================================

$ErrorActionPreference = "Continue"
$projectRoot = Split-Path -Parent $MyInvocation.MyCommand.Path

function Write-Step { param($n,$t) Write-Host "`n[$n] $t" -ForegroundColor Cyan }
function Write-OK   { param($t)    Write-Host "  [OK]   $t" -ForegroundColor Green }
function Write-Warn { param($t)    Write-Host "  [WARN] $t" -ForegroundColor Yellow }
function Write-Fail { param($t)    Write-Host "  [FAIL] $t" -ForegroundColor Red }
function Write-Info { param($t)    Write-Host "  [>>]   $t" -ForegroundColor Gray }

Write-Host ""
Write-Host "  HyperShorts Setup v2.0 - Windows / MAMP" -ForegroundColor Magenta
Write-Host "  =================================================" -ForegroundColor DarkGray

# ── 1. CodeIgniter 3 system folder ───────────────────────────
Write-Step "1/7" "Download CodeIgniter 3 (system folder)"

$systemDir = Join-Path $projectRoot "system"
if (Test-Path (Join-Path $systemDir "core\CodeIgniter.php")) {
    Write-OK "system/ already exists"
} else {
    Write-Info "Downloading CodeIgniter 3.1.13 from GitHub..."
    $zipUrl  = "https://github.com/bcit-ci/CodeIgniter/archive/refs/tags/3.1.13.zip"
    $zipPath = Join-Path $env:TEMP "ci3.zip"
    $extPath = Join-Path $env:TEMP "ci3_extract"
    try {
        [Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
        Invoke-WebRequest -Uri $zipUrl -OutFile $zipPath -UseBasicParsing
        Expand-Archive -Path $zipPath -DestinationPath $extPath -Force
        $ciSys = Get-ChildItem $extPath -Recurse -Directory -Filter "system" | Select-Object -First 1
        if ($ciSys) {
            Copy-Item -Path $ciSys.FullName -Destination $projectRoot -Recurse -Force
            Write-OK "system/ downloaded and extracted"
        } else {
            Write-Fail "Cannot find system/ folder inside zip"
        }
        Remove-Item $zipPath,$extPath -Recurse -Force -ErrorAction SilentlyContinue
    } catch {
        Write-Fail "Download failed: $_"
        Write-Info "Manual download: https://github.com/bcit-ci/CodeIgniter/releases/tag/3.1.13"
        Write-Info "Extract and place system/ folder at project root"
    }
}

# ── 2. Storage directories ────────────────────────────────────
Write-Step "2/7" "Create storage directories"

$storageDirs = @("audio","exports","merged","subtitles","thumbnails","uploads","videos","voices","voice_samples")
foreach ($dir in $storageDirs) {
    $path = Join-Path $projectRoot "storage\$dir"
    if (-not (Test-Path $path)) {
        New-Item -ItemType Directory -Path $path -Force | Out-Null
    }
    $htFile = Join-Path $path ".htaccess"
    if (-not (Test-Path $htFile)) {
        Set-Content -Path $htFile -Value "deny from all" -Encoding UTF8
    }
}
Write-OK "All storage directories ready"

# ── 3. database.php config ───────────────────────────────────
Write-Step "3/7" "Database config"

$dbConfig = Join-Path $projectRoot "application\config\database.php"
if (Test-Path $dbConfig) {
    Write-OK "database.php already exists"
} else {
    $dbContent = @'
<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$active_group = 'default';
$query_builder = TRUE;

$db['default'] = array(
    'dsn'      => '',
    'hostname' => 'localhost',
    'username' => 'root',
    'password' => 'root',
    'database' => 'ai_voice',
    'dbdriver' => 'mysqli',
    'dbprefix' => '',
    'pconnect' => FALSE,
    'db_debug' => (ENVIRONMENT !== 'production'),
    'cache_on' => FALSE,
    'cachedir' => '',
    'char_set' => 'utf8mb4',
    'dbcollat' => 'utf8mb4_unicode_ci',
    'swap_pre' => '',
    'encrypt'  => FALSE,
    'compress' => FALSE,
    'stricton' => FALSE,
    'failover' => array(),
    'save_queries' => TRUE
);
'@
    Set-Content -Path $dbConfig -Value $dbContent -Encoding UTF8
    Write-OK "Created database.php"
    Write-Info "Edit hostname/username/password to match your MAMP"
}

# ── 4. MySQL schema import ────────────────────────────────────
Write-Step "4/7" "Import MySQL schema"

$mysql = $null
foreach ($p in @(
    "C:\MAMP\bin\mysql\bin\mysql.exe",
    "C:\MAMP\Library\bin\mysql.exe",
    "C:\xampp\mysql\bin\mysql.exe"
)) {
    if (Test-Path $p) { $mysql = $p; break }
}

$sqlFile = Join-Path $projectRoot "database\schema.sql"
if ($mysql -and (Test-Path $sqlFile)) {
    Write-Info "Using: $mysql"
    $sqlUnix = $sqlFile -replace "\\","/"
    & $mysql -u root -proot --execute="CREATE DATABASE IF NOT EXISTS ai_voice CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" 2>$null
    & $mysql -u root -proot ai_voice --execute="source $sqlUnix" 2>$null
    if ($?) {
        Write-OK "Schema imported to database: ai_voice"
    } else {
        Write-Warn "Import may have issues - try phpMyAdmin instead"
        Write-Info "URL: http://localhost/phpMyAdmin5  |  File: database\schema.sql"
    }
} else {
    Write-Warn "MySQL CLI not found - import manually"
    Write-Info "phpMyAdmin: http://localhost/phpMyAdmin5"
    Write-Info "SQL file:   database\schema.sql"
}

# ── 5. Python + pip packages ──────────────────────────────────
Write-Step "5/7" "Python and packages"

$pyExe = $null
foreach ($cmd in @("python","python3")) {
    $c = Get-Command $cmd -ErrorAction SilentlyContinue
    if ($c) { $pyExe = $c.Source; break }
}

if ($pyExe) {
    $ver = & $pyExe --version 2>&1
    Write-OK "$ver"
    Write-Info "Installing edge-tts, aiofiles..."
    & $pyExe -m pip install edge-tts aiofiles --quiet --disable-pip-version-check 2>$null
    Write-OK "edge-tts, aiofiles installed"
    $reqFile = Join-Path $projectRoot "scripts\requirements.txt"
    if (Test-Path $reqFile) {
        & $pyExe -m pip install -r $reqFile --quiet --disable-pip-version-check 2>$null
        Write-OK "scripts\requirements.txt installed"
    }
} else {
    Write-Fail "Python not found"
    Write-Info "Download: https://www.python.org/downloads/  (Python 3.10+)"
    Write-Info "Or run:   winget install Python.Python.3.11"
}

# ── 6. FFmpeg ─────────────────────────────────────────────────
Write-Step "6/7" "FFmpeg"

$ffmpegExe = $null
$ffCmd = Get-Command ffmpeg -ErrorAction SilentlyContinue
if ($ffCmd) {
    $ffmpegExe = $ffCmd.Source
} else {
    $wingetDir = "$env:LOCALAPPDATA\Microsoft\WinGet\Packages"
    if (Test-Path $wingetDir) {
        $found = Get-ChildItem $wingetDir -Recurse -Filter "ffmpeg.exe" -ErrorAction SilentlyContinue | Select-Object -First 1
        if ($found) { $ffmpegExe = $found.FullName }
    }
}

if ($ffmpegExe) {
    $ffVer = (& $ffmpegExe -version 2>&1 | Select-Object -First 1) -replace "ffmpeg version ",""
    Write-OK "FFmpeg found: $ffVer"
    Write-Info "Path: $ffmpegExe"
    $constFile = Join-Path $projectRoot "application\config\constants.php"
    if ((Test-Path $constFile) -and ((Get-Content $constFile -Raw) -notmatch [regex]::Escape($ffmpegExe))) {
        Write-Warn "Update FFMPEG_CMD in application\config\constants.php"
        $fwdPath = $ffmpegExe -replace "\\","/"
        Write-Info "Should be: define('FFMPEG_CMD', '`"$fwdPath`"');"
    }
} else {
    Write-Fail "FFmpeg not found"
    Write-Info "Install: winget install Gyan.FFmpeg"
    Write-Info "Then update FFMPEG_CMD in application\config\constants.php"
}

# ── 7. MAMP ───────────────────────────────────────────────────
Write-Step "7/7" "MAMP"

if (Test-Path "C:\MAMP\MAMP.exe") {
    Write-OK "MAMP found at C:\MAMP\"
    $httpd = Get-Process -Name "httpd" -ErrorAction SilentlyContinue
    if ($httpd) {
        Write-OK "Apache (MAMP) is running"
    } else {
        Write-Warn "Apache not running — open MAMP and click Start Servers"
    }
} else {
    Write-Fail "MAMP not found"
    Write-Info "Download: https://www.mamp.info/en/windows/"
}

# ── Summary ───────────────────────────────────────────────────
Write-Host ""
Write-Host "  =================================================" -ForegroundColor DarkGray
Write-Host "  Setup complete!" -ForegroundColor Green
Write-Host ""
Write-Host "  Steps to get started:" -ForegroundColor Cyan
Write-Host "    1. Start MAMP and click Start Servers"
Write-Host "    2. Import database\schema.sql via phpMyAdmin (if not done above)"
Write-Host "    3. Edit application\config\database.php  (set DB password)"
Write-Host "    4. Verify FFMPEG_CMD in application\config\constants.php"
Write-Host ""
Write-Host "  URLs:" -ForegroundColor Cyan
Write-Host "    App:        http://localhost/ai-voice"
Write-Host "    phpMyAdmin: http://localhost/phpMyAdmin5"
Write-Host ""
Write-Host "  Default Login:" -ForegroundColor Cyan
Write-Host "    Email:    admin@demo.com"
Write-Host "    Password: demo1234"
Write-Host ""
