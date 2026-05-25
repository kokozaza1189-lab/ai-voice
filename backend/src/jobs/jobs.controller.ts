// ── Jobs Controller (DEMO Phase 2) ───────────────────────
import { Controller, Get, Param, UseGuards } from '@nestjs/common';
import { JwtAuthGuard } from '../common/guards/jwt-auth.guard';

@Controller('jobs')
@UseGuards(JwtAuthGuard)
export class JobsController {

  // GET /api/v1/jobs/:id  — poll job progress
  @Get(':id')
  getJob(@Param('id') id: string) {
    // DEMO: สุ่ม progress
    const progress = Math.floor(Math.random() * 100);
    const step = progress < 30 ? 'tts'
               : progress < 60 ? 'subtitle'
               : progress < 85 ? 'render'
               : progress < 100 ? 'encode'
               : 'done';
    return {
      id,
      status:   step === 'done' ? 'done' : 'processing',
      progress,
      step,
      steps: [
        { name:'tts',      label:'สร้างเสียง (OmniVoice)',  pct: Math.min(100, progress * 3.3) },
        { name:'subtitle', label:'ถอดเสียง (WhisperX)',     pct: Math.max(0, Math.min(100, (progress-30) * 3.3)) },
        { name:'render',   label:'Render วิดีโอ (Remotion)',pct: Math.max(0, Math.min(100, (progress-60) * 4)) },
        { name:'encode',   label:'Encode (FFmpeg)',          pct: Math.max(0, Math.min(100, (progress-85) * 6.7)) },
      ],
      queue: { position: 0, waiting: 2 },
      note: 'DEMO — production ใช้ BullMQ + Redis จริง',
    };
  }

  // GET /api/v1/jobs  — queue overview
  @Get()
  listJobs() {
    return {
      queue: { waiting: 2, active: 1, completed: 47, failed: 1 },
      workers: 1,
      note: 'DEMO — production ใช้ BullMQ + Redis'
    };
  }
}
