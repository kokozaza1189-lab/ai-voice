// ── FFmpeg Service (Phase 3 — DEMO wrapper) ─────────────────
// Production: ต้องติดตั้ง FFmpeg และ uncomment executeFFmpeg()
// DEMO: log commands และ return mock results

import * as path from 'path';
// import { exec } from 'child_process';
// import { promisify } from 'util';
// const execAsync = promisify(exec);

export interface FFmpegOptions {
  inputPath:    string;
  outputPath:   string;
  width:        number;
  height:       number;
  crf?:         number;       // 0-51, lower = better quality
  preset?:      string;       // ultrafast, fast, medium, slow
  videoBitrate?:string;
  audioBitrate?:string;
  watermark?:   boolean;
  startSec?:    number;
  durationSec?: number;
}

export interface ThumbnailOptions {
  inputPath:  string;
  outputPath: string;
  timeSec:    number;   // timestamp to grab frame from
  width?:     number;
  height?:    number;
}

export class FFmpegService {

  // ── Encode video (H.264 + AAC) ─────────────────────────────
  async encodeVideo(opts: FFmpegOptions): Promise<{ success: boolean; cmd: string; outputPath: string }> {
    const crf     = opts.crf          || 23;
    const preset  = opts.preset       || 'medium';
    const vbr     = opts.videoBitrate || '5M';
    const abr     = opts.audioBitrate || '192k';

    const watermarkFilter = opts.watermark
      ? `,drawtext=text='HyperShorts':fontsize=24:fontcolor=white@0.6:x=20:y=20`
      : '';

    const trimOptions = opts.startSec !== undefined
      ? `-ss ${opts.startSec} -t ${opts.durationSec || 10}` : '';

    const cmd = [
      'ffmpeg',
      trimOptions,
      `-i "${opts.inputPath}"`,
      `-vf "scale=${opts.width}:${opts.height}:force_original_aspect_ratio=decrease,pad=${opts.width}:${opts.height}:(ow-iw)/2:(oh-ih)/2${watermarkFilter}"`,
      `-c:v libx264`,
      `-crf ${crf}`,
      `-preset ${preset}`,
      `-b:v ${vbr}`,
      `-c:a aac -b:a ${abr}`,
      `-movflags +faststart`,
      `-y "${opts.outputPath}"`,
    ].filter(Boolean).join(' ');

    console.log(`[FFmpeg] encode: ${cmd}`);

    // DEMO: return without executing
    // Production: await execAsync(cmd);
    return { success: true, cmd, outputPath: opts.outputPath };
  }

  // ── Generate thumbnail ──────────────────────────────────────
  async generateThumbnail(opts: ThumbnailOptions): Promise<{ success: boolean; cmd: string; outputPath: string }> {
    const w = opts.width  || 640;
    const h = opts.height || 360;

    const cmd = [
      'ffmpeg',
      `-ss ${opts.timeSec}`,
      `-i "${opts.inputPath}"`,
      `-vframes 1`,
      `-vf "scale=${w}:${h}"`,
      `-y "${opts.outputPath}"`,
    ].join(' ');

    console.log(`[FFmpeg] thumbnail: ${cmd}`);

    // DEMO:
    return { success: true, cmd, outputPath: opts.outputPath };
  }

  // ── Extract audio from video ───────────────────────────────
  async extractAudio(inputPath: string, outputPath: string): Promise<{ success: boolean; cmd: string }> {
    const cmd = `ffmpeg -i "${inputPath}" -vn -acodec libmp3lame -ab 192k -y "${outputPath}"`;
    console.log(`[FFmpeg] extract audio: ${cmd}`);
    return { success: true, cmd };
  }

  // ── Merge audio + video ────────────────────────────────────
  async mergeAudioVideo(
    videoPath: string,
    audioPath: string,
    outputPath: string
  ): Promise<{ success: boolean; cmd: string }> {
    const cmd = [
      'ffmpeg',
      `-i "${videoPath}"`,
      `-i "${audioPath}"`,
      `-c:v copy`,
      `-c:a aac -b:a 192k`,
      `-map 0:v:0 -map 1:a:0`,
      `-shortest`,
      `-movflags +faststart`,
      `-y "${outputPath}"`,
    ].join(' ');

    console.log(`[FFmpeg] merge: ${cmd}`);
    return { success: true, cmd };
  }

  // ── Get video info (probe) ─────────────────────────────────
  async probeVideo(inputPath: string): Promise<{
    width: number; height: number; durationSec: number; fps: number;
  }> {
    // DEMO: return mock values
    // Production: use ffprobe -v quiet -print_format json -show_streams
    console.log(`[FFmpeg] probe: ${inputPath}`);
    return { width: 1080, height: 1920, durationSec: 10, fps: 30 };
  }

  // ── Build output path helper ───────────────────────────────
  static buildOutputPath(
    baseDir: string,
    projectId: string,
    format: string,
    quality: string,
    ext = 'mp4'
  ): string {
    return path.join(baseDir, `${projectId}_${format}_${quality}.${ext}`);
  }
}
