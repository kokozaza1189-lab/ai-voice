<?php
/**
 * HyperShorts — Video + Audio Merge API
 * POST { project_id }
 */
require_once __DIR__ . '/config.php';
set_time_limit(300);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    resp(false, 'Method not allowed', null, 405);
}

$user  = authUser();
$body  = json_decode(file_get_contents('php://input'), true) ?? [];
$input = array_merge($_POST, $body);

$projectId = (int)($input['project_id'] ?? 0);
if (!$projectId) {
    resp(false, 'project_id required', null, 400);
}

// ── Load project ───────────────────────────────────────────────────────────
$stmt = db()->prepare(
    'SELECT * FROM projects WHERE id = ? AND user_id = ?'
);
$stmt->execute([$projectId, $user['id']]);
$project = $stmt->fetch();

if (!$project) {
    resp(false, 'Project not found', null, 404);
}
if (!$project['original_video']) {
    resp(false, 'No video found for this project', null, 400);
}
if (!$project['audio_path']) {
    resp(false, 'No audio found. Please generate TTS first.', null, 400);
}

// ── Build paths ────────────────────────────────────────────────────────────
$videoPath  = STORAGE_PATH . 'uploads' . DIRECTORY_SEPARATOR . $project['original_video'];
$audioPath  = STORAGE_PATH . 'audio'   . DIRECTORY_SEPARATOR . $project['audio_path'];
$outputFile = 'merged_' . $projectId . '.mp4';
$outputPath = STORAGE_PATH . 'merged'  . DIRECTORY_SEPARATOR . $outputFile;

if (!file_exists($videoPath)) {
    resp(false, 'Original video file not found on server', null, 404);
}
if (!file_exists($audioPath)) {
    resp(false, 'Audio file not found on server', null, 404);
}

// ── FFmpeg merge ───────────────────────────────────────────────────────────
// Strategy:
//   - Copy original video stream (no re-encode = fast)
//   - Encode audio as AAC 192k
//   - -shortest: trim to shortest stream (audio drives length)
//   - -map 0:v:0  -map 1:a:0 : use first video from input 0, first audio from input 1
//   - Strip any existing audio from original video (-map -0:a)

$cmd = FFMPEG_CMD
     . ' -i ' . escapeshellarg($videoPath)
     . ' -i ' . escapeshellarg($audioPath)
     . ' -c:v copy'
     . ' -c:a aac -b:a 192k'
     . ' -map 0:v:0 -map 1:a:0'
     . ' -shortest'
     . ' -movflags +faststart'
     . ' -y '
     . escapeshellarg($outputPath);

$result = runCmd($cmd);

if (!file_exists($outputPath) || filesize($outputPath) === 0) {
    // Try fallback: re-encode video too (handles codec incompatibility)
    $cmdFallback = FFMPEG_CMD
                 . ' -i ' . escapeshellarg($videoPath)
                 . ' -i ' . escapeshellarg($audioPath)
                 . ' -c:v libx264 -crf 23 -preset fast'
                 . ' -c:a aac -b:a 192k'
                 . ' -map 0:v:0 -map 1:a:0'
                 . ' -shortest'
                 . ' -movflags +faststart'
                 . ' -y '
                 . escapeshellarg($outputPath);
    $result = runCmd($cmdFallback);
}

if (!file_exists($outputPath) || filesize($outputPath) === 0) {
    $errMsg = $result['output'];
    if (strpos($errMsg, 'ffmpeg') !== false && strpos($errMsg, 'not recognized') !== false) {
        resp(false, 'FFmpeg not found. Please install FFmpeg and add it to PATH.', ['raw' => $errMsg], 500);
    }
    resp(false, 'FFmpeg merge failed. Details: ' . $errMsg, null, 500);
}

$fileSize = filesize($outputPath);

// ── Update project ─────────────────────────────────────────────────────────
db()->prepare(
    "UPDATE projects SET merged_path = ?, status = 'merged', updated_at = NOW() WHERE id = ?"
)->execute([$outputFile, $projectId]);

$mergedUrl = storageUrl('merged', $outputFile);

resp(true, 'Video merged successfully', [
    'project_id' => $projectId,
    'merged_url' => $mergedUrl,
    'merged_path'=> $outputFile,
    'file_size'  => $fileSize,
    'status'     => 'merged',
]);
