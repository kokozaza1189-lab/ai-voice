// ── Export Controller (Phase 3 — DEMO) ─────────────────────
import { Controller, Post, Get, Param, Body, Query } from '@nestjs/common';

interface ExportRequest {
  projectId:   string;
  videoPath:   string;
  format:      'tiktok' | 'youtube' | 'square';
  quality:     'draft' | 'standard' | 'hd';
  watermark?:  boolean;
  destination?: 'download' | 'tiktok_api' | 'youtube_api';
}

// Quality → FFmpeg preset mapping
const QUALITY_MAP = {
  draft:    { crf: 28, preset: 'ultrafast', bitrate: '2M'  },
  standard: { crf: 23, preset: 'medium',    bitrate: '5M'  },
  hd:       { crf: 18, preset: 'slow',      bitrate: '10M' },
};

// Format → resolution
const FORMAT_RES = {
  tiktok:  { w: 1080, h: 1920, aspect: '9:16' },
  youtube: { w: 1920, h: 1080, aspect: '16:9' },
  square:  { w: 1080, h: 1080, aspect: '1:1'  },
};

// DEMO export jobs store
const exportJobs: Record<string, {
  id: string; status: string; progress: number;
  projectId: string; format: string; quality: string;
  inputPath: string; outputPath: string;
  fileSizeMb: number; createdAt: string; completedAt?: string;
  ffmpegCmd: string;
}> = {};

@Controller('api/v1/export')
export class ExportController {

  // POST /api/v1/export — Start export
  @Post()
  startExport(@Body() body: ExportRequest) {
    const jobId   = `exp-${Date.now()}`;
    const qual    = QUALITY_MAP[body.quality || 'standard'];
    const res     = FORMAT_RES[body.format   || 'tiktok'];

    // Build FFmpeg command (DEMO — not executed yet)
    const outputPath = `/storage/videos/${body.projectId}_${body.format}_${body.quality}.mp4`;
    const watermarkFilter = body.watermark
      ? `,drawtext=text='HyperShorts':fontsize=28:fontcolor=white@0.5:x=20:y=20`
      : '';

    const ffmpegCmd = [
      'ffmpeg',
      `-i "${body.videoPath}"`,
      `-vf "scale=${res.w}:${res.h}${watermarkFilter}"`,
      `-c:v libx264`,
      `-crf ${qual.crf}`,
      `-preset ${qual.preset}`,
      `-b:v ${qual.bitrate}`,
      `-c:a aac -b:a 192k`,
      `-movflags +faststart`,
      `-y "${outputPath}"`,
    ].join(' ');

    exportJobs[jobId] = {
      id:         jobId,
      status:     'queued',
      progress:   0,
      projectId:  body.projectId,
      format:     body.format,
      quality:    body.quality,
      inputPath:  body.videoPath,
      outputPath,
      fileSizeMb: 0,
      createdAt:  new Date().toISOString(),
      ffmpegCmd,
    };

    // DEMO simulate
    this.simulateExport(jobId, body.quality);

    return {
      success:    true,
      jobId,
      format:     body.format,
      quality:    body.quality,
      resolution: `${res.w}×${res.h}`,
      outputPath,
      ffmpegCmd,  // expose for demo transparency
      message:    `[DEMO] Export started — ${body.quality} quality, ${res.aspect}`,
    };
  }

  // GET /api/v1/export/:jobId — Poll export status
  @Get(':jobId')
  getExportStatus(@Param('jobId') jobId: string) {
    const job = exportJobs[jobId];
    if (!job) return { error: 'Export job not found', jobId };

    return {
      success: true,
      job: {
        ...job,
        downloadUrl: job.status === 'done'
          ? `http://localhost/ai-voice${job.outputPath}` : null,
      },
    };
  }

  // GET /api/v1/export — List all exports (with optional projectId filter)
  @Get()
  listExports(@Query('projectId') projectId?: string) {
    let jobs = Object.values(exportJobs);
    if (projectId) {
      jobs = jobs.filter(j => j.projectId === projectId);
    }
    return {
      success: true,
      count:   jobs.length,
      jobs:    jobs.sort((a, b) => b.createdAt.localeCompare(a.createdAt)),
    };
  }

  // GET /api/v1/export/formats — Available formats & qualities
  @Get('meta/formats')
  getFormats() {
    return {
      formats: [
        { id: 'tiktok',  name: 'TikTok / Reels', aspect: '9:16', res: '1080×1920', icon: '📱' },
        { id: 'youtube', name: 'YouTube',          aspect: '16:9', res: '1920×1080', icon: '📺' },
        { id: 'square',  name: 'Instagram / Feed', aspect: '1:1',  res: '1080×1080', icon: '⬜' },
      ],
      qualities: [
        { id: 'draft',    name: 'Draft',    bitrate: '2Mbps',  note: 'Fast preview' },
        { id: 'standard', name: 'Standard', bitrate: '5Mbps',  note: 'Good for social' },
        { id: 'hd',       name: 'HD',       bitrate: '10Mbps', note: 'Best quality' },
      ],
    };
  }

  private simulateExport(jobId: string, quality: string) {
    const durations: Record<string, number> = { draft: 2000, standard: 4000, hd: 7000 };
    const totalMs  = durations[quality] || 4000;
    const steps    = 10;
    const interval = totalMs / steps;
    let   step     = 0;

    setTimeout(() => {
      exportJobs[jobId].status = 'encoding';
      const tick = () => {
        step++;
        const job = exportJobs[jobId];
        if (!job) return;
        job.progress = Math.min(Math.round((step / steps) * 100), 100);
        if (step >= steps) {
          job.status      = 'done';
          job.fileSizeMb  = parseFloat((Math.random() * 30 + 10).toFixed(1));
          job.completedAt = new Date().toISOString();
        } else {
          setTimeout(tick, interval);
        }
      };
      setTimeout(tick, interval);
    }, 300);
  }
}
