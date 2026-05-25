// ── Remotion Render Script (Phase 3) ───────────────────────
// Usage: npx ts-node render.ts --id <compositionId> --audio <path> --subtitles <path> --output <path>
// DEMO: สร้าง output file จริงๆ ต้องการ Remotion CLI + ffmpeg

import { bundle }   from '@remotion/bundler';
import { renderMedia, selectComposition } from '@remotion/renderer';
import * as path    from 'path';
import * as fs      from 'fs';

// ── Parse CLI args ──────────────────────────────────────────
const args  = process.argv.slice(2);
const get   = (flag: string) => {
  const i = args.indexOf(flag);
  return i >= 0 ? args[i + 1] : undefined;
};

const compositionId = get('--id')        || 'TikTok';
const audioSrc      = get('--audio')     || '/storage/audio/demo.wav';
const subtitleFile  = get('--subtitles') || '';
const outputFile    = get('--output')    || `output_${Date.now()}.mp4`;
const script        = get('--script')    || 'สวัสดีครับ นี่คือ HyperShorts';
const durationSec   = parseFloat(get('--duration') || '10');
const accentColor   = get('--accent')   || '#6c47ff';
const subtitleStyle = (get('--style')   || 'tiktok') as 'tiktok' | 'classic' | 'none';

// ── Load subtitles ──────────────────────────────────────────
let subtitles: Array<{ word: string; start: number; end: number }> = [];
if (subtitleFile && fs.existsSync(subtitleFile)) {
  try {
    subtitles = JSON.parse(fs.readFileSync(subtitleFile, 'utf-8'));
  } catch (e) {
    console.warn('[render] ⚠ Could not parse subtitles, using empty array');
  }
}

// ── Main render function ────────────────────────────────────
async function main() {
  console.log(`[render] 🎬 Starting render: ${compositionId}`);
  console.log(`[render] 📊 Duration: ${durationSec}s | Style: ${subtitleStyle}`);

  // Bundle the Remotion project
  const bundled = await bundle({
    entryPoint: path.join(__dirname, 'src', 'index.ts'),
    webpackOverride: (config) => config,
  });

  // Select composition
  const composition = await selectComposition({
    serveUrl: bundled,
    id: compositionId,
    inputProps: {
      script,
      audioSrc,
      subtitles,
      voiceName:    'saowanee',
      durationSec,
      accentColor,
      subtitleStyle,
    },
  });

  // Override duration based on actual audio
  const durationInFrames = Math.ceil(durationSec * composition.fps);

  console.log(`[render] 🎞 Frames: ${durationInFrames} @ ${composition.fps}fps`);
  console.log(`[render] 📐 Size: ${composition.width}×${composition.height}`);

  // Render
  await renderMedia({
    composition: { ...composition, durationInFrames },
    serveUrl:    bundled,
    codec:       'h264',
    outputLocation: outputFile,
    inputProps: {
      script,
      audioSrc,
      subtitles,
      voiceName:    'saowanee',
      durationSec,
      accentColor,
      subtitleStyle,
    },
    onProgress: ({ progress }) => {
      const pct = Math.round(progress * 100);
      process.stdout.write(`\r[render] ⏳ Progress: ${pct}%`);
    },
  });

  console.log(`\n[render] ✅ Done → ${outputFile}`);
  process.exit(0);
}

main().catch((err) => {
  console.error('[render] ❌ Error:', err.message);
  process.exit(1);
});
