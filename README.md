# ⚡ HyperShorts — Thai AI Video SaaS Platform

> **Status: DEMO / Phase 1**

---

## 📋 3-Phase Roadmap

| Phase | ชื่อ | สถานะ |
|-------|------|-------|
| **Phase 1** | Foundation & Auth (Multi-tenant) | ✅ **DEMO สร้างแล้ว** |
| **Phase 2** | AI Pipeline (OmniVoice TTS + WhisperX) | ⏳ รอ |
| **Phase 3** | Video Render & Export (Remotion + FFmpeg) | ⏳ รอ |

---

## 🏗️ Phase 1 — สิ่งที่สร้างไว้ (DEMO)

```
ai-voice/
├── database/
│   └── schema.sql          ← MySQL tables (tenants, users, projects, ...)
├── backend/                ← NestJS API (port 3001)
│   └── src/
│       ├── auth/           ← Login, Register, JWT
│       ├── tenants/        ← Tenant management
│       └── users/          ← User management
├── frontend/               ← Next.js (port 3000)
│   └── src/app/
│       ├── page.tsx        ← Landing page
│       ├── (auth)/login/   ← หน้า Login
│       ├── (auth)/register/← หน้า Register
│       └── dashboard/      ← Dashboard (mock data)
├── storage/
│   ├── audio/              ← ไฟล์เสียง OmniVoice (Phase 2)
│   ├── videos/             ← ไฟล์วิดีโอ (Phase 3)
│   ├── subtitles/          ← ไฟล์ subtitle (Phase 2)
│   └── voices/             ← Voice cloning samples (Phase 2)
└── install.ps1             ← Setup script
```

## 🚀 Quick Start

### Prerequisites
- [Node.js LTS](https://nodejs.org)
- [Python 3.11](https://python.org)
- MAMP (MySQL running)

### Setup
```powershell
# 1. Import database
# เปิด phpMyAdmin → ai-voice → Import → database/schema.sql

# 2. Install & run
.\install.ps1

# 3. Start servers
cd backend  && npm run start:dev   # API: http://localhost:3001
cd frontend && npm run dev          # UI:  http://localhost:3000
```

### Demo Login
```
URL:      http://localhost:3000/login
Workspace: demo
Email:    admin@demo.com
Password: demo1234
```

---

## 🗄️ Database Schema (Multi-tenant)

```
tenants          ← บริษัท/องค์กร (1 row = 1 tenant)
  └── users      ← ผู้ใช้ในแต่ละ tenant
  └── projects   ← วิดีโอโปรเจกต์
      └── scripts      ← AI script content
      └── video_jobs   ← render queue
  └── voice_profiles   ← Voice cloning
plans            ← free / starter / pro / enterprise
audit_logs       ← บันทึกทุก action
```

---

## 🔌 API Endpoints (Phase 1)

```
POST /api/v1/auth/login      ← เข้าสู่ระบบ
POST /api/v1/auth/register   ← สมัครสมาชิก (สร้าง tenant ใหม่)
GET  /api/v1/auth/me         ← ข้อมูล user ปัจจุบัน 🔒
GET  /api/v1/tenants/me      ← ข้อมูล tenant + usage 🔒
GET  /api/v1/users           ← รายชื่อผู้ใช้ใน tenant 🔒
```
🔒 = ต้องใช้ JWT token

---

## ⚙️ Tech Stack

| Layer | Technology |
|-------|-----------|
| Frontend | Next.js 14 + Tailwind CSS |
| Backend | NestJS + TypeORM |
| Database | MySQL (MAMP) |
| Auth | JWT + Passport |
| TTS | OmniVoice (Phase 2) |
| Subtitle | WhisperX (Phase 2) |
| Render | Remotion (Phase 3) |
| Encode | FFmpeg (Phase 3) |
| Queue | BullMQ + Redis (Phase 2) |
