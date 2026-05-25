<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * HyperShorts TTS Library
 * Wraps the edge-tts Python script for Thai text-to-speech generation.
 *
 * Voice characters are presets built on 2 underlying Microsoft voices:
 *   - th-TH-PremwadeeNeural  (female base)
 *   - th-TH-NiwatNeural      (male base)
 *
 * Character differentiation uses pitch (+Hz) and rate adjustments.
 * Note: th-TH-AcharaNeural was removed from Microsoft Edge TTS (2026).
 */
class TTS
{
    /**
     * Get available Thai voice characters (presets).
     * Each preset maps to a real edge-tts voice + pitch + rate_hint.
     *
     * @return array
     */
    public function get_voices(): array
    {
        return [
            // ───── Female characters ─────────────────────────────────────────
            // OpenAI: nova  │  edge-tts: pitch +0Hz  rate +0%   vol +0%
            [
                'id'          => 'th-TH-PremwadeeNeural',
                'name'        => 'เปรมวดี',
                'role'        => 'แม่ค้าออนไลน์',
                'gender'      => 'หญิง',
                'age'         => '25-30',
                'tone'        => 'สดใส เป็นมิตร พูดชัดเจน',
                'pitch'       => '+0Hz',
                'rate_hint'   => '+0%',
                'volume'      => '+0%',
                'openai_voice'=> 'nova',
                'sample'      => 'สวัสดีค่ะ วันนี้มีสินค้าดีมาแนะนำนะคะ คุณภาพเยี่ยม ราคาคุ้มมากเลยค่ะ',
                'badge'       => '⭐ แนะนำ',
            ],
            // OpenAI: shimmer  │  edge-tts: pitch +30Hz  rate +25%  vol +15%
            [
                'id'          => 'th-TH-PremwadeeNeural',
                'char_id'     => 'mint',
                'name'        => 'มิ้นท์',
                'role'        => 'เด็กสาว Gen Z',
                'gender'      => 'หญิง',
                'age'         => '16-20',
                'tone'        => 'ร่าเริง กระฉับกระเฉง พูดเร็ว เสียงสูงและดัง',
                'pitch'       => '+30Hz',
                'rate_hint'   => '+25%',
                'volume'      => '+20%',
                'openai_voice'=> 'shimmer',
                'sample'      => 'โอ้โห! ดีมากกกเลย ใครยังไม่มีต้องรีบสั่งเลยนะ บอกเลยว่าปังมาก',
                'badge'       => '🔥 Gen Z',
            ],
            // OpenAI: alloy  │  edge-tts: pitch -15Hz  rate -10%  vol -5%
            [
                'id'          => 'th-TH-PremwadeeNeural',
                'char_id'     => 'naan',
                'name'        => 'น่าน',
                'role'        => 'พิธีกรรายการ',
                'gender'      => 'หญิง',
                'age'         => '30-40',
                'tone'        => 'มั่นใจ เป็นมืออาชีพ น้ำเสียงพิธีกร ช้าและชัด',
                'pitch'       => '-15Hz',
                'rate_hint'   => '-10%',
                'volume'      => '-5%',
                'openai_voice'=> 'alloy',
                'sample'      => 'สวัสดีค่ะ วันนี้เราจะมาแนะนำสินค้าคุณภาพที่น่าสนใจมากๆ ค่ะ',
                'badge'       => '🎙️ พิธีกร',
            ],

            // ───── Male characters ────────────────────────────────────────────
            // OpenAI: onyx  │  edge-tts: pitch +0Hz   rate +0%   vol +0%
            [
                'id'          => 'th-TH-NiwatNeural',
                'name'        => 'นิวัตน์',
                'role'        => 'นักขายมืออาชีพ',
                'gender'      => 'ชาย',
                'age'         => '30-40',
                'tone'        => 'น่าเชื่อถือ มืออาชีพ มั่นคง เสียงทุ้ม',
                'pitch'       => '+0Hz',
                'rate_hint'   => '+0%',
                'volume'      => '+0%',
                'openai_voice'=> 'onyx',
                'sample'      => 'สวัสดีครับ ผมมีสินค้าดีๆ มาแนะนำครับ คุณภาพสูง ราคาคุ้มค่า',
                'badge'       => '💼 มืออาชีพ',
            ],
            // OpenAI: fable  │  edge-tts: pitch +25Hz  rate +22%  vol +15%
            [
                'id'          => 'th-TH-NiwatNeural',
                'char_id'     => 'james',
                'name'        => 'เจมส์',
                'role'        => 'หนุ่มขายของออนไลน์',
                'gender'      => 'ชาย',
                'age'         => '18-25',
                'tone'        => 'กระตือรือร้น สนุกสนาน พูดเร็ว เสียงสดใสและดัง',
                'pitch'       => '+25Hz',
                'rate_hint'   => '+22%',
                'volume'      => '+15%',
                'openai_voice'=> 'fable',
                'sample'      => 'เฮ้ยดีมากเลยนะ ใครกำลังหาของแบบนี้อยู่ บอกเลยว่าต้องลองครับ',
                'badge'       => '⚡ Gen Y',
            ],
            // OpenAI: echo  │  edge-tts: pitch -25Hz  rate -15%  vol -8%
            [
                'id'          => 'th-TH-NiwatNeural',
                'char_id'     => 'doc',
                'name'        => 'ดร.วิทย์',
                'role'        => 'ผู้เชี่ยวชาญ/ที่ปรึกษา',
                'gender'      => 'ชาย',
                'age'         => '40-50',
                'tone'        => 'น้ำเสียงหนักแน่น ช้า ชัดถ้อยชัดคำ เสียงต่ำลึก',
                'pitch'       => '-25Hz',
                'rate_hint'   => '-15%',
                'volume'      => '-8%',
                'openai_voice'=> 'echo',
                'sample'      => 'จากประสบการณ์มากกว่ายี่สิบปีครับ ผมขอแนะนำสินค้านี้ด้วยความมั่นใจ',
                'badge'       => '🔬 ผู้เชี่ยวชาญ',
            ],
        ];
    }

    /**
     * Get a voice preset by its effective key (id + char_id combo).
     * char_id is optional — if omitted, returns the first matching voice_id.
     *
     * @param string $voice_id  e.g. 'th-TH-PremwadeeNeural'
     * @param string $char_id   e.g. 'mint' (optional)
     * @return array|null
     */
    public function get_voice_preset(string $voice_id, string $char_id = ''): ?array
    {
        foreach ($this->get_voices() as $v) {
            if ($v['id'] !== $voice_id) continue;
            if ($char_id === '' && empty($v['char_id'])) return $v;
            if ($char_id !== '' && ($v['char_id'] ?? '') === $char_id) return $v;
        }
        // Fallback: first voice with matching id
        foreach ($this->get_voices() as $v) {
            if ($v['id'] === $voice_id) return $v;
        }
        return null;
    }

    /**
     * Generate TTS audio from text.
     *
     * Uses OpenAI TTS (tts-1-hd) when OPENAI_API_KEY is configured — 6 genuinely
     * distinct voices (nova/shimmer/alloy/onyx/fable/echo), all speak Thai natively.
     * Falls back to edge-tts (free) when no OpenAI key is set.
     *
     * @param string $text        Thai text to synthesize
     * @param string $voice       Base voice ID (e.g. 'th-TH-PremwadeeNeural')
     * @param string $rate        Speech rate (e.g. '+0%', '+10%', '-5%')
     * @param string $pitch       Pitch offset for edge-tts (e.g. '+0Hz', '+15Hz')
     * @param string $outputPath  Absolute path for the output .mp3 file
     * @param string $char_id     Character preset ID (e.g. 'mint', 'doc') — drives OpenAI voice selection
     * @param string $srtPath     Optional: absolute path for the output .srt subtitle file
     * @return array              ['success' => bool, 'output' => string, 'code' => int, 'srt_written' => bool]
     */
    public function generate(string $text, string $voice, string $rate, string $pitch, string $outputPath, string $char_id = '', string $srtPath = '', string $assPath = '', string $subPreset = 'tiktok_bold'): array
    {
        $script = FCPATH . 'scripts' . DIRECTORY_SEPARATOR . 'tts.py';

        if (!file_exists($script)) {
            return [
                'success' => false,
                'output'  => 'TTS script not found: ' . $script,
                'code'    => -1,
            ];
        }

        // Ensure output directory exists
        $outDir = dirname($outputPath);
        if (!is_dir($outDir)) {
            mkdir($outDir, 0755, true);
        }

        // Normalise rate and pitch
        $rate  = $this->normalize_rate($rate);
        $pitch = $this->normalize_pitch($pitch);

        // Resolve volume from character preset (third edge-tts dimension after pitch + rate)
        $volume = '+0%';
        $preset = $this->get_voice_preset($voice, $char_id);
        if ($preset && !empty($preset['volume'])) {
            $volume = $this->normalize_volume($preset['volume']);
        }

        // ── Use proc_open() with an ARRAY of arguments ────────────────────────
        // On Windows, exec() passes through cmd.exe which mangles special chars:
        //   % in "+15%" gets consumed as an env-variable prefix → edge-tts
        //   receives "+15 " (no %) and throws "Invalid rate/volume" errors.
        // proc_open() with an array bypasses cmd.exe entirely — PHP passes each
        // element as a raw argument directly to CreateProcess (Windows) or execv
        // (Unix), so %, !, ^, spaces inside values are always safe.
        //
        // Strip surrounding quotes from the constant (they were needed for exec
        // string mode but must be absent for array mode).
        $pythonExe = trim(PYTHON_CMD, '"');

        // NOTE: rate/pitch/volume can be negative (e.g. "-10%", "-25Hz").
        // When passed as TWO separate argv elements ['--rate', '-10%'], Python's
        // argparse mistakes "-10%" for a new flag (starts with "-").
        // Using "--rate=-10%" as ONE element fixes this — argparse splits at "="
        // and never misreads the value as an option name.
        $argv = [
            $pythonExe,
            $script,
            '--text',              $text,
            '--voice',             $voice,
            '--char_id',           $char_id,
            '--rate='   . $rate,
            '--pitch='  . $pitch,
            '--volume=' . $volume,
            '--output',            $outputPath,
        ];

        // SRT subtitle generation (edge-tts only; OpenAI has no word boundary data)
        if ($srtPath !== '') {
            $srtDir = dirname($srtPath);
            if (!is_dir($srtDir)) {
                mkdir($srtDir, 0755, true);
            }
            $argv[] = '--srt_output';
            $argv[] = $srtPath;
        }

        // ASS styled subtitle generation
        if ($assPath !== '') {
            $assDir = dirname($assPath);
            if (!is_dir($assDir)) {
                mkdir($assDir, 0755, true);
            }
            $argv[] = '--ass_output';
            $argv[] = $assPath;
            $argv[] = '--sub_preset';
            $argv[] = $subPreset;
        }

        // OpenAI TTS: pass key + engine flag when configured
        if (defined('OPENAI_API_KEY') && OPENAI_API_KEY !== '') {
            $argv[] = '--engine=auto';
            $argv[] = '--openai_key=' . OPENAI_API_KEY;
        }

        $descriptors = [
            0 => ['pipe', 'r'],  // stdin  (not used — closed immediately)
            1 => ['pipe', 'w'],  // stdout (JSON result line)
            2 => ['pipe', 'w'],  // stderr (warnings / fallback messages)
        ];

        $process = proc_open($argv, $descriptors, $pipes);

        if (!is_resource($process)) {
            return [
                'success' => false,
                'output'  => 'Failed to start TTS process',
                'code'    => -1,
            ];
        }

        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $code = proc_close($process);

        $outputStr = trim($stdout . ($stderr ? "\nSTDERR: " . $stderr : ''));
        $success   = file_exists($outputPath) && filesize($outputPath) > 0;

        // Parse JSON result line from Python
        $parsed = json_decode(trim($stdout), true);
        if (is_array($parsed) && isset($parsed['error'])) {
            return [
                'success'     => false,
                'output'      => $parsed['error'],
                'code'        => $code,
                'srt_written' => false,
            ];
        }

        $srtWritten = $srtPath !== '' && file_exists($srtPath) && filesize($srtPath) > 0;
        $assWritten = $assPath !== '' && file_exists($assPath) && filesize($assPath) > 0;

        return [
            'success'     => $success,
            'output'      => $outputStr,
            'code'        => $code,
            'output_path' => $outputPath,
            'srt_written' => $srtWritten,
            'srt_path'    => $srtWritten ? $srtPath : null,
            'ass_written' => $assWritten,
            'ass_path'    => $assWritten ? $assPath : null,
        ];
    }

    /**
     * Validate and normalize speech rate string.
     *
     * @param string $rate
     * @return string
     */
    public function normalize_rate(string $rate): string
    {
        $rate = trim($rate);
        if (preg_match('/^[+-]\d{1,3}%$/', $rate)) return $rate;
        if (preg_match('/^\d{1,3}%$/', $rate))     return '+' . $rate;
        return '+0%';
    }

    /**
     * Validate and normalize pitch string.
     *
     * @param string $pitch
     * @return string
     */
    public function normalize_pitch(string $pitch): string
    {
        $pitch = trim($pitch);
        if (preg_match('/^[+-]\d{1,3}Hz$/', $pitch)) return $pitch;
        return '+0Hz';
    }

    /**
     * Validate and normalize volume string.
     *
     * @param string $volume e.g. '+15%', '-8%', '+0%'
     * @return string
     */
    public function normalize_volume(string $volume): string
    {
        $volume = trim($volume);
        if (preg_match('/^[+-]\d{1,3}%$/', $volume)) return $volume;
        if (preg_match('/^\d{1,3}%$/', $volume))     return '+' . $volume;
        return '+0%';
    }
}
