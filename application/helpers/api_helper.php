<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * HyperShorts API Helper
 * Global helper functions for API responses and storage paths.
 */

if (!function_exists('api_resp')) {
    /**
     * Send a JSON API response and halt execution.
     *
     * @param bool   $ok    Whether the request succeeded
     * @param string $msg   Human-readable message
     * @param mixed  $data  Response payload
     * @param int    $code  HTTP status code
     */
    function api_resp(bool $ok, string $msg = '', $data = null, int $code = 200): void
    {
        // Discard any buffered output (PHP warnings, CI3 error HTML, etc.)
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(
            ['success' => $ok, 'message' => $msg, 'data' => $data],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        exit;
    }
}

if (!function_exists('storage_url')) {
    /**
     * Get public URL for a storage file.
     *
     * @param string $subdir  Subdirectory within storage/ (e.g. 'uploads', 'audio')
     * @param string $filename
     * @return string
     */
    function storage_url(string $subdir, string $filename): string
    {
        return base_url('storage/' . $subdir . '/' . rawurlencode($filename));
    }
}

if (!function_exists('storage_path')) {
    /**
     * Get absolute filesystem path for storage directory.
     *
     * @param string $subdir  Optional subdirectory
     * @return string
     */
    function storage_path(string $subdir = ''): string
    {
        $base = FCPATH . 'storage' . DIRECTORY_SEPARATOR;
        return $subdir ? $base . $subdir . DIRECTORY_SEPARATOR : $base;
    }
}

if (!function_exists('esc')) {
    /**
     * HTML escape shorthand.
     *
     * @param string $str
     * @return string
     */
    function esc(string $str): string
    {
        return htmlspecialchars($str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}

if (!function_exists('generate_thai_script')) {
    /**
     * Generate a Thai TikTok-style product video script.
     * Structure: Hook → Pain/Context → Solution → Proof → CTA
     * Script length is matched to video duration (~15 Thai chars/second).
     * Used as fallback when Claude API is not configured.
     *
     * @param string $title       Project/file title (fallback if no product name)
     * @param float  $duration    Video duration in seconds — script length is matched to this
     * @param string $style       Script style key
     * @param array  $productInfo Associative array with product details
     * @return string
     */
    function generate_thai_script(string $title, float $duration = 30, string $style = '', array $productInfo = []): string
    {
        // ── Product detail variables ──────────────────────────────────────────
        $p    = !empty($productInfo['name'])      ? $productInfo['name']      : ($title ?: 'สินค้าของเรา');
        $px   = !empty($productInfo['price'])     ? $productInfo['price']     : '';
        $feat = !empty($productInfo['features'])  ? $productInfo['features']  : '';
        $promo= !empty($productInfo['promotion']) ? $productInfo['promotion'] : '';
        $ch   = !empty($productInfo['channel'])   ? $productInfo['channel']   : '';

        // Natural price phrases (randomised to avoid same wording each run)
        $pricePhrase = $px ? [
            "ราคาแค่ {$px} บาทเอง",
            "{$px} บาท ถูกกว่าที่คิดมากเลย",
            "แค่ {$px} บาท ได้ของแบบนี้มา",
            "จ่ายแค่ {$px} บาทเอง",
        ][array_rand([0,1,2,3])] : "ราคาไม่แพงเลย คุ้มมากจริงๆ";

        // Natural CTA phrases
        $ctaPhrase = $ch ? [
            "กดรูปโปรไฟล์สั่งได้เลยนะ {$ch}",
            "ลิงก์อยู่ใน bio แล้วนะ {$ch}",
            "ทักมาสั่งได้เลยนะ {$ch}",
        ][array_rand([0,1,2])] : [
            "กดรูปโปรไฟล์สั่งได้เลยนะ",
            "ลิงก์อยู่ใน bio นะ รีบก่อนของหมด",
            "ทักมาสั่งได้เลยนะ ส่งทั่วไทย",
        ][array_rand([0,1,2])];

        $featPhrase  = $feat  ? $feat  : 'ใช้แล้วเห็นผลชัด คุณภาพเกินราคามาก';
        $promoPhrase = $promo ? $promo : 'ส่งฟรี เก็บปลายทางได้เลยนะ';

        // Target character count: Thai TTS ~15 chars/second
        $targetChars = max(150, min(1800, (int)($duration * 15)));

        // Select style
        $allStyles = ['viral', 'trust', 'urgency', 'story', 'question', 'review', 'problem', 'exclusive'];
        if (!$style || !in_array($style, $allStyles)) {
            $style = $allStyles[array_rand($allStyles)];
        }

        // ────────────────────────────────────────────────────────────────────
        // Pre-authored flowing scripts — NOT assembled from separate segments.
        // Each variant is written as continuous natural Thai speech with:
        //   • proper energy arc (high hook → info → high CTA)
        //   • connective tissue ("พอ...แล้ว", "ที่ชอบมากก็คือ", "จริงๆ นะ")
        //   • conversational particles ("นะ", "เลย", "จริงๆ", "อ่ะ")
        //   • no repeated phrases or paraphrasing
        // Each style has 3 variants (short/medium/long) — picked by duration.
        // ────────────────────────────────────────────────────────────────────
        $scripts = [

            'viral' => [
                // short (~15-20s ≈ 225-300 chars)
                "หยุดดูก่อนนะ ของตัวนี้ดีกว่าที่คิดไว้มากจริงๆ "
              . "{$p}, {$pricePhrase}. แต่คุณภาพเกินราคาเยอะมาก "
              . "คนสั่งมาแล้วเป็นพัน รีวิวดีทุกคนเลยนะ "
              . "{$ctaPhrase}",

                // medium (~30-45s ≈ 450-675 chars)
                "เดี๋ยวก่อนนะ อย่าเพิ่งเลื่อนผ่าน ดูนี่แป๊บนึงก่อนนะ "
              . "คือ {$p} ตัวนี้ขายดีมากจริงๆ สั่งไปแล้วกว่าพันออเดอร์ "
              . "แต่ยังมีคนไม่รู้จักอยู่เลย {$pricePhrase} ได้ของแบบนี้มา คุ้มมากๆ "
              . "{$featPhrase}. แล้วก็ {$promoPhrase} "
              . "คนที่ซื้อแล้วกลับมาสั่งซ้ำเยอะมาก นั่นคือคำตอบที่ดีที่สุดแล้วนะ "
              . "{$ctaPhrase}",

                // long (~60s+ ≈ 900+ chars)
                "หยุดก่อนนะ ถ้าเลื่อนผ่านไปจะเสียดายมากเลย "
              . "ของตัวนี้บอกเลยว่า ดีกว่าที่คาดไว้เยอะมาก {$p} "
              . "{$pricePhrase}. แต่คุณภาพไม่ธรรมดาเลย ไม่ได้โอเวอร์นะ "
              . "สั่งไปแล้วกว่าพันออเดอร์ คนรีวิวดีหมดทุกคนเลย "
              . "ที่ชอบมากที่สุดก็คือ {$featPhrase}. "
              . "พอใช้แล้วก็รู้เลยว่าทำไมถึงขายดีขนาดนี้ "
              . "แพ็คมาดีมากด้วย ของถึงมือครบ ไม่มีเสียหาย "
              . "{$promoPhrase}. คนที่ลองแล้วบอกว่า ทำไมไม่รู้จักมันเร็วกว่านี้ "
              . "ใครสนใจ {$ctaPhrase}",
            ],

            'trust' => [
                "บอกตรงๆ เลยนะ ไม่ได้จ้างมาพูด "
              . "{$p} ดีจริงๆ สั่งกันมาเป็นพันออเดอร์แล้ว รีวิว 4.9 ดาว "
              . "{$pricePhrase}. {$ctaPhrase}",

                "ขอรีวิวตรงๆ เลยนะ ไม่มีโอเวอร์ "
              . "{$p} ใช้มาพักนึงแล้ว บอกได้เลยว่าคุ้มจริงๆ "
              . "{$featPhrase}. {$pricePhrase} "
              . "กลับมาสั่งซ้ำเกิน 70% นั่นคือคำตอบที่ดีที่สุดแล้ว "
              . "ทุกออเดอร์เช็กคุณภาพก่อนส่ง ไม่เคยมีปัญหา "
              . "{$ctaPhrase}",

                "พูดตรงๆ เลยนะ ของตัวนี้ดีจริง ไม่ได้แต่ง "
              . "{$p} สั่งกันมาเป็นพัน ไม่ใช่ร้อย รีวิว 4.9 ดาวจากคนซื้อจริงทุกคน "
              . "{$featPhrase}. {$pricePhrase} "
              . "พอใช้ไปแล้วก็รู้เลยว่าทำไมคนถึงสั่งซ้ำเยอะขนาดนี้ "
              . "ลูกค้าประจำบอกว่า ร้านนี้ไว้ใจได้มากที่สุดแล้ว "
              . "{$promoPhrase}. ไม่พอใจคืนเงินได้ภายใน 7 วัน ไม่มีเงื่อนไข "
              . "{$ctaPhrase}",
            ],

            'urgency' => [
                "แจ้งด่วนนะ ราคานี้ไม่ได้มีตลอด {$p} {$pricePhrase} เท่านั้น "
              . "ของมีจำกัด รีบก่อนนะ {$ctaPhrase}",

                "รีบดูก่อนเลยนะ สต็อกใกล้หมดแล้ว "
              . "{$p} {$pricePhrase}. คุณภาพไม่ธรรมดาเลย {$featPhrase} "
              . "รอบที่แล้วหมดใน 2 ชั่วโมงเอง คนที่ช้าเสียดายกันเยอะมาก "
              . "{$promoPhrase}. {$ctaPhrase}",

                "แจ้งด่วนเลยนะ ราคานี้ไม่ได้มีตลอด วันนี้วันสุดท้ายแล้ว "
              . "{$p} {$pricePhrase}. แต่คุณภาพเกินราคาเยอะมากเลย "
              . "{$featPhrase}. สั่งเข้ามาทุกวัน หมดเร็วมากจริงๆ "
              . "รอบที่แล้วหมดใน 2 ชั่วโมง คนที่พลาดมาเสียดายกันมาก "
              . "หลังจากนี้ราคาจะกลับปกติแล้วนะ {$promoPhrase} "
              . "กดสั่งตอนนี้เลย {$ctaPhrase}",
            ],

            'story' => [
                "ของเพิ่งถึง ต้องมาแชร์ให้ฟังก่อนเลยนะ "
              . "{$p} คุณภาพเกินราคามากจริงๆ {$pricePhrase} "
              . "{$ctaPhrase}",

                "ก่อนหน้านี้ก็เคยลองมาหลายตัวแล้ว ไม่เวิร์กซักที "
              . "จนมาเจอ {$p} นี่แหละ พอลองใช้แล้วก็ไม่อยากเปลี่ยนอีกแล้ว "
              . "{$featPhrase}. {$pricePhrase} "
              . "ตอนนี้คนรอบข้างถามว่าใช้อะไรอยู่ ต้องแนะนำต่อทุกครั้งเลย "
              . "{$ctaPhrase}",

                "ขอเล่าให้ฟังนิดนึงนะ ก่อนหน้านี้หา {$p} ที่ดีมานานมากเลย "
              . "ลองมาหลายยี่ห้อแล้ว ไม่ได้ผลเท่าที่คิดเลย "
              . "จนมาเจอตัวนี้ พอลองใช้แล้วบอกได้เลยว่า ดีกว่าที่คิดไว้เยอะมาก "
              . "ที่ชอบมากที่สุดก็คือ {$featPhrase}. {$pricePhrase} "
              . "แพ็คมาดีมาก ของครบ ไม่มีเสียหายเลย "
              . "กลายเป็นของที่ขาดไม่ได้ไปแล้ว สั่งซ้ำมาแล้วหลายรอบ "
              . "{$promoPhrase}. {$ctaPhrase}",
            ],

            'question' => [
                "ใครมีปัญหาแบบนี้อยู่บ้าง? มีตัวช่วยให้แล้วนะ "
              . "{$p} {$pricePhrase}. {$featPhrase} "
              . "{$ctaPhrase}",

                "ยังหาของแบบนี้ที่ดีอยู่อีกเหรอ? ดูนี่ก่อนนะ "
              . "{$p} แก้ปัญหาตรงจุดได้จริงๆ {$featPhrase} "
              . "{$pricePhrase}. คนที่ลองแล้วบอกว่า ทำไมไม่รู้จักมันเร็วกว่านี้ "
              . "{$promoPhrase}. {$ctaPhrase}",

                "ใครเป็นแบบนี้บ้างนะ? อยากได้ของดีแต่ราคาไม่แพง หาไม่เจอซักที "
              . "ถ้าใช่ ฟังนี่ก่อนนะ ลองซื้อของไม่ดีมาเสียเงินเยอะพอแล้ว "
              . "{$p} แก้ปัญหาได้จริงๆ ไม่ใช่แค่อ้าง "
              . "{$featPhrase}. {$pricePhrase} "
              . "คนที่ลองแล้วบอกว่า ทำไมไม่รู้จักมันเร็วกว่านี้ "
              . "รีวิวดีหมดเลย ดูคอมเมนต์ได้เลยนะ {$promoPhrase} "
              . "{$ctaPhrase}",
            ],

            'review' => [
                "รีวิวตรงๆ เลยนะ ไม่ได้จ้างมาพูด "
              . "{$p} ใช้มาพักนึงแล้ว บอกได้เลยว่าคุ้มจริงๆ "
              . "{$pricePhrase}. {$ctaPhrase}",

                "ลองดูว่าจริงมั้ย จะรีวิว {$p} ให้ฟังตรงๆ เลยนะ "
              . "ใช้มาได้สักพักแล้ว สิ่งที่พบก็คือ {$featPhrase} "
              . "ข้อดีจริงๆ: ใช้ง่าย เห็นผลชัด ทนทาน "
              . "{$pricePhrase}. เทียบกับที่ลองมาก่อน อันนี้ชนะทุกด้านเลย "
              . "{$ctaPhrase}",

                "ไม่ได้จ้างมาพูดนะ จะรีวิวตรงๆ ให้ฟัง "
              . "ใช้ {$p} มาได้หลายอาทิตย์แล้ว นี่คือสิ่งที่พบจริงๆ "
              . "{$featPhrase}. {$pricePhrase} "
              . "ข้อดีที่ชอบมากก็คือ ใช้ง่าย เห็นผลชัด และทนทานมากด้วย "
              . "สิ่งที่ต้องรู้คือต้องใช้ต่อเนื่อง ถึงจะเห็นผลเต็มที่ "
              . "เทียบกับยี่ห้ออื่นที่ลองมาก่อน อันนี้ชนะทุกอย่างเลย "
              . "{$promoPhrase}. ยังลังเลอยู่? ดูคอมเมนต์คนซื้อจริงได้เลยนะ "
              . "{$ctaPhrase}",
            ],

            'problem' => [
                "ถ้าเหนื่อยกับปัญหานี้อยู่ ฟังตรงนี้ก่อนนะ "
              . "{$p} แก้ตรงจุดเลย {$featPhrase}. {$pricePhrase} "
              . "{$ctaPhrase}",

                "มีปัญหาแบบนี้อยู่ไหม? ส่วนใหญ่เกิดจากเลือกของผิดตัวนะ "
              . "{$p} แก้ตรงจุดนี้โดยเฉพาะเลย {$featPhrase} "
              . "{$pricePhrase}. คนที่ใช้บอกว่าเห็นผลตั้งแต่ครั้งแรกเลย "
              . "{$ctaPhrase}",

                "หมดยุคทนกับปัญหาเดิมๆ แล้วนะ มีทางออกให้แล้ว "
              . "ก่อนหน้านี้ส่วนใหญ่เกิดจากเลือกของผิดตัว "
              . "{$p} แก้ที่ต้นเหตุเลย ไม่ใช่แค่บรรเทาชั่วคราว "
              . "{$featPhrase}. {$pricePhrase} "
              . "คนที่ใช้บอกว่าเห็นผลตั้งแต่ครั้งแรกเลย ไม่ต้องรอนาน "
              . "รีวิวจากคนที่มีปัญหาเดียวกันเต็มคอมเมนต์เลย "
              . "{$promoPhrase}. {$ctaPhrase}",
            ],

            'exclusive' => [
                "จะบอกของลับให้ฟัง อย่าเพิ่งเลื่อนผ่านนะ "
              . "{$p} คนที่รู้ใช้กันหมดแล้ว {$pricePhrase} "
              . "{$ctaPhrase}",

                "ของตัวนี้คนส่วนใหญ่ยังไม่รู้ว่ามีด้วยซ้ำ "
              . "{$p} {$featPhrase}. {$pricePhrase} "
              . "ซื้อตามห้างหรือเว็บดังราคาแพงกว่านี้เยอะมาก "
              . "คนที่รู้จักสั่งซ้ำทุกเดือน ไม่เคยหยุด {$ctaPhrase}",

                "จะบอกความลับให้ฟัง ข้อมูลนี้ไม่ได้บอกทุกคนนะ "
              . "{$p} ยังไม่ดังในไทย แต่คนที่รู้ใช้กันหมดแล้ว "
              . "{$featPhrase}. {$pricePhrase} "
              . "ซื้อตามห้างหรือเว็บดังราคาแพงกว่านี้เยอะมาก "
              . "คนที่รู้จักสั่งซ้ำทุกเดือน ไม่เคยหยุดเลย "
              . "รู้ก่อน ได้เปรียบก่อน ไม่มีใครบอก "
              . "{$promoPhrase}. {$ctaPhrase}",
            ],
        ];

        // ── Pick script variant by duration ───────────────────────────────────
        $variants = $scripts[$style] ?? $scripts['viral'];

        if ($targetChars <= 320) {
            $variant = $variants[0];                            // short
        } elseif ($targetChars <= 700) {
            $variant = $variants[1];                            // medium
        } else {
            $variant = $variants[2] ?? $variants[1];           // long (or medium fallback)
        }

        // If the selected variant is shorter than target, append the next variant
        if (mb_strlen($variant) < $targetChars * 0.7 && isset($variants[1])) {
            $variant = $variants[count($variants) - 1];
        }

        return trim($variant);
    }
}

if (!function_exists('get_script_styles')) {
    /**
     * Return all available script styles with labels.
     * Used in Wizard UI to let user pick a style.
     *
     * @return array  [ ['id' => ..., 'label' => ..., 'desc' => ...], ... ]
     */
    function get_script_styles(): array
    {
        return [
            ['id' => 'viral',     'label' => '🔥 Viral Hook',     'desc' => 'ขึ้นต้นด้วย "หยุดดูก่อน" ดึงสายตาทันที'],
            ['id' => 'trust',     'label' => '⭐ Social Proof',   'desc' => 'เน้นลูกค้าจริง รีวิวดี ไว้วางใจได้'],
            ['id' => 'urgency',   'label' => '⚡ ด่วน / จำกัด',   'desc' => 'ของใกล้หมด ราคาพิเศษแค่วันนี้'],
            ['id' => 'story',     'label' => '📖 เล่าเรื่อง',      'desc' => 'เล่าประสบการณ์จริง เชื่อมใจคนดู'],
            ['id' => 'question',  'label' => '❓ คำถาม',           'desc' => 'ถามก่อนให้คนดูรู้สึกว่า "ใช่เลย"'],
            ['id' => 'review',    'label' => '💬 รีวิวตรงๆ',       'desc' => 'พูดตรง ไม่โอเวอร์ น่าเชื่อถือ'],
            ['id' => 'problem',   'label' => '🩺 แก้ปัญหา',        'desc' => 'ระบุ pain point ชัด แล้วให้ทางออก'],
            ['id' => 'exclusive', 'label' => '🔑 Exclusive',       'desc' => 'ของลับ insider tip รู้สึกพิเศษ'],
        ];
    }
}
