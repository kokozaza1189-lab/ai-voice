<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| File and Directory Modes
|--------------------------------------------------------------------------
*/
define('FILE_READ_MODE',  0644);
define('FILE_WRITE_MODE', 0666);
define('DIR_READ_MODE',   0755);
define('DIR_WRITE_MODE',  0755);

/*
|--------------------------------------------------------------------------
| File Stream Modes
|--------------------------------------------------------------------------
*/
define('FOPEN_READ',                            'rb');
define('FOPEN_READ_WRITE',                      'r+b');
define('FOPEN_WRITE_CREATE_DESTRUCTIVE',        'wb');
define('FOPEN_READ_WRITE_CREATE_DESTRUCTIVE',   'w+b');
define('FOPEN_WRITE_CREATE',                    'ab');
define('FOPEN_READ_WRITE_CREATE',               'a+b');
define('FOPEN_WRITE_CREATE_STRICT',             'xb');
define('FOPEN_READ_WRITE_CREATE_STRICT',        'x+b');

/*
|--------------------------------------------------------------------------
| HyperShorts Application Constants
|--------------------------------------------------------------------------
*/
// Full paths — required when Apache does not inherit user PATH on Windows
define('PYTHON_CMD',   '"C:/Users/paisa/AppData/Local/Programs/Python/Python312/python.exe"');
define('FFMPEG_CMD',   '"C:/Users/paisa/AppData/Local/Microsoft/WinGet/Packages/Gyan.FFmpeg_Microsoft.Winget.Source_8wekyb3d8bbwe/ffmpeg-8.1.1-full_build/bin/ffmpeg.exe"');
define('FFPROBE_CMD',  '"C:/Users/paisa/AppData/Local/Microsoft/WinGet/Packages/Gyan.FFmpeg_Microsoft.Winget.Source_8wekyb3d8bbwe/ffmpeg-8.1.1-full_build/bin/ffprobe.exe"');

define('CLAUDE_API_KEY',    '');
define('CLAUDE_MODEL',      'claude-haiku-4-5-20251001');

// OpenAI TTS — set key to enable high-quality multi-voice TTS
// Voices: nova / shimmer / alloy / onyx / fable / echo (all speak Thai natively)
// Pricing: tts-1-hd ~$30/1M chars  |  Leave empty to use free edge-tts
define('OPENAI_API_KEY',    '');

// ElevenLabs — Voice Cloning + Multilingual TTS
// Sign up free at https://elevenlabs.io → Profile → API Keys
// Free tier: 10,000 chars/month, 3 custom voice clones
// eleven_multilingual_v2 supports Thai natively
define('ELEVENLABS_API_KEY', '');

define('MAX_UPLOAD_BYTES',  2 * 1024 * 1024 * 1024); // 2 GB

/*
|--------------------------------------------------------------------------
| Platform Export Dimensions
|--------------------------------------------------------------------------
*/
define('PLATFORMS', serialize(array(
    'tiktok'   => array('w' => 1080, 'h' => 1920, 'label' => 'TikTok'),
    'ytshorts' => array('w' => 1080, 'h' => 1920, 'label' => 'YouTube Shorts'),
    'reels'    => array('w' => 1080, 'h' => 1920, 'label' => 'Instagram Reels'),
    'fbfeed'   => array('w' => 1080, 'h' => 1350, 'label' => 'Facebook Feed'),
    'fbreels'  => array('w' => 1080, 'h' => 1920, 'label' => 'Facebook Reels'),
    'youtube'  => array('w' => 1920, 'h' => 1080, 'label' => 'YouTube'),
    'square'   => array('w' => 1080, 'h' => 1080, 'label' => 'Square'),
)));
