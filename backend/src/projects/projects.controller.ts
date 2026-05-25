// ── Projects Controller (DEMO Phase 2) ───────────────────
import { Controller, Get, Post, Body, Param, UseGuards, Request } from '@nestjs/common';
import { JwtAuthGuard } from '../common/guards/jwt-auth.guard';

class CreateProjectDto {
  title:      string;
  script:     string;
  voice_id:   string;
  language:   string = 'th';
  format:     string = 'tiktok';  // tiktok | youtube | square
}

@Controller('projects')
@UseGuards(JwtAuthGuard)
export class ProjectsController {

  // GET /api/v1/projects
  @Get()
  list(@Request() req) {
    // DEMO: mock list
    return {
      data: [
        { id: 'proj-001', title: 'รีวิวกาแฟ Arabica',  status: 'completed', created_at: '2026-05-23' },
        { id: 'proj-002', title: 'เคล็ดลับออมเงิน',    status: 'processing', created_at: '2026-05-23' },
        { id: 'proj-003', title: 'สอนทำพาสต้า',        status: 'draft',      created_at: '2026-05-22' },
      ],
      total: 3,
      tenant_id: req.user.tenantId,
    };
  }

  // POST /api/v1/projects
  @Post()
  create(@Body() dto: CreateProjectDto, @Request() req) {
    // DEMO: สร้าง project + เริ่ม job queue
    const projectId = `proj-${Date.now()}`;
    const jobId     = `job-${Date.now()}`;

    return {
      project: {
        id:         projectId,
        title:      dto.title,
        status:     'processing',
        tenant_id:  req.user.tenantId,
        created_by: req.user.userId,
        created_at: new Date().toISOString(),
      },
      job: {
        id:       jobId,
        status:   'queued',
        steps: [
          { name: 'tts',        label: 'สร้างเสียง (OmniVoice)',  status: 'pending' },
          { name: 'subtitle',   label: 'ถอดเสียง (WhisperX)',     status: 'pending' },
          { name: 'render',     label: 'Render วิดีโอ (Remotion)', status: 'pending' },
          { name: 'encode',     label: 'Encode (FFmpeg)',          status: 'pending' },
        ],
      },
      note: 'DEMO — production จะเรียก BullMQ + OmniVoice + WhisperX + Remotion จริง',
    };
  }

  // GET /api/v1/projects/:id
  @Get(':id')
  findOne(@Param('id') id: string) {
    return {
      id,
      title:  'รีวิวกาแฟ Arabica Premium',
      status: 'completed',
      script: 'กาแฟ Arabica จากดอยสูง รสชาติกลมกล่อม หอมอ่อนๆ...',
      voice_id: 'saowanee',
      audio_path:    `/storage/audio/${id}.wav`,
      subtitle_path: `/storage/subtitles/${id}.json`,
      video_path:    `/storage/videos/${id}.mp4`,
      duration_sec: 42,
    };
  }

  // GET /api/v1/projects/:id/status  (polling endpoint)
  @Get(':id/status')
  getStatus(@Param('id') id: string) {
    // DEMO: simulate progress
    return {
      project_id: id,
      status:     'processing',
      progress:   65,
      current_step: 'subtitle',
      steps: [
        { name: 'tts',      label: 'สร้างเสียง',   status: 'done',       duration_ms: 3200 },
        { name: 'subtitle', label: 'ถอดเสียง',      status: 'processing', progress: 65 },
        { name: 'render',   label: 'Render วิดีโอ', status: 'pending' },
        { name: 'encode',   label: 'Encode',         status: 'pending' },
      ],
    };
  }
}
