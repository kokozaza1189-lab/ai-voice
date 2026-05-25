<?php
/**
 * HyperShorts — Video Analysis + Script Generation API
 * POST { project_id }
 */
require_once __DIR__ . '/config.php';
set_time_limit(60);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    resp(false, 'Method not allowed', null, 405);
}

$user = authUser();

$body      = json_decode(file_get_contents('php://input'), true) ?? [];
$input     = array_merge($_POST, $body);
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

$filename = $project['original_name'] ?? $project['original_video'] ?? '';
$duration = (float)$project['video_duration'];
$width    = (int)$project['video_width'];
$height   = (int)$project['video_height'];

// ── Generate script ────────────────────────────────────────────────────────
$script = '';

if (CLAUDE_API_KEY !== '') {
    $script = generateScriptClaude($filename, $duration, $width, $height);
}

if (!$script) {
    $script = generateScriptTemplate($filename, $duration);
}

// ── Update DB ──────────────────────────────────────────────────────────────
db()->prepare(
    "UPDATE projects SET script = ?, status = 'analyzed', updated_at = NOW() WHERE id = ?"
)->execute([$script, $projectId]);

resp(true, 'Analysis complete', [
    'project_id' => $projectId,
    'title'      => $project['title'],
    'script'     => $script,
    'status'     => 'analyzed',
    'video_info' => [
        'duration' => $duration,
        'width'    => $width,
        'height'   => $height,
        'filename' => $filename,
    ],
]);

// ── Claude API call ────────────────────────────────────────────────────────
function generateScriptClaude(string $filename, float $duration, int $w, int $h): string {
    $dur = round($duration);
    $res = $w && $h ? "{$w}x{$h}" : 'unknown';

    $prompt = "สร้างสคริปต์พากย์เสียงภาษาไทยสำหรับคลิปสินค้า "
            . "ความยาว {$dur} วินาที ความละเอียด {$res} "
            . "จากชื่อไฟล์: {$filename}\n\n"
            . "กรุณาตอบเฉพาะสคริปต์ภาษาไทยเท่านั้น ไม่เกิน 3 ประโยค "
            . "น่าเชื่อถือ เน้นจุดเด่นของสินค้า เหมาะสำหรับ TikTok/Reels "
            . "ไม่มีหัวข้อ ไม่มีคำอธิบาย ตอบแค่สคริปต์เลย";

    $payload = json_encode([
        'model'      => CLAUDE_MODEL,
        'max_tokens' => 300,
        'messages'   => [
            ['role' => 'user', 'content' => $prompt],
        ],
    ], JSON_UNESCAPED_UNICODE);

    $ch = curl_init('https://api.anthropic.com/v1/messages');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'x-api-key: ' . CLAUDE_API_KEY,
            'anthropic-version: 2023-06-01',
        ],
        CURLOPT_TIMEOUT        => 30,
    ]);

    $resp     = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200 || !$resp) {
        return '';
    }

    $data = json_decode($resp, true);
    return trim($data['content'][0]['text'] ?? '');
}

// ── Template fallback ──────────────────────────────────────────────────────
function generateScriptTemplate(string $filename, float $duration): string {
    $lower = strtolower($filename);

    // Keyword detection
    $categories = [
        'skincare|cream|serum|moisturizer|face|skin|ครีม|เซรั่ม|หน้า' =>
            "✨ ผิวสวยใสเริ่มต้นจากการดูแลที่ถูกต้อง! สูตรพิเศษจากธรรมชาติ บำรุงผิวลึกถึงชั้นในไม่แห้งตึง เห็นผลภายใน 7 วัน รีบสั่งได้เลยนะคะ ส่งฟรีทั่วประเทศ!",
        'food|coffee|tea|drink|snack|อาหาร|กาแฟ|ชา|ขนม' =>
            "☕ รสชาติที่คุณต้องลอง! คัดสรรวัตถุดิบคุณภาพพรีเมียม ทุกคำเต็มไปด้วยความอร่อย ไม่มีสารกันบูด ปลอดภัยสำหรับทุกคน สั่งเลยวันนี้ราคาพิเศษ!",
        'fashion|clothes|shirt|dress|bag|shoes|เสื้อ|กระเป๋า|รองเท้า' =>
            "👗 สไตล์ที่ใช่สำหรับทุกโอกาส! ผ้าคุณภาพดี ตัดเย็บประณีต ใส่สบายทั้งวัน มีให้เลือกหลายสี หลายไซซ์ เริ่มต้นแค่ 299 บาท ส่งไวภายใน 1-2 วัน!",
        'gadget|tech|phone|computer|electronic|มือถือ|คอม|อุปกรณ์' =>
            "📱 เทคโนโลยีล้ำสุดในงบที่คุณจ่ายได้! ประสิทธิภาพสูง ใช้งานง่าย ทนทาน รับประกัน 1 ปี มีบริการหลังการขาย สั่งซื้อได้แล้ววันนี้!",
        'supplement|vitamin|health|สุขภาพ|วิตามิน|อาหารเสริม' =>
            "💊 ดูแลสุขภาพจากภายในสู่ภายนอก! วิตามินและแร่ธาตุครบถ้วน ช่วยเสริมภูมิคุ้มกัน ลดความเมื่อยล้า สดชื่นทั้งวัน ผ่านการรับรอง อย. แล้ว!",
        'home|decor|furniture|kitchen|บ้าน|ของตกแต่ง|เฟอร์นิเจอร์|ครัว' =>
            "🏠 เปลี่ยนบ้านให้สวยงามด้วยงบน้อย! ดีไซน์ทันสมัย วัสดุแข็งแรงทนทาน ติดตั้งง่าย เหมาะกับทุกสไตล์การตกแต่ง ราคาดีที่สุดในตลาด!",
    ];

    foreach ($categories as $pattern => $script) {
        if (preg_match("/$pattern/i", $lower)) {
            return $script;
        }
    }

    // Generic default
    $scripts = [
        "🌟 สินค้าคุณภาพพรีเมียมที่คุณไม่ควรพลาด! ผลิตด้วยวัตถุดิบชั้นดี ใช้งานได้ยาวนาน คุ้มค่าทุกบาท โอกาสพิเศษนี้มีจำนวนจำกัด สั่งเลยก่อนหมด!",
        "💫 พบกับสินค้าสุดพิเศษที่จะเปลี่ยนชีวิตคุณ! คุณภาพระดับมืออาชีพในราคาที่เข้าถึงได้ ลูกค้ากว่า 10,000 คนไว้วางใจแล้ว มีของพร้อมส่งทันที!",
        "⭐ ของดีราคาเด็ด ไม่ซื้อเสียใจแน่นอน! ทดลองใช้ได้ 30 วัน ถ้าไม่ถูกใจคืนเงิน 100% บริการดี ส่งไว คุณภาพเกินราคา รีบสั่งได้เลยนะคะ!",
    ];

    // Use filename hash for variety
    $seed = abs(crc32($filename));
    return $scripts[$seed % count($scripts)];
}
