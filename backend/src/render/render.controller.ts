// ── Render Controller (Phase 3 — DEMO) ─────────────────────
import { Controller, Post, Get, Param, Body } from '@nestjs/common';

interface RenderJobRequest {
  projectId:    string;
  format:       'tiktok' | 'youtube' | 'square';
  audioPath:    string;
  subtitlePath: string;
  script:       string;
  durationSec:  number;
  accentColor:  string;
  subtitleStyle:'tiktok' | 'classic' | 'none';
}

// DEMO: Simulate render jobs in-memory
const renderJobs: Record<string, {
  id: string; projectId: string; status: string; progress: number;
  outputPath: string; startedAt: string; completedAt?: string;
  format: string; width: number; height: number;
}> = {};

function getResolution(format: string) {
  const map: Record<string, { width: number; height: number }> = {
    tiktok:  { width: 1080, height: 1920 },
    youtube: { width: 1920, height: 1080 },
    square:  { width: 1080, height: 1080 },
  };
  return map[format] || map.tiktok;
}

@Controller('api/v1/render')
export class RenderController {

  // POST /api/v1/render/start — Start a render job
  @Post('start')
  startRender(@Body() body: RenderJobRequest) {
    const jobId    = `rjob-${Date.now()}`;
    const { width, height } = getResolution(body.format);
    const compositionId = body.format === 'tiktok'  ? 'TikTok'
                        : body.format === 'youtube' ? 'YouTube' : 'Square';

    // DEMO: สร้าง job record, production จะ spawn render.ts จริงๆ
    renderJobs[jobId] = {
      id:          jobId,
      projectId:   body.projectId,
      status:      'queued',
      progress:    0,
      outputPath:  `/storage/videos/${body.projectId}_${body.format}.mp4`,
      startedAt:   new Date().toISOString(),
      format:      body.format,
      width, height,
    };

    // DEMO: Simulate progress after delay
    this.simulateRender(jobId, body.durationSec);

    return {
      success:       true,
      jobId,
      compositionId,
      format:        body.format,
      resolution:    `${width}×${height}`,
      estimatedSec:  Math.ceil(body.durationSec * 2), // render ~2x realtime
      message:       `[DEMO] Render job queued — ${compositionId} ${width}×${height}`,
    };
  }

  // GET /api/v1/render/:jobId — Poll render progress
  @Get(':jobId')
  getRenderStatus(@Param('jobId') jobId: string) {
    const job = renderJobs[jobId];
    if (!job) {
      return { error: 'Job not found', jobId };
    }
    return {
      success: true,
      job: {
        ...job,
        downloadUrl: job.status === 'done'
          ? `http://localhost/ai-voice${job.outputPath}` : null,
      },
    };
  }

  // GET /api/v1/render/project/:projectId — Jobs for a project
  @Get('project/:projectId')
  getProjectRenders(@Param('projectId') projectId: string) {
    const jobs = Object.values(renderJobs).filter(j => j.projectId === projectId);
    return { success: true, count: jobs.length, jobs };
  }

  // DEMO helper: animate progress 0→100 over ~5 seconds
  private simulateRender(jobId: string, durationSec: number) {
    const totalMs  = Math.min(Math.max(durationSec * 400, 3000), 8000);
    const steps    = 20;
    const interval = totalMs / steps;
    let   step     = 0;

    const tick = () => {
      step++;
      const job = renderJobs[jobId];
      if (!job) return;

      job.status   = step < steps ? 'rendering' : 'done';
      job.progress = Math.min(Math.round((step / steps) * 100), 100);

      if (job.status === 'done') {
        job.completedAt = new Date().toISOString();
      } else {
        setTimeout(tick, interval);
      }
    };

    setTimeout(() => {
      renderJobs[jobId].status = 'rendering';
      setTimeout(tick, interval);
    }, 500);
  }
}
