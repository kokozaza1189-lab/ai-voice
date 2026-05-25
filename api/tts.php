<?php
/**
 * HyperShorts — TTS Generation API
 * POST { project_id, voice_id, rate }
 */
require_once __DIR__ . '/config.php';
set_time_limit(120);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    resp(false, 'Method not allowed', null, 405);
}

$user  = authUser();
$body  = json_decode(file_get_contents('php://input'), true) ?? [];
$input = array_merge($_POST, $body);

$projectId = (int)($input['project_id'] ?? 0);
$voiceId   = trim($input['voice_id']   ?? 'th-TH-PremwadeeNeural');
$rate      = trim($input['rate']       ?? '+0%');

if (!$projectId) {
    resp(false, 'project_id required', null, 400);
}

// Validate voice
$validVoices = ['th-TH-PremwadeeNeural', 'th-TH-NiwatNeural', 'th-TH-PremwadeeNeural'];
if (!in_array($voiceId, $validVoices, true)) {
    $voiceId = 'th-TH-PremwadeeNeural';
}

// Validate rate
if (!preg_match('/^[+-]\d{1,3}%$/', $rate)) {
    $rate = '+0%';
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

$script = trim($project['script'] ?? '');
if (!$script) {
    resp(false, 'No script found. Please run analysis first.', null, 400);
}

// ── Prepare paths ──────────────────────────────────────────────────────────
$audioFilename = 'audio_' . $projectId . '_' . uniqid() . '.mp3';
$audioPath     = STORAGE_PATH . 'audio' . DIRECTORY_SEPARATOR . $audioFilename;
$ttsScript     = BASE_PATH . DIRECTORY_SEPARATOR . 'scripts' . DIRECTORY_SEPARATOR . 'tts.py';

if (!file_exists($ttsScript)) {
    resp(false, 'TTS script not found: ' . $ttsScript, null, 500);
}

// ── Run edge-tts ───────────────────────────────────────────────────────────
$cmd = PYTHON_CMD
     . ' ' . escapeshellarg($ttsScript)
     . ' --text '   . escapeshellarg($script)
     . ' --voice '  . escapeshellarg($voiceId)
     . ' --rate '   . escapeshellarg($rate)
     . ' --output ' . escapeshellarg($audioPath);

$result = runCmd($cmd);

// Check if audio file was created
if (!file_exists($audioPath) || filesize($audioPath) === 0) {
    $errOut = $result['output'];

    // Friendly error messages
    if (strpos($errOut, 'No module named') !== false || strpos($errOut, 'not installed') !== false) {
        resp(false,
            'edge-tts is not installed. Run this command to install: pip install edge-tts',
            ['install_cmd' => 'pip install edge-tts', 'raw_error' => $errOut],
            500
        );
    }
    if (strpos($errOut, 'python') !== false && strpos($errOut, 'not recognized') !== false) {
        resp(false,
            'Python not found. Please install Python 3.8+ and ensure it is in your PATH.',
            ['raw_error' => $errOut],
            500
        );
    }

    resp(false, 'TTS generation failed. Details: ' . $errOut, null, 500);
}

// ── Parse TTS output ───────────────────────────────────────────────────────
$ttsJson = null;
$lines   = explode("\n", trim($result['output']));
foreach (array_reverse($lines) as $line) {
    $decoded = json_decode(trim($line), true);
    if ($decoded) { $ttsJson = $decoded; break; }
}

$fileSize = filesize($audioPath);

// ── Update project ─────────────────────────────────────────────────────────
db()->prepare(
    "UPDATE projects
        SET audio_path = ?, voice_id = ?, voice_rate = ?, status = 'tts_done', updated_at = NOW()
      WHERE id = ?"
)->execute([$audioFilename, $voiceId, $rate, $projectId]);

$audioUrl = storageUrl('audio', $audioFilename);

resp(true, 'TTS generation successful', [
    'project_id' => $projectId,
    'audio_url'  => $audioUrl,
    'audio_path' => $audioFilename,
    'voice_id'   => $voiceId,
    'rate'       => $rate,
    'file_size'  => $fileSize,
    'status'     => 'tts_done',
]);
