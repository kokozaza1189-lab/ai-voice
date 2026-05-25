<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Api Controller
 * Handles all AJAX/API requests from the frontend.
 */
class Api extends CI_Controller
{
    public function __construct()
    {
        // Suppress PHP warnings/notices from leaking into JSON responses
        @ini_set('display_errors', 0);
        // Start output buffer so any stray warnings can be discarded in api_resp()
        if (!ob_get_level()) {
            ob_start();
        }

        parent::__construct();

        // CORS headers
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            ob_end_clean();
            http_response_code(200);
            exit;
        }
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Auth
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * POST /api/auth/login
     * POST /api/auth/register
     * POST /api/auth/logout
     * GET  /api/auth/me
     */
    public function auth(string $action = ''): void
    {
        $input = array_merge($_POST, $this->_json_input());

        switch ($action) {

            case 'login':
                $email    = trim($input['email'] ?? '');
                $password = $input['password'] ?? '';

                if (!$email || !$password) {
                    api_resp(false, 'กรุณากรอกอีเมลและรหัสผ่าน', null, 400);
                }

                $user = $this->user_model->get_by_email($email);

                if (!$user || !password_verify($password, $user['password_hash'])) {
                    api_resp(false, 'อีเมลหรือรหัสผ่านไม่ถูกต้อง', null, 401);
                }

                $this->session->set_userdata([
                    'user_id'   => (int)$user['id'],
                    'user_name' => $user['name'],
                    'user_email'=> $user['email'],
                ]);

                unset($user['password_hash']);
                api_resp(true, 'เข้าสู่ระบบสำเร็จ', $user);
                break;

            case 'register':
                $name      = trim($input['name'] ?? '');
                $shop_name = trim($input['shop_name'] ?? '');
                $email     = trim(strtolower($input['email'] ?? ''));
                $password  = $input['password'] ?? '';

                if (!$name || !$email || !$password) {
                    api_resp(false, 'กรุณากรอกข้อมูลให้ครบถ้วน', null, 400);
                }

                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    api_resp(false, 'รูปแบบอีเมลไม่ถูกต้อง', null, 400);
                }

                if (strlen($password) < 6) {
                    api_resp(false, 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร', null, 400);
                }

                if ($this->user_model->email_exists($email)) {
                    api_resp(false, 'อีเมลนี้มีผู้ใช้งานแล้ว', null, 409);
                }

                $user_id = $this->user_model->create([
                    'email'         => $email,
                    'password_hash' => password_hash($password, PASSWORD_BCRYPT),
                    'name'          => $name,
                    'shop_name'     => $shop_name,
                    'plan'          => 'free',
                ]);

                if (!$user_id) {
                    api_resp(false, 'ไม่สามารถสร้างบัญชีได้', null, 500);
                }

                $user = $this->user_model->get_by_id($user_id);
                $this->session->set_userdata([
                    'user_id'    => (int)$user['id'],
                    'user_name'  => $user['name'],
                    'user_email' => $user['email'],
                ]);

                unset($user['password_hash']);
                api_resp(true, 'สมัครสมาชิกสำเร็จ', $user, 201);
                break;

            case 'logout':
                $sid = session_id();
                $this->session->sess_destroy();
                if ($sid) {
                    $this->db->where('id', $sid)->delete('ci_sessions');
                }
                api_resp(true, 'ออกจากระบบแล้ว');
                break;

            case 'me':
                $uid = $this->session->userdata('user_id');
                if (!$uid) {
                    api_resp(false, 'ยังไม่ได้เข้าสู่ระบบ', null, 401);
                }
                $user = $this->user_model->get_public((int)$uid);
                api_resp(true, '', $user);
                break;

            default:
                api_resp(false, 'Invalid action', null, 404);
        }
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Upload
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * POST /api/upload  (multipart/form-data, field: video)
     */
    public function upload(): void
    {
        set_time_limit(300);
        $uid = $this->_require_auth();

        if (!isset($_FILES['video'])) {
            api_resp(false, 'ไม่พบไฟล์วิดีโอ', null, 400);
        }

        $file = $_FILES['video'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errMsg = $this->_upload_error_message($file['error']);
            api_resp(false, 'อัปโหลดล้มเหลว: ' . $errMsg, null, 400);
        }

        // Validate file size
        if ($file['size'] > MAX_UPLOAD_BYTES) {
            api_resp(false, 'ไฟล์ใหญ่เกินไป (สูงสุด 2GB)', null, 413);
        }

        // Validate mime type
        $finfo    = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);
        $allowed  = ['video/mp4', 'video/quicktime', 'video/x-msvideo', 'video/webm', 'video/mpeg', 'video/x-matroska'];

        if (!in_array($mimeType, $allowed)) {
            api_resp(false, 'รูปแบบไฟล์ไม่รองรับ (รองรับ: MP4, MOV, AVI, WEBM, MKV)', null, 415);
        }

        // Generate unique filename
        $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = 'vid_' . $uid . '_' . time() . '_' . substr(md5(uniqid()), 0, 8) . '.' . $ext;
        $destDir  = storage_path('uploads');
        $destPath = $destDir . $filename;

        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            api_resp(false, 'ไม่สามารถบันทึกไฟล์ได้', null, 500);
        }

        // Probe video metadata
        $this->load->library('ffmpeg_lib');
        $info = $this->ffmpeg_lib->probe($destPath);

        $duration = (float)($info['duration'] ?? 0);
        $width    = (int)($info['width'] ?? 0);
        $height   = (int)($info['height'] ?? 0);

        // Generate thumbnail
        $thumbFilename = 'thumb_' . pathinfo($filename, PATHINFO_FILENAME) . '.jpg';
        $thumbPath     = storage_path('thumbnails') . $thumbFilename;
        $this->ffmpeg_lib->thumbnail($destPath, $thumbPath, 1);

        // Create project record
        $title     = pathinfo($file['name'], PATHINFO_FILENAME);
        $projectId = $this->project_model->create([
            'user_id'        => $uid,
            'title'          => $title,
            'status'         => 'uploaded',
            'original_video' => $filename,
            'original_name'  => $file['name'],
            'video_duration' => $duration,
            'video_width'    => $width,
            'video_height'   => $height,
            'thumbnail'      => file_exists($thumbPath) ? $thumbFilename : null,
        ]);

        // Extract keyframes for Claude Vision analysis
        // Stored as thumbnails/kf_{projectId}_{n}.jpg
        if ($projectId && $duration > 0) {
            $this->ffmpeg_lib->extract_frames(
                $destPath,
                $duration,
                storage_path('thumbnails'),
                'kf_' . $projectId,
                0   // auto: 3 frames (≤10s), 4 (≤30s), 5 (>30s)
            );
        }

        if (!$projectId) {
            api_resp(false, 'ไม่สามารถสร้างโปรเจกต์ได้', null, 500);
        }

        // Increment user quota
        $this->user_model->increment_quota($uid);

        $project = $this->project_model->get_by_id($projectId, $uid);
        $project = $this->project_model->add_urls($project);

        api_resp(true, 'อัปโหลดสำเร็จ', [
            'project_id'   => $projectId,
            'title'        => $project['title'],
            'duration'     => $duration,
            'width'        => $width,
            'height'       => $height,
            'file_size'    => $file['size'],
            'original_name'=> $file['name'],
            'video_url'    => $project['video_url'],
            'thumbnail_url'=> $project['thumbnail_url'],
        ]);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Script Styles
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * GET /api/script_styles
     * Returns available TikTok script style options for the Wizard UI.
     */
    public function script_styles(): void
    {
        $this->_require_auth();
        api_resp(true, 'ok', get_script_styles());
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Analyze
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * POST /api/analyze
     * Generates a Thai script for the project video.
     */
    public function analyze(): void
    {
        $uid   = $this->_require_auth();
        $input = $this->_json_input();
        $pid   = (int)($input['project_id'] ?? 0);

        if (!$pid) {
            api_resp(false, 'กรุณาระบุ project_id', null, 400);
        }

        $project = $this->project_model->get_by_id($pid, $uid);
        if (!$project) {
            api_resp(false, 'ไม่พบโปรเจกต์', null, 404);
        }

        // Optional script style: viral|trust|urgency|story|question|review|problem|exclusive
        $style  = trim($input['style']   ?? '');
        // Optional character ID — sent from wizard if user already selected a voice;
        // drives the register/tone of the generated script (Gen Z vs formal expert etc.)
        $charId = trim($input['char_id'] ?? '');

        // Product details provided by user (optional but enriches the script)
        $productInfo = [];
        if (!empty($input['product_info']) && is_array($input['product_info'])) {
            $pi = $input['product_info'];
            $productInfo = [
                'name'       => trim($pi['name']       ?? ''),
                'price'      => trim($pi['price']      ?? ''),
                'features'   => trim($pi['features']   ?? ''),
                'audience'   => trim($pi['audience']   ?? ''),
                'promotion'  => trim($pi['promotion']  ?? ''),
                'channel'    => trim($pi['channel']    ?? ''),
            ];
            // Save product_info to project for future use
            $this->project_model->update($pid, [
                'product_info' => json_encode($productInfo, JSON_UNESCAPED_UNICODE),
            ]);
            // Use product name as project title if provided
            if (!empty($productInfo['name'])) {
                $this->project_model->update($pid, ['title' => $productInfo['name']]);
                $project['title'] = $productInfo['name'];
            }
        } elseif (!empty($project['product_info'])) {
            // Re-use saved product info if not re-submitted
            $productInfo = json_decode($project['product_info'], true) ?? [];
        }

        $script = $this->_generate_script($project, $style, $productInfo, $charId);

        // Update project
        $this->project_model->update($pid, [
            'script' => $script,
            'status' => 'analyzed',
        ]);

        api_resp(true, 'วิเคราะห์สำเร็จ', [
            'project_id'   => $pid,
            'script'       => $script,
            'product_info' => $productInfo,
            'video_info'   => [
                'duration' => $project['video_duration'],
                'width'    => $project['video_width'],
                'height'   => $project['video_height'],
                'title'    => $project['title'],
            ],
        ]);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Voices
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * GET /api/voices
     */
    public function voices(): void
    {
        $this->load->library('TTS');
        api_resp(true, '', $this->tts->get_voices());
    }

    // ──────────────────────────────────────────────────────────────────────────
    // TTS
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * POST /api/tts
     * Generates audio from script using edge-tts / OpenAI TTS.
     *
     * Pass preview=true to generate without modifying the project record.
     * In preview mode, a temp file (preview_{uid}_{time}.mp3) is used instead
     * of the project's permanent audio file.
     */
    public function tts(): void
    {
        set_time_limit(300); // 5 min — OpenVoice full-generate can take 2-3 min on CPU
        $uid     = $this->_require_auth();
        $input   = $this->_json_input();
        $pid          = (int)($input['project_id'] ?? 0);
        $preview      = !empty($input['preview']);        // true = no project update
        $quickPreview = !empty($input['quick_preview']);  // true = edge-tts only (fast), implies $preview

        if (!$pid) {
            api_resp(false, 'กรุณาระบุ project_id', null, 400);
        }

        $project = $this->project_model->get_by_id($pid, $uid);
        if (!$project) {
            api_resp(false, 'ไม่พบโปรเจกต์', null, 404);
        }

        $script  = trim($input['script']   ?? $project['script']      ?? '');
        $voiceId = $input['voice_id']       ?? $project['voice_id']    ?? 'th-TH-PremwadeeNeural';
        $charId  = $input['char_id']        ?? '';
        $rate    = $input['rate']           ?? $project['voice_rate']  ?? '+0%';
        $pitch   = $input['pitch']          ?? $project['voice_pitch'] ?? '+0Hz';

        if (!$script) {
            api_resp(false, 'ไม่มีสคริปต์สำหรับสร้างเสียง', null, 400);
        }

        // ── Cloned voice path (OpenVoice v2 — local, free) ──────────────────
        // voice_id format: "clone:{clone_db_id}"  e.g. "clone:3"
        // Bypass edge-tts and call voice_clone_openvoice.py generate instead.
        if (strncmp($voiceId, 'clone:', 6) === 0) {
            $cloneDbId = (int)substr($voiceId, 6);
            $this->load->model('VoiceClone_model', 'vc_model');
            $clone = $this->vc_model->get_by_id($cloneDbId, $uid);

            if (!$clone || $clone['status'] !== 'ready') {
                api_resp(false, 'Voice Clone ยังไม่พร้อมใช้งาน', null, 400);
            }

            // Resolve sample file path
            $samplePath = storage_path('voice_samples') . basename($clone['sample_path']);
            if (!file_exists($samplePath)) {
                api_resp(false, 'ไม่พบไฟล์ตัวอย่างเสียง กรุณาสร้าง Voice Clone ใหม่', null, 404);
            }

            if ($preview || $quickPreview) {
                $prefix        = $quickPreview ? 'qpreview_clone_' : 'fpreview_clone_';
                $audioFilename = $prefix . $uid . '_' . time() . '.wav';
            } else {
                $audioFilename = 'audio_' . $pid . '_' . time() . '.wav';
            }
            $audioPath = storage_path('audio') . $audioFilename;

            $script2    = FCPATH . 'scripts' . DIRECTORY_SEPARATOR . 'voice_clone_openvoice.py';
            $pythonExe  = trim(PYTHON_CMD, '"');
            // Base edge-tts voice for Thai speech generation (must be a real edge-tts voice ID)
            // Never pass clone:/openvoice: IDs to edge-tts; default to neutral Thai voice
            $rawVoice  = $project['voice_id'] ?? '';
            $baseVoice = (strncmp($rawVoice, 'clone:', 6) === 0
                       || strncmp($rawVoice, 'openvoice:', 10) === 0
                       || strncmp($rawVoice, 'xtts:', 5) === 0
                       || empty($rawVoice))
                       ? 'th-TH-PremwadeeNeural'
                       : $rawVoice;
            $argv = [
                $pythonExe, $script2,
                '--action', 'generate',
                '--sample', $samplePath,
                '--text',   $script,
                '--output', $audioPath,
                '--voice',  $baseVoice,
            ];
            // Quick preview: skip OpenVoice → edge-tts only (fast ~2-3s)
            // Full clone preview ($preview=true, $quickPreview=false): run full OpenVoice but don't save
            if ($quickPreview) {
                $argv[] = '--preview';
            }

            $descriptors = [0=>['pipe','r'], 1=>['pipe','w'], 2=>['pipe','w']];
            $proc = proc_open($argv, $descriptors, $pipes);
            if (!is_resource($proc)) {
                api_resp(false, 'ไม่สามารถเริ่ม voice clone process ได้', null, 500);
            }
            fclose($pipes[0]);
            $stdout = stream_get_contents($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[1]); fclose($pipes[2]);
            proc_close($proc);

            $parsed = $this->_parse_python_stdout($stdout);
            if (!is_array($parsed) || empty($parsed['success'])) {
                $errMsg = $parsed['error'] ?? trim($stdout . $stderr) ?: 'Unknown error';
                if (!$preview) {
                    $this->project_model->update($pid, ['status' => 'failed']);
                }
                api_resp(false, 'สร้างเสียง Clone ล้มเหลว: ' . $errMsg, null, 500);
            }

            if (!$preview) {
                $this->project_model->update($pid, [
                    'audio_path'  => $audioFilename,
                    'voice_id'    => $voiceId,
                    'voice_rate'  => $rate,
                    'voice_pitch' => '+0Hz',
                    'script'      => $script,
                    'status'      => 'tts_done',
                ]);
            }

            $audioUrl = base_url('storage/audio/' . rawurlencode($audioFilename));
            api_resp(true, 'สร้างเสียง Clone สำเร็จ', [
                'project_id'   => $pid,
                'audio_url'    => $audioUrl,
                'voice_id'     => $voiceId,
                'clone_name'   => $clone['name'],
                'preview'      => $preview || $quickPreview,
                'quick_preview'=> $quickPreview,
            ]);
        }
        // ─────────────────────────────────────────────────────────────────────

        $this->load->library('TTS');
        $rate  = $this->tts->normalize_rate($rate);
        $pitch = $this->tts->normalize_pitch($pitch);

        // Always use character preset's rate_hint + pitch when char_id is provided
        // and the caller didn't explicitly override rate
        if (empty($input['rate']) && !empty($charId)) {
            $preset = $this->tts->get_voice_preset($voiceId, $charId);
            if ($preset) {
                $rate  = $this->tts->normalize_rate($preset['rate_hint']);
                $pitch = $this->tts->normalize_pitch($preset['pitch']);
            }
        }

        // Build output path — use a separate preview file to avoid overwriting
        // the project's real audio when in preview mode
        if ($preview) {
            $audioFilename = 'preview_' . $uid . '_' . time() . '.mp3';
            $srtPath = $assPath = '';   // no subtitle files for previews
            $srtFilename = $assFilename = '';
        } else {
            $ts            = time();
            $audioFilename = 'audio_' . $pid . '_' . $ts . '.mp3';
            $srtFilename   = 'sub_'   . $pid . '_' . $ts . '.srt';
            $assFilename   = 'sub_'   . $pid . '_' . $ts . '.ass';
            $srtPath       = storage_path('subtitles') . $srtFilename;
            $assPath       = storage_path('subtitles') . $assFilename;
        }
        $audioPath = storage_path('audio') . $audioFilename;

        // Resolve subtitle style preset from project settings
        $subStyle  = [];
        if (!empty($project['subtitle_style'])) {
            $decoded = json_decode($project['subtitle_style'], true);
            if (is_array($decoded)) {
                $subStyle = $decoded;
            }
        }
        $subPreset = $subStyle['preset'] ?? 'tiktok_bold';

        $result = $this->tts->generate($script, $voiceId, $rate, $pitch, $audioPath, $charId, $srtPath, $assPath, $subPreset);

        if (!$result['success']) {
            if (!$preview) {
                $this->project_model->update($pid, ['status' => 'failed']);
            }
            api_resp(false, 'สร้างเสียงล้มเหลว: ' . $result['output'], null, 500);
        }

        // Only persist to project when this is a real (non-preview) TTS call
        if (!$preview) {
            $updateData = [
                'audio_path'  => $audioFilename,
                'voice_id'    => $voiceId,
                'voice_rate'  => $rate,
                'voice_pitch' => $pitch,
                'script'      => $script,
                'status'      => 'tts_done',
            ];

            // Persist SRT + ASS paths if generated
            if (!empty($result['srt_written']) && !empty($srtFilename)) {
                $updateData['srt_path'] = $srtFilename;
            }
            if (!empty($result['ass_written']) && !empty($assFilename)) {
                $updateData['ass_path'] = $assFilename;
            }

            $this->project_model->update($pid, $updateData);
        }

        $audioUrl = base_url('storage/audio/' . rawurlencode($audioFilename));
        $srtUrl   = (!$preview && !empty($result['srt_written']) && !empty($srtFilename))
                    ? base_url('storage/subtitles/' . rawurlencode($srtFilename)) : null;
        $assUrl   = (!$preview && !empty($result['ass_written']) && !empty($assFilename))
                    ? base_url('storage/subtitles/' . rawurlencode($assFilename)) : null;

        api_resp(true, 'สร้างเสียงสำเร็จ', [
            'project_id' => $pid,
            'audio_url'  => $audioUrl,
            'srt_url'    => $srtUrl,
            'ass_url'    => $assUrl,
            'voice_id'   => $voiceId,
            'rate'       => $rate,
            'pitch'      => $pitch,
            'preview'    => $preview,
        ]);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Merge
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * POST /api/merge
     * Merges video + audio (+ optional subtitle burning) using FFmpeg.
     *
     * Body: { project_id: int, subtitle_enabled?: bool }
     * subtitle_enabled defaults to the project's saved subtitle_enabled setting.
     * If true and an ASS file exists for the project, subtitles are burned in.
     */
    public function merge(): void
    {
        set_time_limit(300);
        $uid   = $this->_require_auth();
        $input = $this->_json_input();
        $pid   = (int)($input['project_id'] ?? 0);

        if (!$pid) {
            api_resp(false, 'กรุณาระบุ project_id', null, 400);
        }

        $project = $this->project_model->get_by_id($pid, $uid);
        if (!$project) {
            api_resp(false, 'ไม่พบโปรเจกต์', null, 404);
        }

        if (empty($project['original_video'])) {
            api_resp(false, 'ไม่พบไฟล์วิดีโอต้นฉบับ', null, 400);
        }

        if (empty($project['audio_path'])) {
            api_resp(false, 'ยังไม่ได้สร้างเสียงพากย์', null, 400);
        }

        $videoPath = storage_path('uploads') . $project['original_video'];
        $audioPath = storage_path('audio')   . $project['audio_path'];

        if (!file_exists($videoPath)) {
            api_resp(false, 'ไม่พบไฟล์วิดีโอ: ' . $project['original_video'], null, 404);
        }

        if (!file_exists($audioPath)) {
            api_resp(false, 'ไม่พบไฟล์เสียง: ' . $project['audio_path'], null, 404);
        }

        // ── Subtitle decision ──────────────────────────────────────────────────
        // Request body can override; falls back to project setting
        $subtitleEnabled = isset($input['subtitle_enabled'])
            ? (bool)$input['subtitle_enabled']
            : (bool)($project['subtitle_enabled'] ?? false);

        $assPath = null;
        if ($subtitleEnabled && !empty($project['ass_path'])) {
            $candidate = storage_path('subtitles') . basename($project['ass_path']);
            if (file_exists($candidate)) {
                $assPath = $candidate;
            }
        }

        $this->load->library('ffmpeg_lib');

        $mergedFilename = 'merged_' . $pid . '_' . time() . '.mp4';
        $mergedPath     = storage_path('merged') . $mergedFilename;

        // ── Merge ─────────────────────────────────────────────────────────────
        if ($assPath) {
            $result = $this->ffmpeg_lib->merge_with_subtitle($videoPath, $audioPath, $assPath, $mergedPath);
            $subtitleBurned = $result['success'];
            // Fallback: if subtitle burn fails, try plain merge
            if (!$result['success']) {
                $result = $this->ffmpeg_lib->merge($videoPath, $audioPath, $mergedPath);
                $subtitleBurned = false;
            }
        } else {
            $result = $this->ffmpeg_lib->merge($videoPath, $audioPath, $mergedPath);
            $subtitleBurned = false;
        }

        if (!$result['success']) {
            $this->project_model->update($pid, ['status' => 'failed']);
            api_resp(false, 'รวมวิดีโอล้มเหลว: ' . substr($result['output'], -500), null, 500);
        }

        $this->project_model->update($pid, [
            'merged_path' => $mergedFilename,
            'status'      => 'merged',
        ]);

        $mergedUrl = base_url('storage/merged/' . rawurlencode($mergedFilename));

        api_resp(true, 'รวมวิดีโอสำเร็จ', [
            'project_id'      => $pid,
            'merged_url'      => $mergedUrl,
            'subtitle_burned' => $subtitleBurned,
        ]);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Export
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * POST /api/export  — export to selected platforms
     * GET  /api/export?project_id=X  — list exports for project
     */
    public function export(): void
    {
        set_time_limit(600);
        $uid = $this->_require_auth();

        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $pid  = (int)($this->input->get('project_id') ?? 0);
            if (!$pid) {
                api_resp(false, 'กรุณาระบุ project_id', null, 400);
            }
            $exports = $this->export_model->get_by_project($pid);
            api_resp(true, '', $exports);
        }

        // POST
        $input     = $this->_json_input();
        $pid       = (int)($input['project_id'] ?? 0);
        $platforms = $input['platforms'] ?? ['tiktok'];

        if (!$pid) {
            api_resp(false, 'กรุณาระบุ project_id', null, 400);
        }

        $project = $this->project_model->get_by_id($pid, $uid);
        if (!$project) {
            api_resp(false, 'ไม่พบโปรเจกต์', null, 404);
        }

        // Determine source video (merged > original)
        $sourcePath = null;
        if (!empty($project['merged_path'])) {
            $sourcePath = storage_path('merged') . $project['merged_path'];
        } elseif (!empty($project['original_video'])) {
            $sourcePath = storage_path('uploads') . $project['original_video'];
        }

        if (!$sourcePath || !file_exists($sourcePath)) {
            api_resp(false, 'ไม่พบไฟล์วิดีโอสำหรับ export', null, 400);
        }

        $this->load->library('ffmpeg_lib');

        // Platform dimension map
        $platformDims = unserialize(PLATFORMS);

        $results  = [];
        $hasError = false;

        foreach ($platforms as $platform) {
            $platform = strtolower(trim($platform));

            if (!isset($platformDims[$platform])) {
                $results[] = ['platform' => $platform, 'status' => 'failed', 'error' => 'Unknown platform'];
                continue;
            }

            $dims  = $platformDims[$platform];
            $w     = $dims['w'];
            $h     = $dims['h'];
            $label = $dims['label'];

            $outFilename = 'export_' . $pid . '_' . $platform . '_' . time() . '.mp4';
            $outPath     = storage_path('exports') . $outFilename;

            // Create/update export record
            $exportId = $this->export_model->upsert($pid, $platform, [
                'width'  => $w,
                'height' => $h,
                'status' => 'processing',
            ]);

            $result = $this->ffmpeg_lib->export($sourcePath, $outPath, $w, $h);

            if ($result['success']) {
                $fileSize = filesize($outPath);
                $this->export_model->update_status($exportId, 'done', [
                    'output_path' => $outFilename,
                    'file_size'   => $fileSize,
                ]);

                $results[] = [
                    'platform'     => $platform,
                    'label'        => $label,
                    'status'       => 'done',
                    'width'        => $w,
                    'height'       => $h,
                    'file_size'    => $fileSize,
                    'download_url' => base_url('storage/exports/' . rawurlencode($outFilename)),
                ];
            } else {
                $this->export_model->update_status($exportId, 'failed');
                $results[] = [
                    'platform' => $platform,
                    'label'    => $label,
                    'status'   => 'failed',
                    'error'    => 'FFmpeg failed',
                ];
                $hasError = true;
            }
        }

        // Update project status
        if (!$hasError) {
            $this->project_model->update($pid, ['status' => 'exported']);
        }

        api_resp(true, 'Export เสร็จสิ้น', ['exports' => $results]);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Projects
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * GET  /api/projects        — list all user projects
     * GET  /api/projects/{id}   — get single project
     * POST /api/projects/update — update project fields
     * POST /api/projects/delete — delete project
     */
    public function projects(string $action = ''): void
    {
        $uid = $this->_require_auth();

        // GET requests
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            if (is_numeric($action) && (int)$action > 0) {
                // Single project
                $p = $this->project_model->get_by_id((int)$action, $uid);
                if (!$p) {
                    api_resp(false, 'ไม่พบโปรเจกต์', null, 404);
                }
                $p            = $this->project_model->add_urls($p);
                $p['exports'] = $this->export_model->get_by_project((int)$action);
                api_resp(true, '', $p);
            }

            // All projects
            $page     = (int)($this->input->get('page') ?? 1);
            $limit    = (int)($this->input->get('limit') ?? 20);
            $projects = $this->project_model->get_by_user($uid, $page, $limit);
            api_resp(true, '', $projects);
        }

        // POST requests
        $input = array_merge($_POST, $this->_json_input());

        if ($action === 'update') {
            $pid = (int)($input['project_id'] ?? 0);
            if (!$pid) {
                api_resp(false, 'กรุณาระบุ project_id', null, 400);
            }

            $project = $this->project_model->get_by_id($pid, $uid);
            if (!$project) {
                api_resp(false, 'ไม่พบโปรเจกต์', null, 404);
            }

            // Allowed fields to update
            $allowed = ['title', 'script', 'voice_id', 'voice_rate', 'voice_pitch',
                        'subtitle_enabled', 'subtitle_style'];
            $update  = [];
            foreach ($allowed as $field) {
                if (isset($input[$field])) {
                    $val = $input[$field];
                    // Encode subtitle_style array → JSON string for storage
                    if ($field === 'subtitle_style' && is_array($val)) {
                        $val = json_encode($val, JSON_UNESCAPED_UNICODE);
                    }
                    $update[$field] = $val;
                }
            }

            if (empty($update)) {
                api_resp(false, 'ไม่มีข้อมูลสำหรับอัปเดต', null, 400);
            }

            $this->project_model->update($pid, $update);
            $updated = $this->project_model->get_by_id($pid, $uid);
            $updated = $this->project_model->add_urls($updated);

            api_resp(true, 'อัปเดตสำเร็จ', $updated);
        }

        if ($action === 'delete') {
            $pid = (int)($input['project_id'] ?? 0);
            if (!$pid) {
                api_resp(false, 'กรุณาระบุ project_id', null, 400);
            }

            $project = $this->project_model->get_by_id($pid, $uid);
            if (!$project) {
                api_resp(false, 'ไม่พบโปรเจกต์', null, 404);
            }

            // Delete physical files
            $this->_delete_project_files($project);

            // Delete exports
            $this->export_model->delete_by_project($pid);

            // Delete project
            $this->project_model->delete($pid);

            // Decrement quota
            $this->user_model->decrement_quota($uid);

            api_resp(true, 'ลบโปรเจกต์สำเร็จ');
        }

        api_resp(false, 'Invalid request', null, 400);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Subtitle
    // ──────────────────────────────────────────────────────────────────────────

    // ──────────────────────────────────────────────────────────────────────────
    // Voice Clone
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * GET  /api/voice_clone/list      — list user's cloned voices
     * POST /api/voice_clone/upload    — upload sample + create clone (XTTS v2, local/free)
     * POST /api/voice_clone/delete    — delete a clone (removes sample file + DB record)
     * POST /api/voice_clone/generate  — TTS using cloned voice (called by tts() internally)
     *
     * Provider: Coqui XTTS v2 — zero-shot cloning, runs locally, no API key needed
     */
    public function voice_clone(string $action = ''): void
    {
        set_time_limit(180);
        $uid = $this->_require_auth();
        $this->load->model('VoiceClone_model', 'vc_model');

        // ── List ──────────────────────────────────────────────────────────────
        if ($action === 'list' || ($_SERVER['REQUEST_METHOD'] === 'GET' && !$action)) {
            $clones = $this->vc_model->get_by_user($uid);
            foreach ($clones as &$c) {
                $c['sample_url'] = !empty($c['sample_path'])
                    ? base_url('storage/voice_samples/' . rawurlencode(basename($c['sample_path'])))
                    : null;
            }
            api_resp(true, '', ['clones' => $clones]);
        }

        $input = array_merge($_POST, $this->_json_input());

        // ── Upload + Create clone (XTTS v2) ───────────────────────────────────
        if ($action === 'upload') {
            $name        = trim($input['name'] ?? '');
            $description = trim($input['description'] ?? '');

            if (!$name) {
                api_resp(false, 'กรุณาตั้งชื่อ Voice ให้กับเสียงของคุณ', null, 400);
            }

            // Validate uploaded file
            if (empty($_FILES['sample']) || $_FILES['sample']['error'] !== UPLOAD_ERR_OK) {
                api_resp(false, 'กรุณาอัปโหลดไฟล์เสียงตัวอย่าง', null, 400);
            }

            $file    = $_FILES['sample'];
            $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['mp3', 'wav', 'm4a', 'ogg', 'flac', 'webm', 'mp4'];

            if (!in_array($ext, $allowed, true)) {
                api_resp(false, 'รองรับไฟล์เสียง: ' . implode(', ', $allowed), null, 400);
            }
            if ($file['size'] < 10000) {  // ~3 วินาที
                api_resp(false, 'ไฟล์เสียงสั้นเกินไป (ต้องการอย่างน้อย 3 วินาที)', null, 400);
            }
            if ($file['size'] > 50 * 1024 * 1024) {
                api_resp(false, 'ไฟล์เสียงต้องมีขนาดไม่เกิน 50 MB', null, 400);
            }

            // Save sample file
            $sampleDir = storage_path('voice_samples');
            if (!is_dir($sampleDir)) mkdir($sampleDir, 0755, true);

            $sampleFilename = 'sample_' . $uid . '_' . time() . '.' . $ext;
            $samplePath     = $sampleDir . $sampleFilename;

            if (!move_uploaded_file($file['tmp_name'], $samplePath)) {
                api_resp(false, 'บันทึกไฟล์ตัวอย่างล้มเหลว', null, 500);
            }

            // Create DB record (processing)
            $cloneId = $this->vc_model->create([
                'user_id'     => $uid,
                'name'        => $name,
                'description' => $description,
                'sample_path' => $sampleFilename,
                'provider'    => 'openvoice_v2',
            ]);
            $this->vc_model->update($cloneId, ['status' => 'processing']);

            // Run voice_clone_openvoice.py --action create (validates + pre-extracts embedding)
            $script    = FCPATH . 'scripts' . DIRECTORY_SEPARATOR . 'voice_clone_openvoice.py';
            $pythonExe = trim(PYTHON_CMD, '"');
            $argv      = [
                $pythonExe, $script,
                '--action', 'create',
                '--name',   $name,
                '--sample', $samplePath,
            ];

            $descriptors = [0 => ['pipe','r'], 1 => ['pipe','w'], 2 => ['pipe','w']];
            $proc = proc_open($argv, $descriptors, $pipes);

            if (!is_resource($proc)) {
                $this->vc_model->update($cloneId, ['status' => 'failed', 'error_msg' => 'Cannot start Python process']);
                api_resp(false, 'ไม่สามารถเริ่มกระบวนการสร้าง Voice Clone', null, 500);
            }

            fclose($pipes[0]);
            $stdout = stream_get_contents($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[1]); fclose($pipes[2]);
            proc_close($proc);

            $parsed = $this->_parse_python_stdout($stdout);

            if (!is_array($parsed) || empty($parsed['success'])) {
                $errMsg = $parsed['error'] ?? trim($stdout . $stderr) ?: 'Unknown error';
                $this->vc_model->update($cloneId, ['status' => 'failed', 'error_msg' => $errMsg]);
                api_resp(false, 'สร้าง Voice Clone ล้มเหลว: ' . $errMsg, null, 500);
            }

            // Success — OpenVoice ใช้ sample_path เป็น voice_id
            $voiceId = 'openvoice:' . $sampleFilename;
            $this->vc_model->update($cloneId, [
                'provider_voice_id' => $voiceId,
                'status'            => 'ready',
            ]);

            $clone = $this->vc_model->get_by_id($cloneId, $uid);
            $clone['sample_url'] = base_url('storage/voice_samples/' . rawurlencode($sampleFilename));

            api_resp(true, "สร้าง Voice Clone \"$name\" สำเร็จ", ['clone' => $clone]);
        }

        // ── Delete ────────────────────────────────────────────────────────────
        if ($action === 'delete') {
            $cid = (int)($input['clone_id'] ?? 0);
            if (!$cid) {
                api_resp(false, 'กรุณาระบุ clone_id', null, 400);
            }

            $clone = $this->vc_model->get_by_id($cid, $uid);
            if (!$clone) {
                api_resp(false, 'ไม่พบ Voice Clone', null, 404);
            }

            // Delete sample file via Python script (handles any cleanup)
            if (!empty($clone['sample_path'])) {
                $samplePath = storage_path('voice_samples') . basename($clone['sample_path']);
                $script     = FCPATH . 'scripts' . DIRECTORY_SEPARATOR . 'voice_clone_openvoice.py';
                $pythonExe  = trim(PYTHON_CMD, '"');
                $argv       = [$pythonExe, $script, '--action', 'delete', '--sample', $samplePath];
                $descriptors = [0 => ['pipe','r'], 1 => ['pipe','w'], 2 => ['pipe','w']];
                $proc = proc_open($argv, $descriptors, $pipes);
                if (is_resource($proc)) {
                    fclose($pipes[0]);
                    stream_get_contents($pipes[1]);
                    stream_get_contents($pipes[2]);
                    fclose($pipes[1]); fclose($pipes[2]);
                    proc_close($proc);
                }
            }

            $this->vc_model->delete($cid);
            api_resp(true, 'ลบ Voice Clone สำเร็จ');
        }

        api_resp(false, 'Invalid voice_clone action', null, 400);
    }

    /**
     * POST /api/subtitle/settings  — save subtitle_enabled + subtitle_style
     * POST /api/subtitle/generate  — re-generate SRT from project audio/script
     */
    public function subtitle(string $action = ''): void
    {
        $uid   = $this->_require_auth();
        $input = array_merge($_POST, $this->_json_input());
        $pid   = (int)($input['project_id'] ?? 0);

        if (!$pid) {
            api_resp(false, 'กรุณาระบุ project_id', null, 400);
        }

        $project = $this->project_model->get_by_id($pid, $uid);
        if (!$project) {
            api_resp(false, 'ไม่พบโปรเจกต์', null, 404);
        }

        // ── Settings: save subtitle_enabled + subtitle_style ─────────────────
        if ($action === 'settings') {
            $update = [];

            if (isset($input['subtitle_enabled'])) {
                $update['subtitle_enabled'] = (int)(bool)$input['subtitle_enabled'];
            }
            if (isset($input['subtitle_style'])) {
                $style = $input['subtitle_style'];
                $update['subtitle_style'] = is_array($style)
                    ? json_encode($style, JSON_UNESCAPED_UNICODE)
                    : (string)$style;
            }

            if (empty($update)) {
                api_resp(false, 'ไม่มีข้อมูลสำหรับอัปเดต', null, 400);
            }

            $this->project_model->update($pid, $update);
            $updated = $this->project_model->get_by_id($pid, $uid);
            $updated = $this->project_model->add_urls($updated);

            api_resp(true, 'บันทึกการตั้งค่า subtitle สำเร็จ', [
                'subtitle_enabled' => (bool)$updated['subtitle_enabled'],
                'subtitle_style'   => $updated['subtitle_style'],
                'srt_url'          => $updated['srt_url'],
            ]);
        }

        // ── Generate: re-run TTS → SRT for this project ──────────────────────
        if ($action === 'generate') {
            set_time_limit(120);

            $script  = $project['script'] ?? '';
            $voiceId = $project['voice_id']    ?? 'th-TH-PremwadeeNeural';
            $rate    = $project['voice_rate']  ?? '+0%';
            $pitch   = $project['voice_pitch'] ?? '+0Hz';

            // Subtitle generation uses edge-tts for timing only (not actual clone voice).
            // If voice_id is a clone reference (clone:N) or empty/invalid for edge-tts,
            // fall back to the default Thai female voice — timing will match the real audio.
            if (empty($voiceId) || stripos($voiceId, 'clone:') === 0) {
                $voiceId = 'th-TH-PremwadeeNeural';
            }

            // Resolve char_id from voice settings (stored voice may have been mint/naan/etc.)
            // For SRT-only regeneration we don't need to re-generate audio — just re-stream.
            // We re-use the existing audio file name but write a new SRT.
            $audioFile = $project['audio_path'] ?? '';
            if (!$audioFile) {
                api_resp(false, 'ยังไม่มีไฟล์เสียง กรุณาสร้างเสียงพากย์ก่อน', null, 400);
            }
            if (!$script) {
                api_resp(false, 'ไม่มีสคริปต์สำหรับสร้าง subtitle', null, 400);
            }

            $this->load->library('TTS');
            $rate  = $this->tts->normalize_rate($rate);
            $pitch = $this->tts->normalize_pitch($pitch);

            // Resolve style preset from project subtitle_style
            $subStyle  = [];
            if (!empty($project['subtitle_style'])) {
                $decoded = json_decode($project['subtitle_style'], true);
                if (is_array($decoded)) $subStyle = $decoded;
            }
            $subPreset = $subStyle['preset'] ?? 'tiktok_bold';

            $ts            = time();
            $srtFilename   = 'sub_' . $pid . '_' . $ts . '.srt';
            $assFilename   = 'sub_' . $pid . '_' . $ts . '.ass';
            $srtPath       = storage_path('subtitles') . $srtFilename;
            $assPath       = storage_path('subtitles') . $assFilename;
            $tempAudioPath = storage_path('audio') . 'tmp_srt_' . $pid . '_' . $ts . '.mp3';

            $result = $this->tts->generate(
                $script, $voiceId, $rate, $pitch,
                $tempAudioPath, '', $srtPath, $assPath, $subPreset
            );

            // Clean up temporary audio
            if (file_exists($tempAudioPath)) {
                @unlink($tempAudioPath);
            }

            if (!$result['srt_written'] && !$result['ass_written']) {
                api_resp(false, 'สร้าง subtitle ล้มเหลว: ' . $result['output'], null, 500);
            }

            // Delete old subtitle files
            foreach (['srt_path', 'ass_path'] as $field) {
                if (!empty($project[$field])) {
                    $old = storage_path('subtitles') . basename($project[$field]);
                    if (file_exists($old)) @unlink($old);
                }
            }

            $updateData = [];
            if ($result['srt_written']) $updateData['srt_path'] = $srtFilename;
            if ($result['ass_written']) $updateData['ass_path'] = $assFilename;
            $this->project_model->update($pid, $updateData);

            $srtUrl = $result['srt_written'] ? base_url('storage/subtitles/' . rawurlencode($srtFilename)) : null;
            $assUrl = $result['ass_written'] ? base_url('storage/subtitles/' . rawurlencode($assFilename)) : null;

            api_resp(true, 'สร้าง subtitle สำเร็จ', [
                'srt_url'    => $srtUrl,
                'ass_url'    => $assUrl,
                'srt_path'   => $srtFilename,
                'ass_path'   => $assFilename,
                'sub_preset' => $subPreset,
            ]);
        }

        api_resp(false, 'Invalid subtitle action', null, 400);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Private helpers
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Require authentication. Returns user ID or sends 401 and exits.
     */
    private function _require_auth(): int
    {
        $uid = $this->session->userdata('user_id');
        if (!$uid) {
            api_resp(false, 'Unauthorized', null, 401);
        }
        return (int)$uid;
    }

    /**
     * Parse JSON request body.
     */
    private function _json_input(): array
    {
        $raw = file_get_contents('php://input');
        if (!$raw) {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Parse JSON from Python script stdout.
     * Scans from the last line backwards to find the first valid JSON object.
     * This handles cases where the script prints non-JSON warnings before the result.
     */
    private function _parse_python_stdout(string $stdout): ?array
    {
        $lines = array_reverse(array_filter(array_map('trim', explode("\n", $stdout))));
        foreach ($lines as $line) {
            if ($line !== '' && $line[0] === '{') {
                $decoded = json_decode($line, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        }
        return null;
    }

    /**
     * Generate a Thai TikTok-style product script.
     * Uses Claude API if configured, falls back to template.
     *
     * @param array  $project
     * @param string $style        Script style hint
     * @param array  $productInfo  Product details for richer script
     */
    private function _generate_script(array $project, string $style = '', array $productInfo = [], string $char_id = ''): string
    {
        $title    = !empty($productInfo['name']) ? $productInfo['name'] : ($project['title'] ?? 'สินค้าของเรา');
        $duration = (float)($project['video_duration'] ?? 30);
        $pid      = (int)$project['id'];

        // Load keyframes (extracted during upload) for Claude Vision
        $keyframes = $this->_load_keyframes($pid);

        // Try Claude API if key is set
        if (defined('CLAUDE_API_KEY') && CLAUDE_API_KEY !== '') {
            $script = $this->_claude_generate($title, $duration, $style, $productInfo, $keyframes, $char_id);
            if ($script) {
                return $script;
            }
        }

        // Fallback: Thai TikTok script templates
        return generate_thai_script($title, $duration, $style, $productInfo);
    }

    /**
     * Load keyframes for a project as base64-encoded JPEG strings.
     * Keyframes are extracted during upload: thumbnails/kf_{pid}_{n}.jpg
     *
     * @param int $pid  Project ID
     * @return array    Array of base64 strings
     */
    private function _load_keyframes(int $pid): array
    {
        $frames   = [];
        $thumbDir = storage_path('thumbnails');

        for ($i = 1; $i <= 5; $i++) {
            $path = $thumbDir . 'kf_' . $pid . '_kf_' . $i . '.jpg';
            if (file_exists($path) && filesize($path) > 1024) {  // >1KB = valid frame
                $frames[] = base64_encode(file_get_contents($path));
            }
        }

        return $frames;
    }

    /**
     * Generate TikTok-style script via Claude API (Anthropic).
     * Prompt engineered for Thai short-video commerce content.
     *
     * Script length matches video duration exactly.
     * Keyframes (if available) are sent to Claude Vision to understand video content.
     *
     * Style guidance map:
     *   viral     = Hook ดึงใจ "หยุดดูก่อน"
     *   trust     = Social proof + ลูกค้าจริง
     *   urgency   = ของจำกัด / ลดแค่วันนี้
     *   story     = เล่าเรื่องก่อนนำเสนอ
     *   question  = ถามเพื่อ engage ก่อน
     *   review    = รีวิวตรงๆ ไม่โอเวอร์
     *   problem   = ระบุ pain point → solution
     *   exclusive = Insider / ของลับ
     *
     * @param string $title
     * @param float  $duration    Video duration (script will match this length)
     * @param string $style
     * @param array  $productInfo
     * @param array  $keyframes   Array of base64-encoded JPEG strings from video
     */
    private function _claude_generate(string $title, float $duration, string $style = '', array $productInfo = [], array $keyframes = [], string $char_id = ''): ?string
    {
        $apiKey = CLAUDE_API_KEY;
        $model  = CLAUDE_MODEL;

        // ── Script length: match video duration exactly ───────────────────
        $targetSec   = max(15, min(120, $duration));
        $charsTarget = (int)($targetSec * 15);          // Thai ~15 chars/sec
        $charsMin    = (int)($charsTarget * 0.85);
        $charsMax    = (int)($charsTarget * 1.15);

        // ── Product details block ─────────────────────────────────────────
        $productBlock = '';
        if (!empty($productInfo['name']))      $productBlock .= "\n• ชื่อสินค้า: " . $productInfo['name'];
        if (!empty($productInfo['price']))     $productBlock .= "\n• ราคา: " . $productInfo['price'] . " บาท";
        if (!empty($productInfo['features']))  $productBlock .= "\n• จุดเด่น: " . $productInfo['features'];
        if (!empty($productInfo['audience']))  $productBlock .= "\n• กลุ่มเป้าหมาย: " . $productInfo['audience'];
        if (!empty($productInfo['promotion'])) $productBlock .= "\n• โปรโมชัน: " . $productInfo['promotion'];
        if (!empty($productInfo['channel']))   $productBlock .= "\n• ช่องทาง: " . $productInfo['channel'];

        // ── Style-specific hook & tone guide ──────────────────────────────
        $styleGuide = [
            'viral' => [
                'hook'  => '"หยุดก่อนนะ ถ้าเลื่อนผ่านไปจะเสียใจ" หรือ "โอ้โห ทำไมไม่มีใครบอกว่ามีของแบบนี้"',
                'tone'  => 'พลังงานสูง ตื่นเต้น กระตุกอารมณ์ ทำให้รู้สึก FOMO',
                'must'  => 'ต้องมีจุดที่ทำให้คนอยากแชร์หรือแท็กเพื่อน',
            ],
            'trust' => [
                'hook'  => '"บอกตรงๆ เลยนะ ไม่ได้โอเวอร์" หรือ "กว่า X ออเดอร์แล้ว รีวิวดีหมดเลย"',
                'tone'  => 'จริงใจ ไม่แสดงอาการขาย พูดแบบเพื่อนแนะนำเพื่อน',
                'must'  => 'ต้องมีตัวเลขลูกค้าหรือรีวิว เพิ่มความน่าเชื่อถือ',
            ],
            'urgency' => [
                'hook'  => '"แจ้งด่วน เหลือน้อยมากแล้ว" หรือ "โปรนี้พรุ่งนี้หมดแล้วนะ"',
                'tone'  => 'เร่งด่วน กระตุ้น ทำให้รู้สึกว่าต้องตัดสินใจเดี๋ยวนี้',
                'must'  => 'ต้องมีเหตุผลที่ต้องสั่งวันนี้เท่านั้น ไม่ใช่แค่บอกว่าเร่ง',
            ],
            'story' => [
                'hook'  => '"ขอเล่าให้ฟังนิดนึงนะ" หรือ "ก่อนหน้านี้เคยมีปัญหาแบบนี้อยู่"',
                'tone'  => 'เล่าเรื่องจริง เชื่อมอารมณ์ ค่อยๆ พาไปถึงสินค้า',
                'must'  => 'เรื่องต้องสั้น กระชับ เชื่อมกับ pain point ของกลุ่มเป้าหมาย',
            ],
            'question' => [
                'hook'  => '"เคยเป็นแบบนี้มั้ย?" หรือ "ใครที่กำลังหา X อยู่ ดูนี่ก่อนนะ"',
                'tone'  => 'ตั้งคำถามที่ทำให้คนดูรู้สึกว่า "นั่นแหละฉัน" แล้วตอบด้วยสินค้า',
                'must'  => 'คำถามต้องเฉพาะเจาะจง ไม่ใช่คำถามกว้างๆ',
            ],
            'review' => [
                'hook'  => '"ลองดูว่าจริงมั้ย บอกตรงๆ เลยนะ" หรือ "ใช้มาสักพักแล้ว จะรีวิวตรงๆ ไม่มีโอเวอร์"',
                'tone'  => 'Honest review แบบเพื่อน มีทั้งดีและข้อควรรู้ น่าเชื่อถือมากกว่าโฆษณา',
                'must'  => 'พูดข้อดีจริงๆ ที่ชอบ และข้อที่ควรรู้ ทำให้ดูจริงใจ',
            ],
            'problem' => [
                'hook'  => '"ถ้าเหนื่อยกับปัญหานี้อยู่ ฟังตรงนี้ก่อน" หรือ "ปัญหานี้หมดไปแล้วนะ"',
                'tone'  => 'ระบุปัญหาชัด ทำให้คนดูรู้สึกว่าเข้าใจเขา แล้วนำเสนอสินค้าเป็นคำตอบ',
                'must'  => 'อธิบายว่าสินค้าแก้ปัญหายังไง ไม่ใช่แค่บอกว่าดี',
            ],
            'exclusive' => [
                'hook'  => '"จะบอกความลับให้ฟังนะ" หรือ "ของตัวนี้คนส่วนใหญ่ยังไม่รู้ว่ามี"',
                'tone'  => 'ทำให้รู้สึกว่าได้รับข้อมูลพิเศษ insider tip ที่คนอื่นไม่รู้',
                'must'  => 'ต้องทำให้รู้สึกพิเศษ ไม่ใช่แค่ขายของทั่วไป',
            ],
        ];

        $sg = $styleGuide[$style] ?? null;
        $styleInstr = $sg
            ? "\nสไตล์สคริปต์: \"{$style}\"\n"
              . "• Hook แนะนำ: {$sg['hook']}\n"
              . "• น้ำเสียง: {$sg['tone']}\n"
              . "• ต้องมี: {$sg['must']}"
            : '';

        // ── Character voice register (optional) ───────────────────────────
        // When the user pre-selects a voice character, tailor script language to match
        $charRegister = [
            'mint'  => "เขียนในสไตล์สาว Gen Z TikTok: ประโยคสั้นมาก ตัดฉับ พลังงานสูง ใช้ \"โอ้โหหห\" \"ดีมากกกก\" \"ปังมากจริงๆ\" \"ว้าวว\" \"อ่ะ\" ได้ตามธรรมชาติ เน้นความตื่นเต้นจริงใจ ไม่ใช่แสดง",
            'naan'  => "เขียนในสไตล์ผู้นำเสนอมืออาชีพ ชัดถ้อยชัดคำ ประโยคมีโครงสร้าง น่าเชื่อถือ ใช้ข้อมูลจริง ไม่ใช้ภาษาวัยรุ่น แต่ยังฟังดูเป็นกันเอง ไม่แข็งทื่อ",
            'james' => "เขียนในสไตล์หนุ่มขายของ TikTok เจ้าถิ่น กระตือรือร้น พูดตรง ใช้ \"เฮ้ย\" \"บอกเลยนะ\" \"ดีจริงๆ ไม่โกหก\" \"ลองดูได้เลย\" พลังงานสูงแต่ไม่แสดงมากเกิน",
            'doc'   => "เขียนในสไตล์ผู้เชี่ยวชาญให้คำแนะนำ: ใช้ข้อมูล ตัวเลข เหตุผลจริง ประโยคหนักแน่น ฟังแล้วเชื่อได้ ไม่ใช้ภาษาวัยรุ่นหรือ hype เกิน",
        ];
        $charInstr = !empty($char_id) && isset($charRegister[$char_id])
            ? "\nสไตล์การพูดของตัวละคร: " . $charRegister[$char_id]
            : '';

        // ── System prompt ─────────────────────────────────────────────────
        $hasFrames = count($keyframes) > 0;

        $systemPrompt =
            "คุณคือผู้เชี่ยวชาญเขียนสคริปต์พากย์วิดีโอสั้น TikTok/Reels ภาษาไทย\n"
          . "งานของคุณคือเขียนบทพูดที่ฟังดูเหมือนคนจริงๆ พูด ไม่ใช่อ่านสคริปต์\n\n"

          . "=== หลักการสำคัญ: เขียนเหมือนพูด ไม่ใช่เขียนเหมือนโฆษณา ===\n"
          . "ROBOTIC (ห้ามทำ): ประโยคสั้นๆ วางเรียงต่อกันแบบ bullet list — ฟังดูตัดฉับ ขาดการไหล\n"
          . "  ตัวอย่างที่ห้าม: \"สินค้าดี. ราคาถูก. สั่งเยอะ. รีวิวดี. สั่งได้เลย.\"\n"
          . "NATURAL (ทำแบบนี้): ประโยคเชื่อมกันด้วย context — ไหลลื่น มีเหตุมีผล มีอารมณ์\n"
          . "  ตัวอย่างที่ดี: \"ของตัวนี้บอกเลยนะ ดีกว่าที่คิดไว้มากเลย พอลองใช้แล้วก็ไม่อยากเปลี่ยนไปใช้ยี่ห้ออื่นอีกแล้ว\"\n\n"

          . "=== จังหวะสำหรับ TTS (สำคัญมาก) ===\n"
          . "• จุลภาค (,) = หยุดสั้น 0.3 วิ — ใช้เชื่อมประโยคที่ต่อเนื่องกัน\n"
          . "• มหัพภาค (.) = หยุด 0.6 วิ — ใช้เมื่อจบความคิดหนึ่ง\n"
          . "• ขึ้นบรรทัดใหม่ = หยุด 0.8 วิ — ใช้เมื่อเปลี่ยนจุดสำคัญ\n"
          . "• ห้ามต่อประโยคยาวๆ ไม่มีเครื่องหมาย — TTS จะออกเสียงไม่มีจังหวะ\n\n"

          . "=== Energy Arc (วิธีสร้างพลังงานตลอดคลิป) ===\n"
          . "• [Hook 0-3 วิ]: พลังงานสูง ดึงคนหยุดทันที — hook ต้องโดนในประโยคแรก\n"
          . "• [Body ตรงกลาง]: พลังงานปกติ เล่าเรื่อง ให้เหตุผล สร้างความไว้ใจ\n"
          . "• [CTA ท้าย]: พลังงานสูงขึ้นอีกครั้ง กระตุ้นให้ลงมือทำ\n\n"

          . "=== คำเชื่อมที่ทำให้เสียงพูดธรรมชาติ ===\n"
          . "• ใช้: \"พอ...แล้ว...\" / \"ที่ชอบมากที่สุดก็คือ...\" / \"จริงๆ แล้ว...\" / \"คือ...\"\n"
          . "  \"แล้วก็...\" / \"แต่ที่สำคัญกว่านั้นคือ...\" / \"ลองดูแล้วก็...\" / \"บอกได้เลยว่า...\"\n"
          . "• ห้ามใช้: \"นอกจากนี้\" \"ยิ่งไปกว่านั้น\" \"อีกทั้ง\" \"ดังนั้น\" (ภาษาเขียนเกินไป)\n\n"

          . "=== กฎเหล็ก ===\n"
          . "1. ห้ามขึ้นต้นด้วย \"สวัสดีค่ะ/ครับ\" เด็ดขาด\n"
          . "2. ห้ามภาษาโฆษณา TV: \"ผลิตภัณฑ์\" \"นวัตกรรม\" \"มาตรฐาน\" \"รับประกัน\" \"คุณภาพสูง\"\n"
          . "3. ห้าม emoji / สัญลักษณ์ / วงเล็บ (TTS ออกเสียงแปลก)\n"
          . "4. แต่ละประโยคต้องให้ข้อมูลหรืออารมณ์ใหม่ ห้ามพูดสิ่งเดิมซ้ำด้วยคำใหม่\n"
          . "5. ราคา + ช่องทางสั่ง ต้องมีเสมอถ้ามีข้อมูล — คือสิ่งที่คนดูรอฟัง\n"
          . "6. เก็บปลายทาง/ส่งฟรี — พูดถึงถ้ามีข้อมูล คนไทยเช็กเรื่องนี้ก่อนตัดสินใจ\n"
          . ($hasFrames
              ? "7. วิเคราะห์ภาพจากวิดีโอ อ้างอิงสิ่งที่เห็น เพื่อให้สคริปต์ fit กับคอนเทนต์จริง\n"
              . "8. ตอบด้วยสคริปต์เท่านั้น ไม่มี label, หัวข้อ, หรือ comment ใดๆ\n"
              : "7. ตอบด้วยสคริปต์เท่านั้น ไม่มี label, หัวข้อ, หรือ comment ใดๆ\n")

          . "\n=== ตัวอย่างบทพูดที่ดี (สังเกตการไหล ไม่ใช่แค่ประโยคสั้นๆ ต่อกัน) ===\n"
          . "ตัวอย่าง 1 — สไตล์ discovery + ราคา:\n"
          . "\"หยุดดูก่อนนะ ของตัวนี้เพิ่งลองมาแล้ว ต้องมาบอกเลย\n"
          . "คือดีกว่าที่คิดไว้มากจริงๆ แค่ราคา X บาทเอง แต่คุณภาพเกินราคาเยอะมาก\n"
          . "พอใช้แล้วก็ไม่อยากไปหาตัวอื่นอีกแล้ว สั่งมาแล้วก็กว่าพันออเดอร์ คนรีวิวดีทุกคนเลยนะ\n"
          . "ส่งฟรี เก็บปลายทางได้ด้วย ใครสนใจกดรูปโปรไฟล์ได้เลยนะ\"\n\n"
          . "ตัวอย่าง 2 — สไตล์ pain point + story:\n"
          . "\"ใครมีปัญหาแบบนี้อยู่บ้างนะ? ก่อนหน้านี้ก็เคยลองมาหลายตัวแล้วไม่เวิร์กซักที\n"
          . "จนมาเจอตัวนี้แหละ ลองใช้แล้วบอกได้เลยว่า เห็นผลจริงๆ ไม่ได้โอเวอร์นะ\n"
          . "ที่ชอบมากที่สุดก็คือมันแก้ที่ต้นเหตุเลย ไม่ใช่แค่ปิดทับชั่วคราว\n"
          . "ใครสนใจ ลิงก์อยู่ใน bio นะ หรือทักมาถามได้เลย\"\n\n"
          . "ตัวอย่าง 3 — สไตล์ urgency + social proof:\n"
          . "\"แจ้งด่วนนะ ราคานี้ไม่ได้มีตลอด รอบที่แล้วหมดใน 2 ชั่วโมงเลย\n"
          . "X บาทเท่านั้น แต่คุณภาพไม่ธรรมดาเลยนะ สั่งกันมาเยอะมากแล้ว รีวิวดีหมดทุกคน\n"
          . "พลาดรอบที่แล้วมาเสียดายกันเยอะ อย่าให้เสียดายอีกรอบนะ\n"
          . "กดสั่งได้เลย ก่อนของหมดนะ\"";

        // ── User prompt ───────────────────────────────────────────────────
        $userPromptText =
            "เขียนสคริปต์พากย์เสียง TikTok"
          . ($hasFrames ? " (วิเคราะห์ภาพด้านบนด้วย)" : "")
          . "\n"
          . ($productBlock
              ? "\nข้อมูลสินค้า:{$productBlock}"
              : "\nชื่อ/หัวข้อ: \"{$title}\"")
          . "\n\nความยาววิดีโอ: {$targetSec} วินาที → ตัวอักษรไทยรวม {$charsMin}–{$charsMax} ตัว"
          . $styleInstr
          . $charInstr
          . "\n\nต้องการ:"
          . "\n- เขียนเป็นบทพูดต่อเนื่อง ไหลลื่น — ไม่ใช่ประโยคสั้นๆ เรียงต่อกันแบบ bullet"
          . "\n- ใช้คำเชื่อม เช่น \"พอ...แล้ว\" / \"ที่ชอบที่สุดก็คือ\" / \"จริงๆ นะ\" ให้เป็นธรรมชาติ"
          . "\n- แต่ละประโยคต้องให้ข้อมูลใหม่ ห้ามพูดสิ่งเดิมซ้ำ"
          . "\n- คำเดียวกันห้ามใช้มากกว่า 1 ครั้ง เช่น ดีมาก / คุ้มค่า / สั่งได้เลย"
          . "\n- ฟังแล้วต้องรู้สึกว่าเป็นคนจริงๆ พูด ไม่ใช่ AI อ่านสคริปต์"
          . "\n\nสำคัญ: ความยาวต้องพอดี {$targetSec} วินาทีเมื่อพากย์จริง ไม่สั้นหรือยาวกว่านั้น";

        // ── Build content array (images + text) ──────────────────────────
        $userContent = [];

        // Add keyframe images (max 5 to limit token usage)
        $framesToSend = array_slice($keyframes, 0, 5);
        foreach ($framesToSend as $b64) {
            $userContent[] = [
                'type'   => 'image',
                'source' => [
                    'type'       => 'base64',
                    'media_type' => 'image/jpeg',
                    'data'       => $b64,
                ],
            ];
        }

        // Add text prompt
        $userContent[] = ['type' => 'text', 'text' => $userPromptText];

        // ── API request ───────────────────────────────────────────────────
        $payload = [
            'model'      => $model,
            'max_tokens' => 800,
            'system'     => $systemPrompt,
            'messages'   => [
                ['role' => 'user', 'content' => $userContent],
            ],
        ];

        $ch = curl_init('https://api.anthropic.com/v1/messages');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'x-api-key: ' . $apiKey,
                'anthropic-version: 2023-06-01',
            ],
            CURLOPT_TIMEOUT        => 45,  // longer timeout for vision requests
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200 || !$response) {
            return null;
        }

        $data = json_decode($response, true);
        $text = $data['content'][0]['text'] ?? null;

        // Strip any accidental markdown or label prefixes
        if ($text) {
            $text = preg_replace('/^(สคริปต์|script|วิดีโอ)[:\s]+/iu', '', trim($text));
        }

        return $text ?: null;
    }

    /**
     * Delete physical files for a project.
     */
    private function _delete_project_files(array $project): void
    {
        $files = [
            storage_path('uploads')    . ($project['original_video'] ?? ''),
            storage_path('audio')      . ($project['audio_path']     ?? ''),
            storage_path('merged')     . ($project['merged_path']    ?? ''),
            storage_path('thumbnails') . ($project['thumbnail']      ?? ''),
        ];

        foreach ($files as $f) {
            if ($f && file_exists($f)) {
                @unlink($f);
            }
        }

        // Delete keyframe files (kf_{pid}_kf_1.jpg … kf_{pid}_kf_5.jpg)
        $pid      = (int)$project['id'];
        $thumbDir = storage_path('thumbnails');
        for ($i = 1; $i <= 5; $i++) {
            $kf = $thumbDir . 'kf_' . $pid . '_kf_' . $i . '.jpg';
            if (file_exists($kf)) {
                @unlink($kf);
            }
        }

        // Delete export files
        $exports = $this->export_model->get_by_project($pid);
        foreach ($exports as $exp) {
            if (!empty($exp['output_path'])) {
                $expPath = storage_path('exports') . $exp['output_path'];
                if (file_exists($expPath)) {
                    @unlink($expPath);
                }
            }
        }
    }

    /**
     * Get human-readable upload error message.
     */
    private function _upload_error_message(int $code): string
    {
        $messages = [
            UPLOAD_ERR_INI_SIZE   => 'ไฟล์ใหญ่เกินค่า upload_max_filesize ใน php.ini',
            UPLOAD_ERR_FORM_SIZE  => 'ไฟล์ใหญ่เกินที่กำหนดในฟอร์ม',
            UPLOAD_ERR_PARTIAL    => 'อัปโหลดไฟล์ไม่สมบูรณ์',
            UPLOAD_ERR_NO_FILE    => 'ไม่มีไฟล์ถูกอัปโหลด',
            UPLOAD_ERR_NO_TMP_DIR => 'ไม่พบ temp directory',
            UPLOAD_ERR_CANT_WRITE => 'ไม่สามารถเขียนไฟล์ลงดิสก์',
            UPLOAD_ERR_EXTENSION  => 'การอัปโหลดถูกหยุดโดย extension',
        ];
        return $messages[$code] ?? 'ข้อผิดพลาดที่ไม่ทราบ (code: ' . $code . ')';
    }
}
