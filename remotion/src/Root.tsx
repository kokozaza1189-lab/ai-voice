// ── Remotion Root — Register Compositions (Phase 3) ───────
import { Composition } from 'remotion';
import { TikTokTemplate }  from './components/TikTokTemplate';
import { YouTubeTemplate } from './components/YouTubeTemplate';
import { SquareTemplate }  from './components/SquareTemplate';

// Shared props type
export type VideoProps = {
  script:       string;
  audioSrc:     string;
  subtitles:    SubtitleWord[];
  voiceName:    string;
  durationSec:  number;
  accentColor:  string;
  subtitleStyle:'classic' | 'tiktok' | 'none';
};

export type SubtitleWord = {
  word:  string;
  start: number;   // seconds
  end:   number;
};

export const RemotionRoot = () => (
  <>
    {/* TikTok 9:16 */}
    <Composition
      id="TikTok"
      component={TikTokTemplate}
      durationInFrames={300}
      fps={30}
      width={1080}
      height={1920}
      defaultProps={{
        script:       'สวัสดีครับ นี่คือ HyperShorts',
        audioSrc:     '/storage/audio/demo.wav',
        subtitles:    [],
        voiceName:    'สาวหวาน',
        durationSec:  10,
        accentColor:  '#6c47ff',
        subtitleStyle:'tiktok',
      }}
    />

    {/* YouTube 16:9 */}
    <Composition
      id="YouTube"
      component={YouTubeTemplate}
      durationInFrames={300}
      fps={30}
      width={1920}
      height={1080}
      defaultProps={{
        script:       'สวัสดีครับ นี่คือ HyperShorts',
        audioSrc:     '/storage/audio/demo.wav',
        subtitles:    [],
        voiceName:    'สาวหวาน',
        durationSec:  10,
        accentColor:  '#6c47ff',
        subtitleStyle:'classic',
      }}
    />

    {/* Square 1:1 */}
    <Composition
      id="Square"
      component={SquareTemplate}
      durationInFrames={300}
      fps={30}
      width={1080}
      height={1080}
      defaultProps={{
        script:       'สวัสดีครับ นี่คือ HyperShorts',
        audioSrc:     '/storage/audio/demo.wav',
        subtitles:    [],
        voiceName:    'สาวหวาน',
        durationSec:  10,
        accentColor:  '#6c47ff',
        subtitleStyle:'classic',
      }}
    />
  </>
);
