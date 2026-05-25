# ============================================================
#  HyperShorts — OmniVoice TTS Server (DEMO / Phase 2)
#  FastAPI mock server — รัน: uvicorn main:app --port 8001
# ============================================================

from fastapi import FastAPI, HTTPException
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import FileResponse
from pydantic import BaseModel
import time, os, uuid, json

app = FastAPI(title="OmniVoice TTS Server (DEMO)", version="0.1.0")

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_methods=["*"],
    allow_headers=["*"],
)

STORAGE_AUDIO = "../storage/audio"
os.makedirs(STORAGE_AUDIO, exist_ok=True)

# ── Models ────────────────────────────────────────────────
class TTSRequest(BaseModel):
    text: str                          # สคริปต์ภาษาไทย
    voice_id: str = "saowanee"        # voice profile id
    language: str = "th"
    speed: float = 1.0                # 0.5 - 2.0
    tenant_id: str = ""
    project_id: str = ""

class CloneVoiceRequest(BaseModel):
    name: str
    sample_path: str                   # path ไฟล์ตัวอย่างเสียง
    tenant_id: str

# ── Voice Profiles (DEMO) ─────────────────────────────────
VOICES = {
    "saowanee": {"name": "สาวหวาน", "gender": "female", "lang": "th", "style": "friendly"},
    "num-man":  {"name": "หนุ่มมั่น", "gender": "male",   "lang": "th", "style": "confident"},
    "narrator": {"name": "ผู้บรรยาย", "gender": "neutral","lang": "th", "style": "neutral"},
}

# ── Routes ───────────────────────────────────────────────

@app.get("/")
def root():
    return {"service": "OmniVoice TTS (DEMO)", "status": "running", "version": "0.1.0"}

@app.get("/health")
def health():
    return {"status": "ok", "gpu": "Intel UHD (CPU mode)", "model": "OmniVoice-DEMO"}

@app.get("/voices")
def list_voices():
    """รายการ voice profiles ที่มีอยู่"""
    return {"voices": VOICES, "total": len(VOICES)}

@app.post("/tts/generate")
def generate_tts(req: TTSRequest):
    """
    DEMO: สร้างไฟล์เสียงจากข้อความ
    Production: จะเรียก OmniVoice model จริง
    """
    if not req.text.strip():
        raise HTTPException(400, "text cannot be empty")
    if req.voice_id not in VOICES:
        raise HTTPException(400, f"voice_id '{req.voice_id}' not found")

    # DEMO: สร้าง metadata แทนไฟล์เสียงจริง
    job_id   = str(uuid.uuid4())[:8]
    filename = f"{req.project_id or 'demo'}_{job_id}.wav"
    filepath = os.path.join(STORAGE_AUDIO, filename)

    # DEMO: simulate processing time
    char_count = len(req.text)
    est_duration = round(char_count * 0.08, 1)   # ~0.08s per char

    # DEMO: สร้างไฟล์ dummy (production จะเป็น wav จริง)
    with open(filepath, "w") as f:
        f.write(f"DEMO_AUDIO:{req.text[:50]}")

    return {
        "success": True,
        "job_id":  job_id,
        "audio": {
            "filename":     filename,
            "path":         filepath,
            "url":          f"/audio/{filename}",
            "duration_sec": est_duration,
            "size_kb":      round(est_duration * 16),   # ~16KB/s (mock)
            "format":       "wav",
            "sample_rate":  22050,
        },
        "voice":  VOICES[req.voice_id],
        "text":   req.text,
        "chars":  char_count,
        "note":   "DEMO MODE — production จะใช้ OmniVoice model จริง"
    }

@app.post("/tts/estimate")
def estimate_tts(req: TTSRequest):
    """ประมาณเวลาและขนาดไฟล์ก่อนสร้างจริง"""
    chars    = len(req.text.strip())
    duration = round(chars * 0.08, 1)
    return {
        "chars":        chars,
        "est_duration": duration,
        "est_size_kb":  round(duration * 16),
        "est_wait_sec": round(duration * 0.3),   # เร็วกว่า realtime 3x (CPU)
    }

@app.post("/voice/clone")
def clone_voice(req: CloneVoiceRequest):
    """
    DEMO: โคลนเสียงจากไฟล์ตัวอย่าง
    Production: จะใช้ OmniVoice zero-shot cloning
    """
    clone_id = f"clone_{str(uuid.uuid4())[:8]}"
    return {
        "success":  True,
        "voice_id": clone_id,
        "name":     req.name,
        "status":   "ready",
        "note":     "DEMO MODE — production ใช้ OmniVoice cloning จริง"
    }

@app.get("/audio/{filename}")
def get_audio(filename: str):
    """เรียกไฟล์เสียง"""
    path = os.path.join(STORAGE_AUDIO, filename)
    if not os.path.exists(path):
        raise HTTPException(404, "Audio file not found")
    return FileResponse(path, media_type="audio/wav")
