#!/usr/bin/env python3
"""
HyperShorts Voice Clone — ElevenLabs per-user voice management.

Actions:
  create   — upload sample → get ElevenLabs voice_id
  generate — TTS with cloned voice (eleven_multilingual_v2)
  delete   — remove voice from ElevenLabs
  list     — list all voices in this API key's account

Usage:
  python voice_clone.py --action create  --name "ชื่อ" --sample /path.mp3 --api_key sk-...
  python voice_clone.py --action generate --voice_id abc123 --text "สวัสดี" --output out.mp3 --api_key sk-...
  python voice_clone.py --action delete  --voice_id abc123 --api_key sk-...
  python voice_clone.py --action list    --api_key sk-...
"""

import argparse
import json
import os
import sys

# ─── SSL fix (same as tts.py) ─────────────────────────────────────────────────
import ssl
try:
    import certifi as _certifi
    _cafile = _certifi.where()
    _orig_ssl = ssl.create_default_context
    def _patched_ssl(*a, **kw):
        if not a and 'cafile' not in kw:
            kw['cafile'] = _cafile
        return _orig_ssl(*a, **kw)
    ssl.create_default_context = _patched_ssl
except ImportError:
    _orig_ssl = ssl.create_default_context
    def _patched_ssl(*a, **kw):
        ctx = _orig_ssl(*a, **kw)
        ctx.check_hostname = False
        ctx.verify_mode = ssl.CERT_NONE
        return ctx
    ssl.create_default_context = _patched_ssl


def _client(api_key: str):
    """Return an ElevenLabs client."""
    try:
        from elevenlabs.client import ElevenLabs
    except ImportError:
        _fail('elevenlabs not installed. Run: pip install elevenlabs')
    return ElevenLabs(api_key=api_key)


def _fail(msg: str, code: int = 1) -> None:
    print(json.dumps({'success': False, 'error': msg}))
    sys.exit(code)


def _ok(data: dict) -> None:
    print(json.dumps({'success': True, **data}))


# ─── Actions ──────────────────────────────────────────────────────────────────

def action_create(name: str, sample_path: str, api_key: str,
                  description: str = '') -> None:
    """
    Upload a voice sample to ElevenLabs Instant Voice Clone.
    Returns voice_id on success.

    Recommended sample: 30 s – 5 min of clean speech, 44 kHz, no background music.
    """
    if not os.path.exists(sample_path):
        _fail(f'Sample file not found: {sample_path}')

    client = _client(api_key)
    try:
        with open(sample_path, 'rb') as f:
            voice = client.voices.ivc_create(
                name=name,
                description=description or f'HyperShorts voice clone: {name}',
                files=[f],
            )
        _ok({
            'voice_id':    voice.voice_id,
            'name':        voice.name,
            'description': voice.description or '',
        })
    except Exception as e:
        _fail(f'ElevenLabs clone failed: {e}')


def action_generate(voice_id: str, text: str, output: str,
                    api_key: str, stability: float = 0.5,
                    similarity: float = 0.75) -> None:
    """
    Generate TTS using a cloned voice.
    Model: eleven_multilingual_v2 (supports Thai + 28 other languages).
    """
    if not voice_id:
        _fail('voice_id is required')
    if not text:
        _fail('text is required')

    client = _client(api_key)

    out_dir = os.path.dirname(os.path.abspath(output))
    os.makedirs(out_dir, exist_ok=True)

    try:
        from elevenlabs import save, VoiceSettings
        audio = client.text_to_speech.convert(
            voice_id=voice_id,
            text=text,
            model_id='eleven_multilingual_v2',
            voice_settings=VoiceSettings(
                stability=stability,
                similarity_boost=similarity,
                style=0.0,
                use_speaker_boost=True,
            ),
            output_format='mp3_44100_128',
        )
        save(audio, output)

        if not os.path.exists(output) or os.path.getsize(output) == 0:
            _fail('Generated audio file is empty')

        _ok({
            'output': output,
            'size':   os.path.getsize(output),
            'engine': 'elevenlabs_clone',
            'model':  'eleven_multilingual_v2',
        })
    except Exception as e:
        _fail(f'TTS generation failed: {e}')


def action_delete(voice_id: str, api_key: str) -> None:
    """Delete a cloned voice from ElevenLabs."""
    if not voice_id:
        _fail('voice_id is required')
    client = _client(api_key)
    try:
        client.voices.delete(voice_id)
        _ok({'voice_id': voice_id, 'deleted': True})
    except Exception as e:
        _fail(f'Delete failed: {e}')


def action_list(api_key: str) -> None:
    """List all voices available on this ElevenLabs account."""
    client = _client(api_key)
    try:
        resp   = client.voices.get_all()
        voices = []
        for v in resp.voices:
            voices.append({
                'voice_id':  v.voice_id,
                'name':      v.name,
                'category':  getattr(v, 'category', 'cloned'),
                'labels':    dict(v.labels) if v.labels else {},
            })
        _ok({'voices': voices, 'count': len(voices)})
    except Exception as e:
        _fail(f'List failed: {e}')


# ─── CLI ──────────────────────────────────────────────────────────────────────

if __name__ == '__main__':
    parser = argparse.ArgumentParser(description='HyperShorts Voice Clone (ElevenLabs)')
    parser.add_argument('--action',     required=True,
                        choices=['create', 'generate', 'delete', 'list'])
    parser.add_argument('--api_key',    required=True,
                        help='ElevenLabs API key')
    parser.add_argument('--name',       default='',
                        help='Voice name (create action)')
    parser.add_argument('--description', default='',
                        help='Voice description (create action)')
    parser.add_argument('--sample',     default='',
                        help='Path to voice sample audio file (create action)')
    parser.add_argument('--voice_id',   default='',
                        help='ElevenLabs voice ID (generate / delete actions)')
    parser.add_argument('--text',       default='',
                        help='Text to synthesize (generate action)')
    parser.add_argument('--output',     default='',
                        help='Output audio file path (generate action)')
    parser.add_argument('--stability',  type=float, default=0.5,
                        help='Voice stability 0.0–1.0 (default 0.5)')
    parser.add_argument('--similarity', type=float, default=0.75,
                        help='Similarity boost 0.0–1.0 (default 0.75)')
    args = parser.parse_args()

    if args.action == 'create':
        if not args.name or not args.sample:
            _fail('--name and --sample are required for create action')
        action_create(args.name, args.sample, args.api_key, args.description)

    elif args.action == 'generate':
        if not args.voice_id or not args.text or not args.output:
            _fail('--voice_id, --text, --output are required for generate action')
        action_generate(args.voice_id, args.text, args.output, args.api_key,
                        args.stability, args.similarity)

    elif args.action == 'delete':
        if not args.voice_id:
            _fail('--voice_id is required for delete action')
        action_delete(args.voice_id, args.api_key)

    elif args.action == 'list':
        action_list(args.api_key)
