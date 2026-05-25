#!/usr/bin/env python3
"""
HyperShorts — Voice Clone with Coqui XTTS v2 (FREE, local)
============================================================
Zero-shot voice cloning: ไม่ต้อง train — ส่ง sample WAV มาเลย

Actions:
  create   — validate sample + return metadata (ไม่มี API call)
  generate — synthesize text using sample as speaker reference
  delete   — remove sample file (no-op ถ้าไฟล์ไม่มี)
  list     — always returns empty (records are in DB, not here)

Usage:
  python voice_clone_xtts.py --action create   --sample /path/to/sample.wav --name "ชื่อเสียง"
  python voice_clone_xtts.py --action generate --sample /path/to/sample.wav --text "ข้อความ" --output /path/to/out.wav
  python voice_clone_xtts.py --action delete   --sample /path/to/sample.wav
"""

import argparse, sys, json, os, ssl, tempfile

# ── SSL patch — disable verification for HuggingFace + edge-tts on Windows ─
import os as _os
_os.environ["CURL_CA_BUNDLE"]     = ""
_os.environ["REQUESTS_CA_BUNDLE"] = ""
_os.environ["HF_HUB_DISABLE_SSL_VERIFICATION"] = "1"

def _patch_ssl():
    try:
        import ssl as _ssl
        ctx = _ssl.create_default_context()
        ctx.check_hostname = False
        ctx.verify_mode    = _ssl.CERT_NONE
        _ssl._create_default_https_context = lambda *a, **kw: ctx
        _ssl.create_default_context       = lambda *a, **kw: ctx
    except Exception:
        pass
    # patch requests session if already imported
    try:
        import requests
        requests.packages.urllib3.disable_warnings()
        _orig_send = requests.Session.send
        def _send_no_verify(self, request, **kwargs):
            kwargs["verify"] = False
            return _orig_send(self, request, **kwargs)
        requests.Session.send = _send_no_verify
    except Exception:
        pass

_patch_ssl()

# ── Output helpers ─────────────────────────────────────────────────────────
def ok(data: dict):
    print(json.dumps({"success": True, **data}))
    sys.exit(0)

def fail(msg: str):
    print(json.dumps({"success": False, "error": msg}))
    sys.exit(1)

# ── XTTS model (lazy load) ─────────────────────────────────────────────────
_tts = None

def get_tts():
    global _tts
    if _tts is None:
        try:
            # Accept CPML license automatically (non-commercial use)
            os.environ["COQUI_TOS_AGREED"] = "1"
            from TTS.api import TTS as CoquiTTS
            # xtts_v2 รองรับภาษาไทย — โหลดครั้งแรก ~5s (cached หลังจากนั้น)
            _tts = CoquiTTS("tts_models/multilingual/multi-dataset/xtts_v2")
        except ImportError:
            fail("Coqui TTS ยังไม่ได้ติดตั้ง กรุณารัน: pip install coqui-tts")
        except Exception as e:
            fail(f"โหลด XTTS model ล้มเหลว: {e}")
    return _tts

# ── Audio conversion helpers ───────────────────────────────────────────────
def convert_to_wav_22k(src: str) -> str:
    """
    XTTS ต้องการ WAV 22050Hz mono
    ถ้า input ไม่ใช่ WAV หรือ sample rate ผิด ให้ convert ด้วย ffmpeg
    """
    ffmpeg = os.environ.get("FFMPEG_CMD", "ffmpeg").strip('"')

    # ตรวจว่าเป็น WAV 22050 Hz อยู่แล้วหรือเปล่า
    try:
        import wave
        with wave.open(src, "rb") as wf:
            if wf.getframerate() == 22050 and wf.getnchannels() == 1:
                return src   # ไม่ต้อง convert
    except Exception:
        pass  # ไม่ใช่ WAV — ต้อง convert

    tmp = src + "_22k.wav"
    ret = os.system(f'"{ffmpeg}" -y -i "{src}" -ar 22050 -ac 1 -sample_fmt s16 "{tmp}" >NUL 2>&1')
    if ret != 0 or not os.path.exists(tmp):
        return src   # fallback — ลองส่งตรงๆ
    return tmp

# ── Actions ────────────────────────────────────────────────────────────────

def action_create(args):
    """
    Validate the sample file and return metadata.
    XTTS เป็น zero-shot ไม่ต้อง train — แค่เก็บ sample path ไว้ใน DB
    """
    sample = args.sample
    if not sample or not os.path.exists(sample):
        fail("ไม่พบไฟล์ตัวอย่างเสียง: " + str(sample))

    size = os.path.getsize(sample)
    if size < 10_000:   # < 10KB ถือว่าสั้นเกินไป
        fail("ไฟล์เสียงสั้นเกินไป (ต้องการอย่างน้อย ~3 วินาที)")

    # ลอง preload model เพื่อตรวจว่า TTS พร้อม (optional — ใช้เวลา)
    # get_tts()  # uncomment ถ้าต้องการ pre-warm

    ok({
        "voice_id":    "xtts:" + os.path.basename(sample),
        "name":        args.name or os.path.basename(sample),
        "provider":    "xtts_v2",
        "sample_path": sample,
        "file_size":   size,
        "status":      "ready",
        "note":        "XTTS v2 zero-shot clone — ไม่ต้อง train",
    })


def action_generate(args):
    """
    สร้างเสียงจาก text โดยใช้ sample เป็น speaker reference
    """
    text   = args.text
    sample = args.sample
    output = args.output

    if not text:
        fail("กรุณาระบุ --text")
    if not sample or not os.path.exists(sample):
        fail("ไม่พบไฟล์ตัวอย่างเสียง: " + str(sample))
    if not output:
        fail("กรุณาระบุ --output")

    # Convert sample to WAV 22050 Hz ถ้าจำเป็น
    sample_wav = convert_to_wav_22k(sample)

    tts = get_tts()
    try:
        tts.tts_to_file(
            text           = text,
            speaker_wav    = sample_wav,
            language       = "th",
            file_path      = output,
        )
    except Exception as e:
        fail(f"XTTS generate ล้มเหลว: {e}")

    if not os.path.exists(output) or os.path.getsize(output) < 1000:
        fail("ไฟล์เสียง output ไม่ถูกสร้าง หรือมีขนาดผิดปกติ")

    ok({
        "output":    output,
        "file_size": os.path.getsize(output),
        "text_len":  len(text),
    })


def action_delete(args):
    """
    ลบไฟล์ตัวอย่างเสียง (sample) — DB record ถูกลบโดย PHP
    """
    sample = args.sample
    if sample and os.path.exists(sample):
        try:
            os.remove(sample)
        except Exception as e:
            fail(f"ลบไฟล์ล้มเหลว: {e}")
    ok({"deleted": sample or ""})


def action_list(args):
    """Records อยู่ใน DB ไม่ใช่ที่นี่"""
    ok({"voices": []})


# ── Main ───────────────────────────────────────────────────────────────────
if __name__ == "__main__":
    parser = argparse.ArgumentParser(description="HyperShorts Voice Clone (XTTS v2)")
    parser.add_argument("--action",  required=True, choices=["create","generate","delete","list"])
    parser.add_argument("--name",    default="")
    parser.add_argument("--sample",  default="", help="Path to speaker sample WAV/MP3")
    parser.add_argument("--text",    default="", help="Text to synthesize (generate)")
    parser.add_argument("--output",  default="", help="Output WAV path (generate)")
    args = parser.parse_args()

    dispatch = {
        "create":   action_create,
        "generate": action_generate,
        "delete":   action_delete,
        "list":     action_list,
    }
    dispatch[args.action](args)
