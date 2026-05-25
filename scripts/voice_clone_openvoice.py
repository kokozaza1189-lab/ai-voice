#!/usr/bin/env python3
"""
HyperShorts — Voice Clone with OpenVoice v2 (FREE, local)
==========================================================
แนวทาง: edge-tts สร้างเสียงไทย → OpenVoice v2 ใส่สีเสียงของลูกค้า

Actions:
  create   — validate + pre-extract speaker embedding จาก sample
  generate — edge-tts Thai TTS → OpenVoice tone transfer
  delete   — ลบไฟล์ sample + embedding
  list     — empty (records อยู่ใน DB)

Usage:
  python voice_clone_openvoice.py --action create  --sample /path/sample.wav --name "ชื่อเสียง"
  python voice_clone_openvoice.py --action generate --sample /path/sample.wav --text "ข้อความ" --output /path/out.wav [--voice th-TH-PremwadeeNeural]
  python voice_clone_openvoice.py --action delete   --sample /path/sample.wav
"""

import argparse, sys, json, os, ssl, asyncio, tempfile, shutil, subprocess, hashlib

# ── SSL + requests patch ───────────────────────────────────────────────────
os.environ["CURL_CA_BUNDLE"]                  = ""
os.environ["REQUESTS_CA_BUNDLE"]              = ""
os.environ["HF_HUB_DISABLE_SSL_VERIFICATION"] = "1"
os.environ["COQUI_TOS_AGREED"]                = "1"

def _patch_ssl():
    try:
        ctx = ssl.create_default_context()
        ctx.check_hostname = False
        ctx.verify_mode    = ssl.CERT_NONE
        ssl._create_default_https_context = lambda *a, **kw: ctx
        ssl.create_default_context        = lambda *a, **kw: ctx
    except Exception:
        pass
    try:
        import requests
        requests.packages.urllib3.disable_warnings()
        # Patch Session.send (for most libraries)
        _orig_sess = requests.Session.send
        def _no_verify_sess(self, req, **kw):
            kw["verify"] = False
            return _orig_sess(self, req, **kw)
        requests.Session.send = _no_verify_sess
        # Patch HTTPAdapter.send (for huggingface_hub which bypasses Session.send)
        from requests.adapters import HTTPAdapter
        _orig_adapter = HTTPAdapter.send
        def _no_verify_adapter(self, request, **kw):
            kw["verify"] = False
            return _orig_adapter(self, request, **kw)
        HTTPAdapter.send = _no_verify_adapter
    except Exception:
        pass

def _patch_wavmark():
    """Pre-load WavMark from local cache to avoid HuggingFace SSL issues."""
    try:
        import wavmark
        import torch
        _wavmark_cache = os.path.join(
            os.path.expanduser("~"), ".cache", "wavmark",
            "step59000_snr39.99_pesq4.35_BERP_none0.30_mean1.81_std1.81.model.pkl"
        )
        if os.path.exists(_wavmark_cache):
            def _local_load(path="default"):
                from wavmark.models.my_model import Model
                model = Model(16000, num_bit=32, n_fft=1000, hop_length=400, num_layers=8)
                checkpoint = torch.load(_wavmark_cache, map_location=torch.device("cpu"), weights_only=False)
                model.load_state_dict(checkpoint, strict=True)
                model.eval()
                return model
            wavmark.load_model = _local_load
    except Exception:
        pass

_patch_ssl()
_patch_wavmark()

# ── ffmpeg path for pydub ──────────────────────────────────────────────────
_FFMPEG_PATH = r"C:/Users/paisa/AppData/Local/Microsoft/WinGet/Packages/Gyan.FFmpeg_Microsoft.Winget.Source_8wekyb3d8bbwe/ffmpeg-8.1.1-full_build/bin/ffmpeg.exe"
try:
    from pydub import AudioSegment as _AS
    import pydub.utils as _pydub_utils
    _pydub_utils.get_encoder_name = lambda: _FFMPEG_PATH
    _AS.converter = _FFMPEG_PATH
except Exception:
    pass

# ── Output helpers ─────────────────────────────────────────────────────────
def ok(data: dict):
    print(json.dumps({"success": True, **data}), flush=True)
    sys.exit(0)

def fail(msg: str):
    print(json.dumps({"success": False, "error": msg}), flush=True)
    sys.exit(1)

# ── ffmpeg path ────────────────────────────────────────────────────────────
FFMPEG = os.environ.get(
    "FFMPEG_CMD",
    r"C:/Users/paisa/AppData/Local/Microsoft/WinGet/Packages/Gyan.FFmpeg_Microsoft.Winget.Source_8wekyb3d8bbwe/ffmpeg-8.1.1-full_build/bin/ffmpeg.exe"
).strip('"')

# ── Convert audio to WAV 22050Hz mono ─────────────────────────────────────
def to_wav(src: str, dst: str = None) -> str:
    if dst is None:
        dst = os.path.splitext(src)[0] + "_22k.wav"
    try:
        result = subprocess.run(
            [FFMPEG, "-y", "-i", src, "-ar", "22050", "-ac", "1", "-sample_fmt", "s16", dst],
            capture_output=True, timeout=60
        )
        if result.returncode == 0 and os.path.exists(dst):
            return dst
    except Exception:
        pass
    return src  # fallback to original

# ── OpenVoice v2 loader (lazy) ─────────────────────────────────────────────
_converter = None
_ckpt_dir  = None

def _find_ckpt():
    """ค้นหา OpenVoice v2 checkpoint"""
    candidates = [
        os.path.join(os.path.expanduser("~"), ".cache", "openvoice", "checkpoints_v2", "converter"),
        os.path.join(os.path.dirname(__file__), "openvoice_ckpt", "converter"),
        r"C:\Users\paisa\.cache\openvoice\checkpoints_v2\converter",
    ]
    for p in candidates:
        if os.path.exists(os.path.join(p, "config.json")):
            return p
    return None

def _download_ckpt():
    """Download OpenVoice v2 checkpoint จาก HuggingFace (myshell-ai/OpenVoiceV2)"""
    import urllib.request
    cache_dir = os.path.join(os.path.expanduser("~"), ".cache", "openvoice")
    ckpt_dir  = os.path.join(cache_dir, "checkpoints_v2", "converter")
    os.makedirs(ckpt_dir, exist_ok=True)

    ctx = ssl.create_default_context()
    ctx.check_hostname = False
    ctx.verify_mode    = ssl.CERT_NONE
    opener = urllib.request.build_opener(urllib.request.HTTPSHandler(context=ctx))

    base = "https://huggingface.co/myshell-ai/OpenVoiceV2/resolve/main/converter"
    for fname in ["config.json", "checkpoint.pth"]:
        dst = os.path.join(ckpt_dir, fname)
        if os.path.exists(dst) and os.path.getsize(dst) > 100:
            continue
        print(f"Downloading OpenVoice v2 {fname}...", file=sys.stderr, flush=True)
        with opener.open(f"{base}/{fname}") as resp, open(dst, "wb") as f:
            while True:
                chunk = resp.read(65536)
                if not chunk: break
                f.write(chunk)

    if not os.path.exists(os.path.join(ckpt_dir, "config.json")):
        fail(f"checkpoint ไม่พบใน {ckpt_dir} หลัง download")
    return ckpt_dir

def get_converter():
    global _converter, _ckpt_dir
    if _converter is not None:
        return _converter, _ckpt_dir

    # Add cloned repo to path if package not installed
    _repo_paths = [
        r"C:\temp\openvoice",
        os.path.join(os.path.dirname(__file__), "..", "openvoice_repo"),
    ]
    try:
        from openvoice.api import ToneColorConverter
    except ImportError:
        import sys
        for _p in _repo_paths:
            if os.path.isdir(os.path.join(_p, "openvoice")) and _p not in sys.path:
                sys.path.insert(0, _p)
        try:
            from openvoice.api import ToneColorConverter
        except ImportError:
            fail("OpenVoice ไม่พบ กรุณา clone: git clone https://github.com/myshell-ai/OpenVoice.git C:/temp/openvoice")

    ckpt_dir = _find_ckpt()
    if not ckpt_dir:
        try:
            ckpt_dir = _download_ckpt()
        except Exception as e:
            fail(f"Download OpenVoice checkpoint ล้มเหลว: {e}")

    try:
        conv = ToneColorConverter(os.path.join(ckpt_dir, "config.json"), device="cpu")
        conv.load_ckpt(os.path.join(ckpt_dir, "checkpoint.pth"))
    except Exception as e:
        fail(f"โหลด OpenVoice converter ล้มเหลว: {e}")

    _converter = conv
    _ckpt_dir  = ckpt_dir
    return conv, ckpt_dir

# ── edge-tts async generate ────────────────────────────────────────────────
async def _edge_tts_generate(text: str, voice: str, output: str):
    import edge_tts
    communicate = edge_tts.Communicate(text=text, voice=voice)
    await communicate.save(output)

def edge_tts_generate(text: str, voice: str, output: str):
    asyncio.run(_edge_tts_generate(text, voice, output))

# ── Actions ────────────────────────────────────────────────────────────────

def action_create(args):
    sample = args.sample
    if not sample or not os.path.exists(sample):
        fail("ไม่พบไฟล์ตัวอย่างเสียง: " + str(sample))
    if os.path.getsize(sample) < 10_000:
        fail("ไฟล์เสียงสั้นเกินไป (ต้องการอย่างน้อย 3 วินาที)")

    # Pre-extract speaker embedding และเก็บไว้ข้าง sample
    se_path = sample + ".pt"
    if not os.path.exists(se_path):
        try:
            conv, _ = get_converter()
            from openvoice import se_extractor
            sample_wav = to_wav(sample)
            se, _ = se_extractor.get_se(sample_wav, conv, vad=True)
            import torch
            torch.save(se, se_path)
        except Exception as e:
            # Non-fatal — will re-extract on generate
            print(f"Warning: pre-extract SE failed: {e}", file=sys.stderr)

    ok({
        "voice_id":    "openvoice:" + os.path.basename(sample),
        "name":        args.name or os.path.basename(sample),
        "provider":    "openvoice_v2",
        "sample_path": sample,
        "file_size":   os.path.getsize(sample),
        "status":      "ready",
        "note":        "OpenVoice v2 — edge-tts Thai + tone transfer",
    })


def action_generate(args):
    text    = args.text
    sample  = args.sample
    output  = args.output
    voice   = args.voice or "th-TH-PremwadeeNeural"
    preview = getattr(args, 'preview', False)

    if not text:
        fail("กรุณาระบุ --text")
    if not sample or not os.path.exists(sample):
        fail("ไม่พบไฟล์ตัวอย่างเสียง: " + str(sample))
    if not output:
        fail("กรุณาระบุ --output")

    # ── PREVIEW MODE: ข้าม OpenVoice, ใช้ edge-tts ตรงๆ (เร็ว 2-3 วิ) ─────────
    if preview:
        tmp_dir = tempfile.mkdtemp()
        src_mp3 = os.path.join(tmp_dir, "source.mp3")
        try:
            edge_tts_generate(text, voice, src_mp3)
            # output อาจเป็น .wav หรือ .mp3 — ถ้าเป็น .wav ต้อง convert
            if output.lower().endswith(".wav"):
                src_wav = os.path.join(tmp_dir, "source.wav")
                src_wav = to_wav(src_mp3, src_wav)
                shutil.copy2(src_wav, output)
            else:
                shutil.copy2(src_mp3, output)
        except Exception as e:
            shutil.rmtree(tmp_dir, ignore_errors=True)
            fail(f"edge-tts (preview) ล้มเหลว: {e}")
        finally:
            shutil.rmtree(tmp_dir, ignore_errors=True)

        if not os.path.exists(output) or os.path.getsize(output) < 1000:
            fail("ไฟล์ preview output ไม่ถูกสร้าง")

        ok({"output": output, "file_size": os.path.getsize(output),
            "text_len": len(text), "preview": True, "mode": "edge_tts_only"})

    # ── FULL GENERATE: edge-tts → OpenVoice tone transfer ────────────────────
    # 1) Generate Thai speech via edge-tts
    tmp_dir  = tempfile.mkdtemp()
    src_mp3  = os.path.join(tmp_dir, "source.mp3")
    src_wav  = os.path.join(tmp_dir, "source.wav")

    try:
        edge_tts_generate(text, voice, src_mp3)
        src_wav = to_wav(src_mp3, src_wav)
    except Exception as e:
        shutil.rmtree(tmp_dir, ignore_errors=True)
        fail(f"edge-tts ล้มเหลว: {e}")

    # 2) Load OpenVoice converter + extract embeddings
    try:
        conv, _ = get_converter()
        from openvoice import se_extractor
        import torch

        # Fix random seed from text hash → same text always gives same output
        _seed = int(hashlib.md5(text.encode('utf-8')).hexdigest(), 16) % (2 ** 32)
        torch.manual_seed(_seed)

        # Source embedding (from edge-tts audio)
        # vad=True: strip silence before extracting → better quality embedding
        src_se, _ = se_extractor.get_se(src_wav, conv, vad=True)

        # Target embedding (from user sample) — cached as .pt for consistency
        se_path    = sample + ".pt"
        sample_wav = to_wav(sample)
        if os.path.exists(se_path):
            tgt_se = torch.load(se_path, map_location="cpu", weights_only=False)
        else:
            tgt_se, _ = se_extractor.get_se(sample_wav, conv, vad=True)
            torch.save(tgt_se, se_path)

    except Exception as e:
        shutil.rmtree(tmp_dir, ignore_errors=True)
        fail(f"extract speaker embedding ล้มเหลว: {e}")

    # 3) Tone color conversion
    # tau=0.3 (default) — controls noise variance. Fixed seed above ensures consistency.
    try:
        out_wav = os.path.join(tmp_dir, "output.wav")
        conv.convert(
            audio_src_path = src_wav,
            src_se         = src_se,
            tgt_se         = tgt_se,
            output_path    = out_wav,
            tau            = 0.3,
        )
        shutil.copy2(out_wav, output)
    except Exception as e:
        shutil.rmtree(tmp_dir, ignore_errors=True)
        fail(f"tone conversion ล้มเหลว: {e}")
    finally:
        shutil.rmtree(tmp_dir, ignore_errors=True)

    if not os.path.exists(output) or os.path.getsize(output) < 1000:
        fail("ไฟล์ output ไม่ถูกสร้าง")

    ok({"output": output, "file_size": os.path.getsize(output), "text_len": len(text)})


def action_delete(args):
    sample = args.sample
    for p in [sample, (sample or "") + ".pt", (sample or "") + "_22k.wav"]:
        if p and os.path.exists(p):
            try: os.remove(p)
            except: pass
    ok({"deleted": sample or ""})


def action_list(args):
    ok({"voices": []})


# ── Main ───────────────────────────────────────────────────────────────────
if __name__ == "__main__":
    parser = argparse.ArgumentParser(description="HyperShorts Voice Clone (OpenVoice v2 + edge-tts)")
    parser.add_argument("--action",  required=True, choices=["create","generate","delete","list"])
    parser.add_argument("--name",    default="")
    parser.add_argument("--sample",  default="")
    parser.add_argument("--text",    default="")
    parser.add_argument("--output",  default="")
    parser.add_argument("--voice",   default="th-TH-PremwadeeNeural", help="edge-tts voice for base speech")
    parser.add_argument("--preview", action="store_true", help="Preview mode: skip OpenVoice, use edge-tts only (fast)")
    args = parser.parse_args()

    {"create": action_create, "generate": action_generate,
     "delete": action_delete, "list": action_list}[args.action](args)
