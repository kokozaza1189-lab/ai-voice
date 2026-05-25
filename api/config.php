<?php
/**
 * HyperShorts — API Bootstrap / Config
 * Include this file first in every API endpoint.
 */

session_start();

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ── Constants ──────────────────────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'root');
define('DB_NAME', 'ai_voice');

define('BASE_PATH',    dirname(__DIR__));
define('STORAGE_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR);
define('BASE_URL',     'http://localhost/ai-voice');

// Full paths — required when Apache does not inherit user PATH on Windows
define('PYTHON_CMD',  '"C:/Users/paisa/AppData/Local/Programs/Python/Python312/python.exe"');
define('FFMPEG_CMD',  '"C:/Users/paisa/AppData/Local/Microsoft/WinGet/Packages/Gyan.FFmpeg_Microsoft.Winget.Source_8wekyb3d8bbwe/ffmpeg-8.1.1-full_build/bin/ffmpeg.exe"');
define('FFPROBE_CMD', '"C:/Users/paisa/AppData/Local/Microsoft/WinGet/Packages/Gyan.FFmpeg_Microsoft.Winget.Source_8wekyb3d8bbwe/ffmpeg-8.1.1-full_build/bin/ffprobe.exe"');

define('CLAUDE_API_KEY', '');             // Add your Claude API key here
define('CLAUDE_MODEL',   'claude-haiku-4-5-20251001');

define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024 * 1024); // 2 GB

// ── Database ───────────────────────────────────────────────────────────────
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST
                 . ';dbname=' . DB_NAME
                 . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            resp(false, 'Database connection failed: ' . $e->getMessage(), null, 500);
        }
    }
    return $pdo;
}

// ── Response helper ────────────────────────────────────────────────────────
function resp(bool $ok, string $msg = '', $data = null, int $code = 200): void {
    http_response_code($code);
    echo json_encode(
        ['success' => $ok, 'message' => $msg, 'data' => $data],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

// ── Auth guard ─────────────────────────────────────────────────────────────
function authUser(): array {
    if (empty($_SESSION['user_id'])) {
        resp(false, 'Unauthorized — please log in', null, 401);
    }
    $stmt = db()->prepare(
        'SELECT id, email, name, shop_name, plan, quota_used, quota_limit
           FROM users WHERE id = ?'
    );
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        session_destroy();
        resp(false, 'User not found', null, 401);
    }
    return $user;
}

// ── Storage directory bootstrap ────────────────────────────────────────────
foreach (['uploads', 'audio', 'merged', 'exports', 'thumbnails'] as $d) {
    $p = STORAGE_PATH . $d;
    if (!is_dir($p)) {
        mkdir($p, 0777, true);
    }
}

// ── Utility: storage URL ───────────────────────────────────────────────────
function storageUrl(string $subdir, string $filename): string {
    return BASE_URL . '/storage/' . $subdir . '/' . rawurlencode($filename);
}

// ── Utility: run shell command safely (Windows-aware) ─────────────────────
function runCmd(string $cmd): array {
    $output   = [];
    $exitCode = 0;
    exec($cmd . ' 2>&1', $output, $exitCode);
    return ['output' => implode("\n", $output), 'code' => $exitCode];
}
