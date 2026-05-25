<?php
/**
 * HyperShorts — Web Setup / Health Check
 * Visit: http://localhost/ai-voice/setup.php
 */
session_start();
$errors   = [];
$warnings = [];
$success  = [];

// ── Run SQL schema ─────────────────────────────────────────────────────────
$runSql = isset($_GET['run_sql']);

// ── Constants ──────────────────────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'root');
define('DB_NAME', 'ai_voice');
define('BASE_PATH', __DIR__);
define('STORAGE_PATH', __DIR__ . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR);

// ── Checks ─────────────────────────────────────────────────────────────────

// CI3 system folder check
$ci3SystemOk = is_dir(__DIR__ . '/system') && file_exists(__DIR__ . '/system/core/CodeIgniter.php');
if (!$ci3SystemOk) {
    $warnings[] = 'CodeIgniter 3 system/ folder not found. Download from https://github.com/bcit-ci/CodeIgniter/archive/refs/tags/3.1.13.zip and extract the system/ folder here.';
}

// PHP version
$phpOk = version_compare(PHP_VERSION, '7.4', '>=');
$phpVersion = PHP_VERSION;

// Required PHP extensions
$requiredExts = ['pdo', 'pdo_mysql', 'fileinfo', 'json', 'curl', 'mbstring'];
$extStatus = [];
foreach ($requiredExts as $e) {
    $extStatus[$e] = extension_loaded($e);
    if (!$extStatus[$e]) $errors[] = "Missing PHP extension: $e";
}

// Storage directories
$storageDirs = ['uploads', 'audio', 'merged', 'exports', 'thumbnails'];
$dirStatus = [];
foreach ($storageDirs as $d) {
    $p = STORAGE_PATH . $d;
    if (!is_dir($p)) {
        @mkdir($p, 0777, true);
    }
    $writable = is_dir($p) && is_writable($p);
    $dirStatus[$d] = $writable;
    if (!$writable) $errors[] = "Storage directory not writable: storage/$d";
}

// Database connection
$dbOk = false;
$dbError = '';
$tables = [];
try {
    $pdo = new PDO('mysql:host='.DB_HOST.';charset=utf8mb4', DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `'.DB_NAME.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('USE `'.DB_NAME.'`');
    $dbOk = true;

    // Check tables
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $dbError = $e->getMessage();
    $errors[] = 'Database: ' . $dbError;
}

// Run SQL schema
$sqlResult = '';
if ($runSql && $dbOk) {
    $sqlFile = __DIR__ . '/database/production.sql';
    if (file_exists($sqlFile)) {
        $sql = file_get_contents($sqlFile);
        // Split by semicolons, execute each statement
        $statements = array_filter(
            array_map('trim', explode(';', $sql)),
            fn($s) => !empty($s) && !preg_match('/^--/', $s)
        );
        $sqlErrors = 0;
        foreach ($statements as $stmt) {
            if (empty(trim($stmt))) continue;
            try {
                $pdo->exec($stmt);
            } catch (PDOException $e) {
                // Ignore "already exists" type errors
                if (strpos($e->getMessage(), 'already exists') === false &&
                    strpos($e->getMessage(), 'Duplicate entry') === false) {
                    $sqlErrors++;
                    $sqlResult .= "Error: " . $e->getMessage() . "\n";
                }
            }
        }
        if ($sqlErrors === 0) {
            $sqlResult = "✅ Schema applied successfully!";
            // Re-fetch tables
            $stmt2 = $pdo->query("SHOW TABLES");
            $tables = $stmt2->fetchAll(PDO::FETCH_COLUMN);
        } else {
            $sqlResult = "⚠️ Completed with {$sqlErrors} errors:\n" . $sqlResult;
        }
    } else {
        $sqlResult = "❌ SQL file not found: database/production.sql";
    }
}

// Detect tool paths — full paths take priority over PATH lookup
function _find_cmd(string $name): string {
    // Known full-path locations (set after winget install)
    $known = [
        'python'  => 'C:/Users/paisa/AppData/Local/Programs/Python/Python312/python.exe',
        'ffmpeg'  => 'C:/Users/paisa/AppData/Local/Microsoft/WinGet/Packages/Gyan.FFmpeg_Microsoft.Winget.Source_8wekyb3d8bbwe/ffmpeg-8.1.1-full_build/bin/ffmpeg.exe',
        'ffprobe' => 'C:/Users/paisa/AppData/Local/Microsoft/WinGet/Packages/Gyan.FFmpeg_Microsoft.Winget.Source_8wekyb3d8bbwe/ffmpeg-8.1.1-full_build/bin/ffprobe.exe',
    ];
    if (isset($known[$name]) && file_exists($known[$name])) {
        return '"' . $known[$name] . '"';
    }
    return $name;
}

// Python
$pythonVersion = '';
$pythonOk = false;
$pythonCmd = _find_cmd('python');
exec($pythonCmd . ' --version 2>&1', $pyOut, $pyCode);
if ($pyCode === 0) {
    $pythonVersion = implode('', $pyOut);
    $pythonOk = true;
} else {
    exec('python3 --version 2>&1', $pyOut3, $pyCode3);
    if ($pyCode3 === 0) {
        $pythonVersion = implode('', $pyOut3) . ' (use python3 in config.php)';
        $pythonOk = true;
    }
}
if (!$pythonOk) $warnings[] = 'Python not found — TTS will not work';

// edge-tts
$edgeTtsOk = false;
$edgeTtsVersion = '';
exec($pythonCmd . ' -m edge_tts --version 2>&1', $etOut, $etCode);
$etStr = implode("\n", $etOut);
if (strpos($etStr, 'edge-tts') !== false) {
    $edgeTtsOk = true;
    preg_match('/edge-tts\s+([^\s]+)/', $etStr, $m);
    $edgeTtsVersion = $m[1] ?? 'installed';
} else {
    $warnings[] = 'edge-tts not installed — TTS will not work. Run: pip install edge-tts';
}

// FFmpeg
$ffmpegOk = false;
$ffmpegVersion = '';
$ffmpegCmd = _find_cmd('ffmpeg');
exec($ffmpegCmd . ' -version 2>&1', $ffOut, $ffCode);
$ffStr = implode("\n", $ffOut);
if (strpos($ffStr, 'ffmpeg version') !== false) {
    $ffmpegOk = true;
    preg_match('/ffmpeg version ([^\s]+)/', $ffStr, $m);
    $ffmpegVersion = $m[1] ?? 'installed';
} else {
    $warnings[] = 'FFmpeg not found — video processing will not work';
}

// FFprobe
$ffprobeOk = false;
$ffprobeCmd = _find_cmd('ffprobe');
exec($ffprobeCmd . ' -version 2>&1', $fpOut, $fpCode);
if (strpos(implode('', $fpOut), 'ffprobe version') !== false) {
    $ffprobeOk = true;
}

// Overall status
$allOk = empty($errors) && $dbOk && $phpOk;
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>HyperShorts — Setup</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
         background: #0a0a0f; color: #e2e8f0; min-height: 100vh; padding: 2rem; }
  .container { max-width: 860px; margin: 0 auto; }
  h1 { font-size: 2rem; font-weight: 800; margin-bottom: .5rem;
       background: linear-gradient(135deg, #7c3aed, #a78bfa); -webkit-background-clip: text;
       -webkit-text-fill-color: transparent; }
  .subtitle { color: #94a3b8; margin-bottom: 2rem; }
  .card { background: #13131f; border: 1px solid #1e1e2e; border-radius: 12px;
          padding: 1.5rem; margin-bottom: 1.5rem; }
  .card h2 { font-size: 1.1rem; font-weight: 700; margin-bottom: 1rem;
             color: #a78bfa; text-transform: uppercase; letter-spacing: .05em; }
  .row { display: flex; justify-content: space-between; align-items: center;
         padding: .6rem 0; border-bottom: 1px solid #1e1e2e; }
  .row:last-child { border-bottom: none; }
  .label { color: #94a3b8; font-size: .9rem; }
  .value { font-size: .9rem; font-weight: 600; }
  .ok   { color: #34d399; }
  .warn { color: #fbbf24; }
  .err  { color: #f87171; }
  .badge { display: inline-block; padding: .2rem .6rem; border-radius: 4px;
           font-size: .75rem; font-weight: 700; }
  .badge-ok   { background: #064e3b; color: #34d399; }
  .badge-warn { background: #78350f; color: #fbbf24; }
  .badge-err  { background: #7f1d1d; color: #f87171; }
  .alert { padding: 1rem 1.2rem; border-radius: 8px; margin-bottom: 1rem; font-size: .9rem; }
  .alert-ok  { background: #064e3b33; border-left: 4px solid #34d399; }
  .alert-err { background: #7f1d1d33; border-left: 4px solid #f87171; }
  .alert-warn{ background: #78350f33; border-left: 4px solid #fbbf24; }
  .btn { display: inline-block; padding: .75rem 1.5rem; border-radius: 8px; cursor: pointer;
         font-weight: 700; text-decoration: none; font-size: .9rem; border: none; }
  .btn-purple { background: #7c3aed; color: white; }
  .btn-purple:hover { background: #6d28d9; }
  .btn-yellow { background: #fbbf24; color: #000; }
  .btn-yellow:hover { background: #f59e0b; }
  pre { background: #0d0d1a; padding: 1rem; border-radius: 6px; font-size: .8rem;
        overflow-x: auto; color: #94a3b8; white-space: pre-wrap; }
  .actions { display: flex; gap: 1rem; flex-wrap: wrap; margin-top: 1rem; }
  table { width: 100%; border-collapse: collapse; }
  td, th { padding: .5rem; text-align: left; border-bottom: 1px solid #1e1e2e; }
  th { color: #7c3aed; font-size: .8rem; text-transform: uppercase; }
</style>
</head>
<body>
<div class="container">

  <h1>HyperShorts Setup</h1>
  <p class="subtitle">System health check — visit http://localhost/ai-voice/app.html after all checks pass</p>

  <?php if ($sqlResult): ?>
  <div class="alert <?= strpos($sqlResult,'✅')!==false ? 'alert-ok' : 'alert-warn' ?>">
    <?= nl2br(htmlspecialchars($sqlResult)) ?>
  </div>
  <?php endif; ?>

  <?php if ($allOk): ?>
  <div class="alert alert-ok">
    ✅ All critical checks passed! <a href="/ai-voice/app.html" style="color:#34d399;font-weight:700">Open HyperShorts →</a>
  </div>
  <?php else: ?>
  <div class="alert alert-err">
    ⚠️ Some issues found. Fix the errors below before using HyperShorts.
  </div>
  <?php endif; ?>

  <?php foreach ($errors as $e): ?>
  <div class="alert alert-err">❌ <?= htmlspecialchars($e) ?></div>
  <?php endforeach; ?>

  <?php foreach ($warnings as $w): ?>
  <div class="alert alert-warn">⚠️ <?= htmlspecialchars($w) ?></div>
  <?php endforeach; ?>

  <!-- CodeIgniter 3 -->
  <div class="card">
    <h2>CodeIgniter 3</h2>
    <div class="row">
      <span class="label">system/ folder</span>
      <span class="badge <?= $ci3SystemOk?'badge-ok':'badge-err' ?>"><?= $ci3SystemOk?'Found':'Missing' ?></span>
    </div>
    <?php if (!$ci3SystemOk): ?>
    <div class="row">
      <span class="label" style="color:#fbbf24">Download CI3 from GitHub and extract system/ here:</span>
    </div>
    <pre>https://github.com/bcit-ci/CodeIgniter/archive/refs/tags/3.1.13.zip</pre>
    <?php else: ?>
    <div class="row">
      <span class="label">CI3 App URL</span>
      <span class="value"><a href="/ai-voice/" style="color:#a78bfa">http://localhost/ai-voice/</a></span>
    </div>
    <?php endif; ?>
  </div>

  <!-- PHP -->
  <div class="card">
    <h2>PHP</h2>
    <div class="row">
      <span class="label">PHP Version</span>
      <span class="value <?= $phpOk?'ok':'err' ?>"><?= htmlspecialchars($phpVersion) ?></span>
    </div>
    <?php foreach ($extStatus as $ext => $loaded): ?>
    <div class="row">
      <span class="label">ext-<?= $ext ?></span>
      <span class="badge <?= $loaded?'badge-ok':'badge-err' ?>"><?= $loaded?'Loaded':'Missing' ?></span>
    </div>
    <?php endforeach; ?>
    <div class="row">
      <span class="label">upload_max_filesize</span>
      <span class="value"><?= ini_get('upload_max_filesize') ?></span>
    </div>
    <div class="row">
      <span class="label">post_max_size</span>
      <span class="value"><?= ini_get('post_max_size') ?></span>
    </div>
    <div class="row">
      <span class="label">max_execution_time</span>
      <span class="value"><?= ini_get('max_execution_time') ?>s</span>
    </div>
  </div>

  <!-- Database -->
  <div class="card">
    <h2>MySQL Database</h2>
    <div class="row">
      <span class="label">Connection (localhost:root)</span>
      <span class="badge <?= $dbOk?'badge-ok':'badge-err' ?>"><?= $dbOk?'Connected':'Failed' ?></span>
    </div>
    <?php if (!$dbOk): ?>
    <div class="row"><span class="label err"><?= htmlspecialchars($dbError) ?></span></div>
    <?php endif; ?>
    <div class="row">
      <span class="label">Database: ai_voice</span>
      <span class="badge <?= $dbOk?'badge-ok':'badge-err' ?>"><?= $dbOk?'Exists':'N/A' ?></span>
    </div>
    <div class="row">
      <span class="label">Tables found</span>
      <span class="value"><?= implode(', ', $tables) ?: 'None' ?></span>
    </div>
    <?php if ($dbOk): ?>
    <div class="actions">
      <a href="?run_sql=1" class="btn btn-purple">Run SQL Schema (create/update tables)</a>
    </div>
    <?php endif; ?>
  </div>

  <!-- Storage -->
  <div class="card">
    <h2>Storage Directories</h2>
    <?php foreach ($dirStatus as $dir => $ok): ?>
    <div class="row">
      <span class="label">storage/<?= $dir ?></span>
      <span class="badge <?= $ok?'badge-ok':'badge-err' ?>"><?= $ok?'Writable':'Not writable' ?></span>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Python / TTS -->
  <div class="card">
    <h2>Python &amp; TTS</h2>
    <div class="row">
      <span class="label">Python</span>
      <span class="badge <?= $pythonOk?'badge-ok':'badge-warn' ?>"><?= $pythonOk?htmlspecialchars($pythonVersion):'Not found' ?></span>
    </div>
    <div class="row">
      <span class="label">edge-tts library</span>
      <span class="badge <?= $edgeTtsOk?'badge-ok':'badge-warn' ?>"><?= $edgeTtsOk?htmlspecialchars($edgeTtsVersion):'Not installed' ?></span>
    </div>
    <div class="row">
      <span class="label">TTS script</span>
      <span class="badge <?= file_exists(__DIR__.'/scripts/tts.py')?'badge-ok':'badge-err' ?>">
        <?= file_exists(__DIR__.'/scripts/tts.py')?'Found':'Missing' ?>
      </span>
    </div>
    <?php if (!$edgeTtsOk): ?>
    <pre>pip install edge-tts</pre>
    <?php endif; ?>
  </div>

  <!-- FFmpeg -->
  <div class="card">
    <h2>FFmpeg</h2>
    <div class="row">
      <span class="label">ffmpeg</span>
      <span class="badge <?= $ffmpegOk?'badge-ok':'badge-warn' ?>"><?= $ffmpegOk?htmlspecialchars($ffmpegVersion):'Not found' ?></span>
    </div>
    <div class="row">
      <span class="label">ffprobe</span>
      <span class="badge <?= $ffprobeOk?'badge-ok':'badge-warn' ?>"><?= $ffprobeOk?'Found':'Not found' ?></span>
    </div>
    <?php if (!$ffmpegOk): ?>
    <div style="margin-top:.5rem;color:#94a3b8;font-size:.85rem;">
      Download from <a href="https://www.gyan.dev/ffmpeg/builds/" target="_blank" style="color:#a78bfa">https://www.gyan.dev/ffmpeg/builds/</a>
      and add the <code>bin/</code> folder to your Windows PATH.
    </div>
    <?php endif; ?>
  </div>

  <!-- Config -->
  <div class="card">
    <h2>Configuration Paths</h2>
    <div class="row">
      <span class="label">Base path</span>
      <span class="value" style="font-size:.75rem"><?= htmlspecialchars(BASE_PATH) ?></span>
    </div>
    <div class="row">
      <span class="label">Storage path</span>
      <span class="value" style="font-size:.75rem"><?= htmlspecialchars(STORAGE_PATH) ?></span>
    </div>
    <div class="row">
      <span class="label">App URL</span>
      <span class="value"><a href="/ai-voice/app.html" style="color:#a78bfa">http://localhost/ai-voice/app.html</a></span>
    </div>
  </div>

  <!-- Quick install guide -->
  <div class="card">
    <h2>Quick Start Guide</h2>
    <table>
      <tr><th>Step</th><th>Command / Action</th></tr>
      <tr><td>1. Create DB tables</td><td>Click "Run SQL Schema" above</td></tr>
      <tr><td>2. Install edge-tts</td><td><code>pip install edge-tts</code></td></tr>
      <tr><td>3. Install FFmpeg</td><td>Download + add to PATH (Windows)</td></tr>
      <tr><td>4. Open app</td><td><a href="/ai-voice/app.html" style="color:#a78bfa">http://localhost/ai-voice/app.html</a></td></tr>
      <tr><td>5. Login</td><td>admin@demo.com / demo1234</td></tr>
    </table>
  </div>

  <div class="actions">
    <a href="/ai-voice/app.html" class="btn btn-yellow">Open HyperShorts App →</a>
    <a href="?run_sql=1" class="btn btn-purple">Run SQL Schema</a>
    <a href="?" class="btn" style="background:#1e1e2e;color:#94a3b8">Refresh</a>
  </div>

</div>
</body>
</html>
