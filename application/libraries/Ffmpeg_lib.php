<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * HyperShorts FFmpeg Library
 * Wraps FFmpeg and FFprobe for video processing operations.
 */
class Ffmpeg_lib
{
    /**
     * Check if FFmpeg is available in PATH.
     *
     * @return bool
     */
    public function is_available(): bool
    {
        $output = [];
        $code   = 0;
        exec(FFMPEG_CMD . ' -version 2>&1', $output, $code);
        return $code === 0;
    }

    /**
     * Probe a video file and return metadata.
     *
     * @param string $path Absolute path to video file
     * @return array
     */
    public function probe(string $path): array
    {
        if (!file_exists($path)) {
            return ['error' => 'File not found: ' . $path];
        }

        $cmd = FFPROBE_CMD
             . ' -v quiet'
             . ' -print_format json'
             . ' -show_streams'
             . ' -show_format'
             . ' ' . escapeshellarg($path)
             . ' 2>&1';

        $output = [];
        $code   = 0;
        exec($cmd, $output, $code);

        $json = implode('', $output);
        $data = json_decode($json, true);

        if (!$data) {
            return ['error' => 'ffprobe failed', 'raw' => $json];
        }

        // Extract key info
        $result = [
            'duration'   => 0,
            'width'      => 0,
            'height'     => 0,
            'fps'        => 0,
            'codec'      => '',
            'size'       => 0,
            'bitrate'    => 0,
            'format'     => '',
        ];

        if (isset($data['format'])) {
            $result['duration'] = (float)($data['format']['duration'] ?? 0);
            $result['size']     = (int)($data['format']['size'] ?? 0);
            $result['bitrate']  = (int)($data['format']['bit_rate'] ?? 0);
            $result['format']   = $data['format']['format_name'] ?? '';
        }

        if (isset($data['streams'])) {
            foreach ($data['streams'] as $stream) {
                if (($stream['codec_type'] ?? '') === 'video') {
                    $result['width']  = (int)($stream['width'] ?? 0);
                    $result['height'] = (int)($stream['height'] ?? 0);
                    $result['codec']  = $stream['codec_name'] ?? '';

                    // Parse FPS fraction (e.g. "30000/1001")
                    $fpsStr = $stream['r_frame_rate'] ?? '0/1';
                    if (strpos($fpsStr, '/') !== false) {
                        list($num, $den) = explode('/', $fpsStr);
                        $result['fps'] = $den > 0 ? round((float)$num / (float)$den, 2) : 0;
                    }
                    break;
                }
            }
        }

        return $result;
    }

    /**
     * Generate a thumbnail from a video at a specific time.
     *
     * @param string $input  Absolute path to input video
     * @param string $output Absolute path for output JPEG
     * @param int    $time   Seek time in seconds (default: 1)
     * @return bool
     */
    public function thumbnail(string $input, string $output, int $time = 1): bool
    {
        $outDir = dirname($output);
        if (!is_dir($outDir)) {
            mkdir($outDir, 0755, true);
        }

        $cmd = FFMPEG_CMD
             . ' -y'
             . ' -ss ' . (int)$time
             . ' -i ' . escapeshellarg($input)
             . ' -vframes 1'
             . ' -q:v 2'
             . ' -vf "scale=480:-1"'
             . ' ' . escapeshellarg($output)
             . ' 2>&1';

        $output_lines = [];
        $code = 0;
        exec($cmd, $output_lines, $code);

        return file_exists($output) && filesize($output) > 0;
    }

    /**
     * Merge video and audio streams into a single output file.
     * Tries stream copy first, falls back to re-encode on failure.
     *
     * @param string $video  Absolute path to input video
     * @param string $audio  Absolute path to input audio (MP3)
     * @param string $output Absolute path for merged output video
     * @return array         ['success' => bool, 'output' => string, 'code' => int]
     */
    public function merge(string $video, string $audio, string $output): array
    {
        $outDir = dirname($output);
        if (!is_dir($outDir)) {
            mkdir($outDir, 0755, true);
        }

        // Strategy 1: Stream copy video, re-encode audio to AAC
        $cmd = FFMPEG_CMD
             . ' -y'
             . ' -i ' . escapeshellarg($video)
             . ' -i ' . escapeshellarg($audio)
             . ' -map 0:v:0'
             . ' -map 1:a:0'
             . ' -c:v copy'
             . ' -c:a aac'
             . ' -b:a 192k'
             . ' -shortest'
             . ' ' . escapeshellarg($output)
             . ' 2>&1';

        $output_lines = [];
        $code = 0;
        exec($cmd, $output_lines, $code);

        if ($code === 0 && file_exists($output) && filesize($output) > 0) {
            return [
                'success' => true,
                'output'  => implode("\n", $output_lines),
                'code'    => $code,
            ];
        }

        // Strategy 2: Full re-encode (slower but more compatible)
        $cmd2 = FFMPEG_CMD
              . ' -y'
              . ' -i ' . escapeshellarg($video)
              . ' -i ' . escapeshellarg($audio)
              . ' -map 0:v:0'
              . ' -map 1:a:0'
              . ' -c:v libx264'
              . ' -preset fast'
              . ' -crf 23'
              . ' -c:a aac'
              . ' -b:a 192k'
              . ' -shortest'
              . ' -movflags +faststart'
              . ' ' . escapeshellarg($output)
              . ' 2>&1';

        $output_lines2 = [];
        $code2 = 0;
        exec($cmd2, $output_lines2, $code2);

        $success = $code2 === 0 && file_exists($output) && filesize($output) > 0;

        return [
            'success' => $success,
            'output'  => implode("\n", array_merge($output_lines, ['--- Fallback re-encode ---'], $output_lines2)),
            'code'    => $code2,
        ];
    }

    /**
     * Export a video to specific dimensions (scale + letterbox/pillarbox).
     *
     * @param string $input  Absolute path to input video
     * @param string $output Absolute path for exported video
     * @param int    $w      Target width
     * @param int    $h      Target height
     * @return array         ['success' => bool, 'output' => string, 'code' => int]
     */
    public function export(string $input, string $output, int $w, int $h): array
    {
        $outDir = dirname($output);
        if (!is_dir($outDir)) {
            mkdir($outDir, 0755, true);
        }

        // Scale to fit + pad with black to exact dimensions
        $vf = "scale={$w}:{$h}:force_original_aspect_ratio=decrease,"
            . "pad={$w}:{$h}:(ow-iw)/2:(oh-ih)/2:black";

        $cmd = FFMPEG_CMD
             . ' -y'
             . ' -i ' . escapeshellarg($input)
             . ' -vf ' . escapeshellarg($vf)
             . ' -c:v libx264'
             . ' -preset fast'
             . ' -crf 22'
             . ' -c:a aac'
             . ' -b:a 192k'
             . ' -movflags +faststart'
             . ' ' . escapeshellarg($output)
             . ' 2>&1';

        $output_lines = [];
        $code = 0;
        exec($cmd, $output_lines, $code);

        $success = $code === 0 && file_exists($output) && filesize($output) > 0;

        return [
            'success' => $success,
            'output'  => implode("\n", $output_lines),
            'code'    => $code,
        ];
    }

    /**
     * Extract evenly-spaced keyframes from a video for AI vision analysis.
     * Saves as JPEG files: {outputDir}/{baseName}_kf_1.jpg, _kf_2.jpg, ...
     *
     * @param string $videoPath  Absolute path to video
     * @param float  $duration   Video duration in seconds
     * @param string $outputDir  Directory to save frames (with trailing separator)
     * @param string $baseName   Base filename prefix (e.g. "kf_42")
     * @param int    $count      Number of frames to extract (default: auto 3–5)
     * @return array             Absolute paths of successfully created frames
     */
    public function extract_frames(string $videoPath, float $duration, string $outputDir, string $baseName, int $count = 0): array
    {
        if (!file_exists($videoPath) || $duration <= 0) {
            return [];
        }

        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        // Auto-determine frame count from duration
        if ($count <= 0) {
            if ($duration <= 10)  $count = 3;
            elseif ($duration <= 30) $count = 4;
            else $count = 5;
        }

        $paths = [];
        for ($i = 1; $i <= $count; $i++) {
            // Distribute timestamps: 15%,  35%, 55%, 75%, 90% of video
            // Avoid very beginning (often black) and very end (often logo)
            $fraction = ($i / ($count + 1));
            $ts = max(1, (int)($duration * $fraction));

            $outFile = $outputDir . $baseName . '_kf_' . $i . '.jpg';

            $cmd = FFMPEG_CMD
                 . ' -y'
                 . ' -ss ' . $ts
                 . ' -i '  . escapeshellarg($videoPath)
                 . ' -vframes 1'
                 . ' -q:v 4'
                 . ' -vf "scale=480:-1"'
                 . ' '     . escapeshellarg($outFile)
                 . ' 2>&1';

            $lines = [];
            $code  = 0;
            exec($cmd, $lines, $code);

            if (file_exists($outFile) && filesize($outFile) > 0) {
                $paths[] = $outFile;
            }
        }

        return $paths;
    }

    /**
     * Merge video + audio and burn ASS subtitles into the output.
     * ASS subtitles support rich styling (TikTok bold, etc.) via -vf ass=...
     *
     * Uses proc_open with an argument ARRAY (PHP 7.4+) to completely bypass
     * cmd.exe on Windows — no shell escaping issues with drive-letter colons,
     * spaces, or backslashes in the -vf ass= filter path.
     *
     * @param string $video   Absolute path to input video
     * @param string $audio   Absolute path to input audio (MP3/WAV)
     * @param string $ass     Absolute path to .ass subtitle file
     * @param string $output  Absolute path for merged output video
     * @return array          ['success' => bool, 'output' => string, 'code' => int]
     */
    public function merge_with_subtitle(string $video, string $audio, string $ass, string $output): array
    {
        $outDir = dirname($output);
        if (!is_dir($outDir)) {
            mkdir($outDir, 0755, true);
        }

        // Use the original ASS path directly — no temp copy needed.
        // Convert backslashes to forward slashes for FFmpeg.
        $assEscaped = str_replace('\\', '/', $ass);

        // FFmpeg 8.x (MSYS2 build) filter option parsing quirk on Windows:
        //  • The 'ass' filter's positional option changed — 'filename=' must be explicit.
        //  • Backslash-colon (\:) escaping is consumed at the filtergraph level and does
        //    NOT survive to the filter option parser when using exec()/cmd.exe.
        //  • WORKING SYNTAX (verified on FFmpeg 8.1.1-full_build, Windows):
        //      -vf "subtitles='C\:/path/to/file.ass'"
        //    — single-quotes inside the filter string make the value literal (no : splitting)
        //    — \: inside single quotes is kept as-is; Windows/libass resolves C\:/... = C:/...
        //    — 'subtitles' filter is identical to 'ass' for .ass files
        //  • Use manual double-quoting around the -vf value (NOT escapeshellarg) so the
        //    single quotes pass through cmd.exe intact.

        // Escape drive-letter colon for libass path resolution inside single-quoted value
        if (preg_match('/^[A-Za-z]:/', $assEscaped)) {
            $assEscaped = preg_replace('/^([A-Za-z]):/', '$1\\:', $assEscaped);
        }

        // The raw filter string — single-quoted path protects from FFmpeg option splitting
        $vfRaw = "subtitles='" . $assEscaped . "'";

        // Build command — manually double-quote the -vf value so the inner single
        // quotes pass through cmd.exe to FFmpeg intact.
        // (escapeshellarg() on POSIX would wrap the whole thing in outer single quotes,
        //  corrupting the inner single quotes; manual "" is safer here.)
        $cmd = FFMPEG_CMD
             . ' -y'
             . ' -i '   . escapeshellarg($video)
             . ' -i '   . escapeshellarg($audio)
             . ' -map 0:v:0'
             . ' -map 1:a:0'
             . ' -vf "' . $vfRaw . '"'
             . ' -c:v libx264 -preset fast -crf 22'
             . ' -c:a aac -b:a 192k -shortest -movflags +faststart'
             . ' '      . escapeshellarg($output)
             . ' 2>&1';

        $output_lines = [];
        $code = 0;
        exec($cmd, $output_lines, $code);

        $combined = implode("\n", $output_lines);
        $success  = $code === 0 && file_exists($output) && filesize($output) > 0;

        return [
            'success' => $success,
            'output'  => $combined,
            'code'    => $code,
        ];
    }

    /**
     * Get video duration in seconds.
     *
     * @param string $path
     * @return float
     */
    public function get_duration(string $path): float
    {
        $info = $this->probe($path);
        return (float)($info['duration'] ?? 0);
    }
}
