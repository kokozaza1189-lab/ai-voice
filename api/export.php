<?php
/**
 * HyperShorts — Export API
 * POST { project_id, platforms: ['tiktok','youtube','reels','square','fbfeed'] }
 * GET  ?project_id=X  → list exports for project
 */
require_once __DIR__ . '/config.php';
set_time_limit(600);

$user   = authUser();
$method = $_SERVER['REQUEST_METHOD'];

// ── GET: list exports ──────────────────────────────────────────────────────
if ($method === 'GET') {
    $projectId = (int)($_GET['project_id'] ?? 0);
    if (!$projectId) {
        resp(false, 'project_id required', null, 400);
    }

    // Verify ownership
    $stmt = db()->prepare('SELECT id FROM projects WHERE id = ? AND user_id = ?');
    $stmt->execute([$projectId, $user['id']]);
    if (!$stmt->fetch()) {
        resp(false, 'Project not found', null, 404);
    }

    $stmt = db()->prepare(
        'SELECT * FROM exports WHERE project_id = ? ORDER BY created_at DESC'
    );
    $stmt->execute([$projectId]);
    $exports = $stmt->fetchAll();

    foreach ($exports as &$exp) {
        if ($exp['output_path']) {
            $exp['download_url'] = storageUrl('exports', $exp['output_path']);
        }
    }
    unset($exp);

    resp(true, '', $exports);
}

// ── POST: create exports ───────────────────────────────────────────────────
if ($method !== 'POST') {
    resp(false, 'Method not allowed', null, 405);
}

$body      = json_decode(file_get_contents('php://input'), true) ?? [];
$input     = array_merge($_POST, $body);
$projectId = (int)($input['project_id'] ?? 0);
$platforms = $input['platforms'] ?? [];

if (!$projectId) {
    resp(false, 'project_id required', null, 400);
}
if (empty($platforms) || !is_array($platforms)) {
    resp(false, 'platforms array required', null, 400);
}

// ── Load project ───────────────────────────────────────────────────────────
$stmt = db()->prepare('SELECT * FROM projects WHERE id = ? AND user_id = ?');
$stmt->execute([$projectId, $user['id']]);
$project = $stmt->fetch();

if (!$project) {
    resp(false, 'Project not found', null, 404);
}

// Use merged video if available, otherwise use original
$sourceFile = $project['merged_path']
    ? STORAGE_PATH . 'merged'   . DIRECTORY_SEPARATOR . $project['merged_path']
    : STORAGE_PATH . 'uploads'  . DIRECTORY_SEPARATOR . $project['original_video'];

if (!file_exists($sourceFile)) {
    resp(false, 'Source video not found. Please merge video first.', null, 400);
}

// ── Platform definitions ───────────────────────────────────────────────────
$platformDefs = [
    'tiktok'   => ['width' => 1080, 'height' => 1920, 'label' => 'TikTok (9:16)'],
    'reels'    => ['width' => 1080, 'height' => 1920, 'label' => 'Instagram Reels (9:16)'],
    'ytshorts' => ['width' => 1080, 'height' => 1920, 'label' => 'YouTube Shorts (9:16)'],
    'youtube'  => ['width' => 1920, 'height' => 1080, 'label' => 'YouTube (16:9)'],
    'square'   => ['width' => 1080, 'height' => 1080, 'label' => 'Square (1:1)'],
    'fbfeed'   => ['width' => 1080, 'height' => 1350, 'label' => 'Facebook Feed (4:5)'],
];

$results   = [];
$succeeded = 0;

foreach ($platforms as $platform) {
    $platform = strtolower(trim($platform));
    if (!isset($platformDefs[$platform])) {
        continue;
    }

    $def    = $platformDefs[$platform];
    $W      = $def['width'];
    $H      = $def['height'];
    $outFile = 'export_' . $projectId . '_' . $platform . '.mp4';
    $outPath  = STORAGE_PATH . 'exports' . DIRECTORY_SEPARATOR . $outFile;

    // Insert/update export record
    $stmt = db()->prepare(
        'INSERT INTO exports (project_id, platform, output_path, width, height, status)
         VALUES (?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE status = ?, output_path = ?'
    );
    // MySQL doesn't support ON DUPLICATE on non-unique — use replace approach
    $stmt = db()->prepare(
        'SELECT id FROM exports WHERE project_id = ? AND platform = ?'
    );
    $stmt->execute([$projectId, $platform]);
    $existing = $stmt->fetch();

    if ($existing) {
        $exportId = $existing['id'];
        db()->prepare("UPDATE exports SET status='processing', output_path=? WHERE id=?")
            ->execute([$outFile, $exportId]);
    } else {
        db()->prepare(
            "INSERT INTO exports (project_id, platform, output_path, width, height, status)
             VALUES (?, ?, ?, ?, ?, 'processing')"
        )->execute([$projectId, $platform, $outFile, $W, $H]);
        $exportId = (int)db()->lastInsertId();
    }

    // FFmpeg scale + pad command
    // scale: fit within WxH preserving aspect ratio
    // pad:   add black bars to fill WxH exactly
    $vf  = "scale={$W}:{$H}:force_original_aspect_ratio=decrease,"
         . "pad={$W}:{$H}:(ow-iw)/2:(oh-ih)/2:black";

    $cmd = FFMPEG_CMD
         . ' -i '  . escapeshellarg($sourceFile)
         . ' -vf ' . escapeshellarg($vf)
         . ' -c:v libx264 -crf 23 -preset fast'
         . ' -c:a aac -b:a 192k'
         . ' -movflags +faststart'
         . ' -y '  . escapeshellarg($outPath);

    $result = runCmd($cmd);

    if (file_exists($outPath) && filesize($outPath) > 0) {
        $fileSize = filesize($outPath);
        db()->prepare(
            "UPDATE exports SET status='done', file_size=? WHERE id=?"
        )->execute([$fileSize, $exportId]);

        $results[] = [
            'export_id'    => $exportId,
            'platform'     => $platform,
            'label'        => $def['label'],
            'width'        => $W,
            'height'       => $H,
            'status'       => 'done',
            'download_url' => storageUrl('exports', $outFile),
            'file_size'    => $fileSize,
        ];
        $succeeded++;
    } else {
        db()->prepare("UPDATE exports SET status='failed' WHERE id=?")
            ->execute([$exportId]);

        $results[] = [
            'export_id' => $exportId,
            'platform'  => $platform,
            'label'     => $def['label'],
            'status'    => 'failed',
            'error'     => 'FFmpeg failed: ' . substr($result['output'], -500),
        ];
    }
}

// Update project status
if ($succeeded > 0) {
    db()->prepare(
        "UPDATE projects SET status='exported', updated_at=NOW() WHERE id=?"
    )->execute([$projectId]);
}

resp(true, "Exported {$succeeded}/" . count($platforms) . " platforms", [
    'project_id' => $projectId,
    'exports'    => $results,
    'succeeded'  => $succeeded,
    'total'      => count($platforms),
]);
