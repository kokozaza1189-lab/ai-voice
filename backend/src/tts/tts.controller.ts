// ── TTS Controller — proxy to OmniVoice (DEMO Phase 2) ───
import { Controller, Get, Post, Body, UseGuards } from '@nestjs/common';
import { JwtAuthGuard } from '../common/guards/jwt-auth.guard';

class TTSDto {
  text:     string;
  voice_id: string = 'saowanee';
  speed:    number = 1.0;
}

@Controller('tts')
@UseGuards(JwtAuthGuard)
export class TtsController {

  // POST /api/v1/tts/generate
  @Post('generate')
  async generate(@Body() dto: TTSDto) {
    // DEMO: proxy to OmniVoice server (port 8001)
    // Production: await fetch('http://localhost:8001/tts/generate', ...)
    const chars = dto.text.length;
    return {
      success:    true,
      audio_url:  '/storage/audio/demo_sample.wav',
      duration:   Math.round(chars * 0.08),
      voice_used: dto.voice_id,
      note:       'DEMO — production จะ proxy ไป OmniVoice server จริง (port 8001)',
    };
  }

  // POST /api/v1/tts/estimate
  @Post('estimate')
  estimate(@Body() dto: TTSDto) {
    const chars = (dto.text || '').length;
    return {
      chars,
      est_duration_sec: Math.round(chars * 0.08),
      est_size_kb:      Math.round(chars * 0.08 * 16),
      est_wait_sec:     Math.round(chars * 0.024),
    };
  }

  // GET /api/v1/tts/voices
  @Get('voices')
  voices() {
    return {
      voices: [
        { id: 'saowanee', name: 'สาวหวาน',  gender: 'female', lang: 'th', default: true },
        { id: 'num-man',  name: 'หนุ่มมั่น', gender: 'male',   lang: 'th', default: false },
        { id: 'narrator', name: 'ผู้บรรยาย', gender: 'neutral',lang: 'th', default: false },
      ],
    };
  }
}
