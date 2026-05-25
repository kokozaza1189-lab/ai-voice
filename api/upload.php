<?php
/**
 * HyperShorts — Video Upload API
 * POST multipart/form-data  field: video
 */
require_once __DIR__ . '/config.php';
set_time_limit(300);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    resp(false, 'Method not allowed', null, 405);
}

$user = authUser();

// ── Validate file ──────────────────────────────────────────────────────────
if (empty($_FILES['video'])) {
    resp(false, 'No video file provided', null, 400);
}

$file = $_FILES['video'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    $errors = [
        UPLOAD_ERR_INI_SIZE   => 'File exceeds server upload_max_filesize',
        UPLOAD_ERR_FORM_SIZE  => 'File exceeds form MAX_FILE_SIZE',
        UPLOAD_ERR_PARTIAL    => 'Upload was incomplete',
        UPLOAD_ERR_NO_FILE    => 'No file uploaded',
        UPLOAD_ERR_NO_TMP_DIR => 'No temp directory',
        UPLOAD_ERR_CANT_WRITE => 'Cannot write to disk',
        UPLOAD_ERR_EXTENSION  => 'PHP extension blocked upload',
    ];
    resp(false, $errors[$file['error']] ?? 'Upload error', null, 400);
}

if ($file['size'] > MAX_UPLOAD_BYTES) {
    resp(false, 'File too large (max 2 GB)', null, 413);
}

// MIME check
$allowedMimes = ['video/mp4', 'video/quicktime', 'video/avi', 'video/x-msvideo',
                 'video/x-matroska', 'video/webm', 'video/mpeg'];
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime  = $finfo->file($file['tmp_name']);

// finfo sometimes gives wrong results for video — also check extension
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$allowedExts = ['mp4', 'mov', 'avi', 'mkv', 'webm', 'mpeg', 'mpg', 'm4v'];

if (!in_array($mime, $allowedMimes, true) && !in_array($ext, $allowedExts, true)) {
    resp(false, 'Invalid file type. Please upload a video file (MP4, MOV, AVI, MKV)', null, 415);
}

// ── Save file ──────────────────────────────────────────────────────────────
$uid      = uniqid('vid_', true);
$safeExt  = in_array($ext, $allowedExts) ? $ext : 'mp4';
$filename = $uid . '.' . $safeExt;
$destPath = STORAGE_PATH . 'uploads' . DIRECTORY_SEPARATOR . $filename;

if (!move_uploaded_file($file['tmp_name'], $destPath)) {
    resp(false, 'Failed to save uploaded file', null, 500);
}

// ── Probe video with ffprobe ───────────────────────────────────────────────
$duration = 0;
$width    = 0;
$height   = 0;

$ffprobeAvail = false;
$probeCmd = FFPROBE_CMD . ' -v quiet -print_format json -show_streams -show_format '
          . escapeshellarg($destPath);
$probeResult = runCmd($probeCmd);

if ($probeResult['code'] === 0) {
    $ffprobeAvail = true;
    $info = json_decode($probeResult['output'], true);
    if ($info) {
        // Duration from format
        $duration = (float)($info['format']['duration'] ?? 0);
        // Width/height from video stream
        foreach (($info['streams'] ?? []) as $stream) {
            if (($stream['codec_type'] ?? '') === 'video') {
                $width    = (int)($stream['width']  ?? 0);
                $height   = (int)($stream['height'] ?? 0);
                if (!$duration) {
                    $duration = (float)($stream['duration'] ?? 0);
                }
                break;
            }
        }
    }
}

// ── Generate thumbnail ─────────────────────────────────────────────────────
$thumbFilename = $uid . '.jpg';
$thumbPath     = STORAGE_PATH . 'thumbnails' . DIRECTORY_SEPARATOR . $thumbFilename;
$thumbUrl      = null;

if ($ffprobeAvail) {
    $thumbCmd = FFMPEG_CMD
              . ' -i ' . escapeshellarg($destPath)
              . ' -ss 1 -vframes 1 -vf "scale=480:-1"'
              . ' -y ' . escapeshellarg($thumbPath)
              . ' 2>&1';
    $thumbResult = runCmd($thumbCmd);
    if (file_exists($thumbPath)) {
        $thumbUrl = storageUrl('thumbnails', $thumbFilename);
    }
}

// ── Create project record ──────────────────────────────────────────────────
$title = pathinfo($file['name'], PATHINFO_FILENAME);
// Clean up title
$title = preg_replace('/[_\-]+/', ' ', $title);
$title = trim($title) ?: 'Untitled Video';

$stmt = db()->prepare(
    'INSERT INTO projects
       (user_id, title, status, original_video, original_name,
        video_duration, video_width, video_height, thumbnail)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$stmt->execute([
    $user['id'],
    $title,
    'uploaded',
    $filename,
    $file['name'],
    $duration,
    $width,
    $height,
    $thumbFilename,
]);
$projectId = (int) db()->lastInsertId();

// Increment quota
db()->prepare('UPDATE users SET quota_used = quota_used + 1 WHERE id = ?')
    ->execute([$user['id']]);

$videoUrl = storageUrl('uploads', $filename);

resp(true, 'Video uploaded successfully', [
    'project_id'     => $projectId,
    'title'          => $title,
    'status'         => 'uploaded',
    'video_url'      => $videoUrl,
    'thumbnail_url'  => $thumbUrl,
    'duration'       => $duration,
    'width'          => $width,
    'height'         => $height,
    'original_name'  => $file['name'],
    'ffprobe_found'  => $ffprobeAvail,
]);
