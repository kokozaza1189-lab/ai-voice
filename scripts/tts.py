#!/usr/bin/env python3
"""
HyperShorts TTS — Multi-engine Thai Text-to-Speech
Engines: OpenAI TTS (primary, if API key set) → edge-tts (free fallback)

Each OpenAI voice is a genuinely different speaker:
  nova    — warm, friendly female   (เปรมวดี)
  shimmer — bright, energetic female (มิ้นท์)
  alloy   — neutral, professional    (น่าน)
  onyx    — deep, authoritative male (นิวัตน์)
  fable   — expressive, engaging male (เจมส์)
  echo    — measured, deliberate male (ดร.วิทย์)

Usage:
    python tts.py --text "สวัสดี" --voice "th-TH-PremwadeeNeural"
                  --rate "+0%" --pitch "+0Hz" --output "output.mp3"
                  [--char_id "mint"] [--engine "auto"] [--openai_key "sk-..."]
"""

import asyncio
import argparse
import sys
import os
import json
import re
import ssl

# ── Windows SSL fix ───────────────────────────────────────────────────────────
# edge_tts creates its SSL context at module-import time (communicate.py:47):
#   _SSL_CTX = ssl.create_default_context(cafile=certifi.where())
# On Windows MAMP, certifi's bundle doesn't always include the intermediate CA
# needed for speech.platform.bing.com, causing SSLCertVerificationError.
#
# Fix: after importing edge_tts, replace its _SSL_CTX with one that has
# certificate verification disabled.  This is safe for a CLI script on a
# local dev machine — it only affects this short-lived process.
def _patch_edge_tts_ssl() -> None:
    try:
        import edge_tts.communicate as _comm  # noqa: F401
        no_verify = ssl.create_default_context()
        no_verify.check_hostname = False
        no_verify.verify_mode = ssl.CERT_NONE
        _comm._SSL_CTX = no_verify
    except Exception:
        pass  # edge_tts not installed yet — ImportError handled in generate_edge()

# ─── OpenAI character → voice mapping ────────────────────────────────────────
# char_id (or base voice_id) → OpenAI voice name
OPENAI_VOICE_MAP = {
    # Female characters
    'th-TH-PremwadeeNeural': 'nova',     # เปรมวดี — warm, friendly
    'mint':                  'shimmer',   # มิ้นท์   — bright, energetic, youthful
    'naan':                  'alloy',     # น่าน     — neutral, polished presenter
    # Male characters
    'th-TH-NiwatNeural':     'onyx',     # นิวัตน์  — deep, trustworthy
    'james':                 'fable',    # เจมส์   — expressive, lively
    'doc':                   'echo',     # ดร.วิทย์ — authoritative, measured
}


# ── ASS subtitle style presets ───────────────────────────────────────────────
# ASS colour format: &HAABBGGRR  (alpha, blue, green, red)
# Alignment: 2=bottom-center  5=center  8=top-center
ASS_PRESETS = {
    # White bold + thick black stroke — most viral Thai selling style
    'hormozi': {
        'label':       'Hormozi',
        'font':        'Sarabun',
        'size':        72,
        'bold':        -1,
        'primary':     '&H00FFFFFF',  # white
        'secondary':   '&H0000E5FF',  # yellow (unused in SRT mode)
        'outline':     '&H00000000',  # black
        'back':        '&H00000000',
        'border':      5,
        'shadow':      2,
        'alignment':   2,             # bottom-center
        'margin_v':    120,
    },
    # Standard white bold — clean everyday viral
    'tiktok_bold': {
        'label':       'TikTok Bold',
        'font':        'Sarabun',
        'size':        64,
        'bold':        -1,
        'primary':     '&H00FFFFFF',
        'secondary':   '&H000000FF',
        'outline':     '&H00000000',
        'back':        '&H00000000',
        'border':      4,
        'shadow':      1,
        'alignment':   2,
        'margin_v':    100,
    },
    # Yellow pop — Gen Z / hype / สินค้าพลังงานสูง
    'yellow_pop': {
        'label':       'Yellow Pop',
        'font':        'Sarabun',
        'size':        68,
        'bold':        -1,
        'primary':     '&H0000E5FF',  # yellow #FFE500
        'secondary':   '&H00FFFFFF',
        'outline':     '&H00000000',
        'back':        '&H00000000',
        'border':      4,
        'shadow':      2,
        'alignment':   2,
        'margin_v':    100,
    },
    # White on dark box — readable on any background (CapCut default)
    'box': {
        'label':       'Box',
        'font':        'Sarabun',
        'size':        56,
        'bold':        -1,
        'primary':     '&H00FFFFFF',
        'secondary':   '&H000000FF',
        'outline':     '&H00000000',
        'back':        '&HCC000000',  # 80% opaque black box
        'border':      1,
        'shadow':      0,
        'alignment':   2,
        'margin_v':    100,
        'border_style': 4,           # opaque box background
    },
    # Karaoke highlight — current phrase in yellow, rest white
    'karaoke': {
        'label':       'Karaoke',
        'font':        'Sarabun',
        'size':        64,
        'bold':        -1,
        'primary':     '&H0000E5FF',  # yellow (active word)
        'secondary':   '&H00FFFFFF',  # white (already-spoken)
        'outline':     '&H00000000',
        'back':        '&H00000000',
        'border':      4,
        'shadow':      1,
        'alignment':   2,
        'margin_v':    100,
    },
    # Clean minimal — professional, small, lower-third
    'minimal': {
        'label':       'Minimal',
        'font':        'Sarabun',
        'size':        44,
        'bold':        0,
        'primary':     '&H00FFFFFF',
        'secondary':   '&H00CCCCCC',
        'outline':     '&H00000000',
        'back':        '&H40000000',
        'border':      2,
        'shadow':      1,
        'alignment':   2,
        'margin_v':    80,
    },
}


def _ms_to_ass(ms: int) -> str:
    """Convert milliseconds to ASS timestamp: H:MM:SS.cc"""
    h  = ms // 3_600_000; ms -= h * 3_600_000
    m  = ms // 60_000;    ms -= m * 60_000
    s  = ms // 1_000;     cs  = (ms % 1_000) // 10
    return f"{h}:{m:02d}:{s:02d}.{cs:02d}"


def boundaries_to_ass(events: list, preset: str = 'tiktok_bold',
                      play_res_x: int = 1080, play_res_y: int = 1920) -> str:
    """
    Convert boundary events to ASS format with full style metadata.
    Produces a self-contained .ass file importable by CapCut, Premiere, DaVinci.
    """
    p = ASS_PRESETS.get(preset, ASS_PRESETS['tiktok_bold'])
    bs = p.get('border_style', 1)  # 1=outline, 4=opaque box

    script_info = (
        "[Script Info]\n"
        "ScriptType: v4.00+\n"
        f"PlayResX: {play_res_x}\n"
        f"PlayResY: {play_res_y}\n"
        "ScaledBorderAndShadow: yes\n"
        f"Title: HyperShorts — {p['label']}\n\n"
    )

    styles = (
        "[V4+ Styles]\n"
        "Format: Name, Fontname, Fontsize, PrimaryColour, SecondaryColour, OutlineColour, BackColour, "
        "Bold, Italic, Underline, StrikeOut, ScaleX, ScaleY, Spacing, Angle, BorderStyle, Outline, Shadow, "
        "Alignment, MarginL, MarginR, MarginV, Encoding\n"
        f"Style: Default,{p['font']},{p['size']},"
        f"{p['primary']},{p['secondary']},{p['outline']},{p['back']},"
        f"{p['bold']},0,0,0,100,100,0,0,{bs},{p['border']},{p['shadow']},"
        f"{p['alignment']},60,60,{p['margin_v']},1\n\n"
    )

    # Build cues from boundaries (same logic as SRT)
    srt_content = boundaries_to_srt(events)
    # Re-parse the SRT blocks to get cue timings + text
    cues = []
    for block in srt_content.strip().split('\n\n'):
        lines = block.strip().split('\n')
        if len(lines) < 3:
            continue
        timing = lines[1]
        text   = ' '.join(lines[2:])
        m = re.match(r'(\d+:\d+:\d+,\d+) --> (\d+:\d+:\d+,\d+)', timing)
        if not m:
            continue
        def srt_ts_to_ms(ts):
            h, rest = ts.split(':', 1)
            mm, s_ms = rest.split(':', 1)
            s, ms = s_ms.split(',')
            return int(h)*3600000 + int(mm)*60000 + int(s)*1000 + int(ms)
        cues.append({
            'start': srt_ts_to_ms(m.group(1)),
            'end':   srt_ts_to_ms(m.group(2)),
            'text':  text,
        })

    events_section = (
        "[Events]\n"
        "Format: Layer, Start, End, Style, Name, MarginL, MarginR, MarginV, Effect, Text\n"
    )
    for cue in cues:
        events_section += (
            f"Dialogue: 0,{_ms_to_ass(cue['start'])},{_ms_to_ass(cue['end'])},"
            f"Default,,0,0,0,,{cue['text']}\n"
        )

    return script_info + styles + events_section


def rate_to_speed(rate: str) -> float:
    """Convert edge-tts rate string (e.g. '+15%') to OpenAI speed float (0.5–2.0)."""
    m = re.match(r'^([+-]?)(\d+)%$', rate.strip())
    if not m:
        return 1.0
    sign = -1 if m.group(1) == '-' else 1
    pct  = int(m.group(2))
    return round(max(0.5, min(2.0, 1.0 + sign * pct / 100)), 2)


def generate_openai(text: str, char_id: str, voice_id: str,
                    rate: str, output: str, api_key: str) -> None:
    """Generate TTS using OpenAI TTS API (tts-1-hd model, MP3 output)."""
    try:
        from openai import OpenAI
    except ImportError:
        raise RuntimeError(
            "openai package not installed. Run: pip install openai"
        )

    # Resolve which OpenAI voice to use
    oai_voice = (
        OPENAI_VOICE_MAP.get(char_id)
        or OPENAI_VOICE_MAP.get(voice_id)
        or 'nova'
    )
    speed = rate_to_speed(rate)

    out_dir = os.path.dirname(os.path.abspath(output))
    os.makedirs(out_dir, exist_ok=True)

    client   = OpenAI(api_key=api_key)
    response = client.audio.speech.create(
        model           = "tts-1-hd",   # higher quality (tts-1 for speed)
        voice           = oai_voice,
        input           = text,
        speed           = speed,
        response_format = "mp3",
    )

    # Write audio bytes to file (write_to_file works in openai v1 and v2)
    response.write_to_file(output)

    if not os.path.exists(output) or os.path.getsize(output) == 0:
        raise RuntimeError("OpenAI TTS returned empty audio")

    print(json.dumps({
        "success":    True,
        "engine":     "openai",
        "oai_voice":  oai_voice,
        "speed":      speed,
        "output":     output,
        "size":       os.path.getsize(output),
    }))


def _ms_to_srt(ms: int) -> str:
    """Convert milliseconds to SRT timestamp: HH:MM:SS,mmm"""
    h  = ms // 3_600_000; ms -= h * 3_600_000
    m  = ms // 60_000;    ms -= m * 60_000
    s  = ms // 1_000;     cs  = ms % 1_000
    return f"{h:02d}:{m:02d}:{s:02d},{cs:03d}"


def boundaries_to_srt(events: list, words_per_cue: int = 6, max_cue_ms: int = 3500) -> str:
    """
    Convert edge_tts boundary events to SRT subtitle format.

    Handles two event types (both use 100-nanosecond ticks for offset + duration):
      • WordBoundary    — English/other languages (word-level timing)
      • SentenceBoundary — Thai/CJK (sentence-level timing, then split into lines)

    Thai sentences are split by Thai punctuation or by `max_cue_ms` length
    when a single sentence is very long.

    Returns the complete SRT string (UTF-8).
    """
    TICKS_PER_MS = 10_000

    # Separate by type
    sentences = [e for e in events if e['type'] == 'SentenceBoundary']
    words     = [e for e in events if e['type'] == 'WordBoundary']

    cues = []

    if sentences:
        # ── Thai / sentence-boundary mode ────────────────────────────────────
        # Thai uses spaces as phrase-break markers (not word breaks).
        # Strategy: split each sentence at spaces; group space-separated tokens
        # until the group reaches ~max_chars characters, then emit as one cue.
        # Time is distributed proportionally by character count.
        MAX_CHARS = 22   # max Thai chars per subtitle cue line

        for sent in sentences:
            start_ms  = sent['offset'] // TICKS_PER_MS
            end_ms    = (sent['offset'] + sent['duration']) // TICKS_PER_MS
            full_text = sent.get('text', '').strip()
            if not full_text:
                continue

            duration_ms = end_ms - start_ms
            char_count  = len(full_text)

            # Split at spaces (Thai phrase breaks); never split within a token
            tokens = full_text.split(' ')

            groups = []
            current: list = []
            current_len   = 0

            for tok in tokens:
                tok_len = len(tok)
                if current and (current_len + 1 + tok_len) > MAX_CHARS:
                    groups.append(' '.join(current))
                    current     = [tok]
                    current_len = tok_len
                else:
                    current.append(tok)
                    current_len += tok_len + (1 if current_len else 0)

            if current:
                groups.append(' '.join(current))

            if len(groups) <= 1:
                cues.append({'text': full_text, 'start': start_ms, 'end': end_ms})
            else:
                ms_per_char = duration_ms / max(char_count, 1)
                cursor_ms   = start_ms
                for grp in groups:
                    grp_ms = max(300, int(len(grp) * ms_per_char))
                    cues.append({
                        'text':  grp,
                        'start': cursor_ms,
                        'end':   min(cursor_ms + grp_ms, end_ms),
                    })
                    cursor_ms += grp_ms
                # Ensure last cue ends exactly at sentence end
                if cues:
                    cues[-1]['end'] = end_ms

    elif words:
        # ── Word-boundary mode (English, etc.) ───────────────────────────────
        bucket = []
        start  = None

        for w in words:
            w_start = w['offset'] // TICKS_PER_MS
            w_end   = (w['offset'] + w['duration']) // TICKS_PER_MS
            text    = w.get('text', '').strip()
            if not text:
                continue
            if start is None:
                start = w_start
            bucket.append({'text': text, 'end': w_end})

            if len(bucket) >= words_per_cue or (w_end - start) >= max_cue_ms:
                cues.append({'text': ' '.join(b['text'] for b in bucket),
                             'start': start, 'end': bucket[-1]['end']})
                bucket = []
                start  = None

        if bucket:
            cues.append({'text': ' '.join(b['text'] for b in bucket),
                         'start': start, 'end': bucket[-1]['end']})

    # ── Assemble SRT ─────────────────────────────────────────────────────────
    lines = []
    for i, cue in enumerate(cues, 1):
        lines += [str(i),
                  f"{_ms_to_srt(cue['start'])} --> {_ms_to_srt(cue['end'])}",
                  cue['text'],
                  '']
    return '\n'.join(lines)


async def generate_edge(text: str, voice: str, rate: str,
                        pitch: str, volume: str, output: str,
                        srt_output: str = '', ass_output: str = '',
                        sub_preset: str = 'tiktok_bold') -> None:
    """Generate TTS using edge-tts (free, 2 Thai voices with prosody offsets).
    Prosody axes: pitch (Hz), rate (%), volume (%) — the three available levers.

    When srt_output / ass_output are set, streams the response to capture
    boundary events and writes companion subtitle files alongside the audio.
    """
    try:
        import edge_tts
    except ImportError:
        print(json.dumps({
            "error": "edge-tts is not installed.",
            "fix":   "Run: pip install edge-tts",
        }))
        sys.exit(1)

    # Patch edge_tts SSL context — must run after edge_tts is imported
    _patch_edge_tts_ssl()

    out_dir = os.path.dirname(os.path.abspath(output))
    os.makedirs(out_dir, exist_ok=True)

    communicate = edge_tts.Communicate(text, voice, rate=rate, pitch=pitch, volume=volume)

    try:
        need_stream = bool(srt_output or ass_output)
        if need_stream:
            # Stream mode — capture audio chunks AND all boundary events
            # Thai: SentenceBoundary  |  Other: WordBoundary
            events = []
            chunks = []
            async for chunk in communicate.stream():
                if chunk['type'] == 'audio':
                    chunks.append(chunk['data'])
                elif chunk['type'] in ('WordBoundary', 'SentenceBoundary'):
                    events.append(chunk)

            with open(output, 'wb') as f:
                f.write(b''.join(chunks))

            if events:
                # ── Write .srt ──────────────────────────────────────────────
                if srt_output:
                    srt_dir = os.path.dirname(os.path.abspath(srt_output))
                    os.makedirs(srt_dir, exist_ok=True)
                    with open(srt_output, 'w', encoding='utf-8') as f:
                        f.write(boundaries_to_srt(events))

                # ── Write .ass (styled) ─────────────────────────────────────
                if ass_output:
                    ass_dir = os.path.dirname(os.path.abspath(ass_output))
                    os.makedirs(ass_dir, exist_ok=True)
                    with open(ass_output, 'w', encoding='utf-8') as f:
                        f.write(boundaries_to_ass(events, preset=sub_preset))
        else:
            await communicate.save(output)

    except Exception as e:
        print(json.dumps({"error": str(e), "voice": voice}))
        sys.exit(1)

    if not os.path.exists(output) or os.path.getsize(output) == 0:
        print(json.dumps({"error": "edge-tts produced empty output file"}))
        sys.exit(1)

    def _written(path):
        return bool(path and os.path.exists(path) and os.path.getsize(path) > 0)

    print(json.dumps({
        "success":    True,
        "engine":     "edge-tts",
        "voice":      voice,
        "rate":       rate,
        "pitch":      pitch,
        "volume":     volume,
        "output":     output,
        "size":       os.path.getsize(output),
        "srt_output": srt_output if _written(srt_output) else None,
        "srt_size":   os.path.getsize(srt_output) if _written(srt_output) else 0,
        "ass_output": ass_output if _written(ass_output) else None,
        "ass_size":   os.path.getsize(ass_output) if _written(ass_output) else 0,
    }))


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description="HyperShorts TTS wrapper")
    parser.add_argument("--text",       required=True,
                        help="Thai text to synthesize")
    parser.add_argument("--voice",      default="th-TH-PremwadeeNeural",
                        help="Base voice ID (used for edge-tts + OpenAI fallback key)")
    parser.add_argument("--char_id",    default="",
                        help="Character preset ID: mint, naan, james, doc (for OpenAI voice selection)")
    parser.add_argument("--rate",       default="+0%",
                        help="Speech rate: +10%, -5%")
    parser.add_argument("--pitch",      default="+0Hz",
                        help="Pitch offset (edge-tts only): +10Hz, -5Hz")
    parser.add_argument("--volume",     default="+0%",
                        help="Volume offset (edge-tts only): +15%, -8%")
    parser.add_argument("--output",     required=True,
                        help="Output .mp3 file path")
    parser.add_argument("--srt_output",  default="",
                        help="Optional: output .srt subtitle file path (edge-tts only)")
    parser.add_argument("--ass_output",  default="",
                        help="Optional: output .ass styled subtitle file path (edge-tts only)")
    parser.add_argument("--sub_preset",  default="tiktok_bold",
                        help=f"ASS style preset: {', '.join(ASS_PRESETS.keys())}")
    parser.add_argument("--engine",      default="auto",
                        help="TTS engine: auto | openai | edge")
    parser.add_argument("--openai_key",  default="",
                        help="OpenAI API key (overrides env OPENAI_API_KEY)")
    args = parser.parse_args()

    # Normalise rate
    if not re.match(r'^[+-]\d{1,3}%$', args.rate):
        args.rate = ('+' + args.rate) if re.match(r'^\d+%$', args.rate) else '+0%'

    # Normalise pitch
    if not re.match(r'^[+-]\d{1,3}Hz$', args.pitch):
        args.pitch = '+0Hz'

    # Resolve API key: CLI arg → env var
    openai_key = args.openai_key or os.environ.get('OPENAI_API_KEY', '')

    # Decide engine
    want_openai = (
        args.engine == 'openai'
        or (args.engine == 'auto' and bool(openai_key))
    )

    if want_openai and openai_key:
        try:
            generate_openai(
                args.text, args.char_id, args.voice,
                args.rate, args.output, openai_key
            )
        except Exception as exc:
            # Graceful fallback to edge-tts
            sys.stderr.write(json.dumps({
                "warning": f"OpenAI TTS failed ({exc}), falling back to edge-tts"
            }) + "\n")
            asyncio.run(generate_edge(
                args.text, args.voice, args.rate, args.pitch, args.volume,
                args.output, args.srt_output, args.ass_output, args.sub_preset
            ))
    else:
        asyncio.run(generate_edge(
            args.text, args.voice, args.rate, args.pitch, args.volume,
            args.output, args.srt_output, args.ass_output, args.sub_preset
        ))
