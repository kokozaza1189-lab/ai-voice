// ── YouTube Template 16:9 (Phase 3) ───────────────────────
import { AbsoluteFill, Audio, useCurrentFrame, useVideoConfig, interpolate } from 'remotion';
import type { VideoProps } from '../Root';

export const YouTubeTemplate: React.FC<VideoProps> = ({
  script, audioSrc, subtitles, accentColor, subtitleStyle, durationSec
}) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const currentSec = frame / fps;

  const activeWord = subtitles.find(
    w => currentSec >= w.start && currentSec <= w.end
  );

  // Get a window of recent words for captions
  const captionWords = subtitles.filter(
    w => currentSec >= w.start - 0.1 && currentSec <= w.start + 4
  ).slice(0, 8);

  const opacity = interpolate(frame, [0, 20], [0, 1], { extrapolateRight: 'clamp' });
  const slideUp  = interpolate(frame, [0, 20], [30, 0], { extrapolateRight: 'clamp' });

  return (
    <AbsoluteFill style={{
      background: 'linear-gradient(135deg, #0d0d1a 0%, #1a0a2e 50%, #0d0d1a 100%)',
      fontFamily: "'Sarabun', 'Segoe UI', sans-serif",
    }}>
      <Audio src={audioSrc} />

      {/* Top gradient bar */}
      <div style={{
        position: 'absolute', top: 0, left: 0, right: 0,
        height: 8,
        background: `linear-gradient(90deg, ${accentColor}, #ff47a3, ${accentColor})`,
        backgroundSize: '200% 100%',
      }} />

      {/* Header branding */}
      <div style={{
        position: 'absolute', top: 40, left: 60, right: 60,
        display: 'flex', alignItems: 'center', justifyContent: 'space-between',
        opacity,
        transform: `translateY(${slideUp}px)`,
      }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: 14 }}>
          <div style={{
            width: 48, height: 48, borderRadius: 16,
            background: `linear-gradient(135deg, ${accentColor}, #ff47a3)`,
            display: 'flex', alignItems: 'center', justifyContent: 'center',
            fontSize: 26, boxShadow: `0 0 24px ${accentColor}66`,
          }}>⚡</div>
          <div>
            <div style={{ color: '#fff', fontWeight: 900, fontSize: 22, lineHeight: 1 }}>HyperShorts</div>
            <div style={{ color: '#888', fontSize: 13, marginTop: 2 }}>AI Video Studio</div>
          </div>
        </div>
        {/* Live indicator */}
        <div style={{
          display: 'flex', alignItems: 'center', gap: 8,
          background: 'rgba(255,255,255,.06)', borderRadius: 20,
          padding: '8px 16px',
        }}>
          <div style={{
            width: 8, height: 8, borderRadius: '50%',
            background: '#ff4444',
            boxShadow: '0 0 8px #ff4444',
          }} />
          <span style={{ color: '#ccc', fontSize: 13, fontWeight: 600 }}>AI GENERATED</span>
        </div>
      </div>

      {/* Center waveform visualizer */}
      <AbsoluteFill style={{
        display: 'flex', alignItems: 'center', justifyContent: 'center',
      }}>
        <div style={{
          display: 'flex', gap: 8, alignItems: 'center',
          opacity: 0.6,
        }}>
          {[15,25,40,55,70,85,90,85,70,55,65,80,95,80,65,50,40,50,35,25].map((h, i) => (
            <div key={i} style={{
              width: 10, height: h,
              background: `linear-gradient(180deg, ${accentColor}, #ff47a3)`,
              borderRadius: 5,
              opacity: activeWord ? 0.9 : 0.4,
              transform: `scaleY(${activeWord ? 1 + Math.sin(frame / 6 + i * 0.5) * 0.4 : 1})`,
              transition: 'transform 0.1s',
            }} />
          ))}
        </div>
      </AbsoluteFill>

      {/* Main script text in center */}
      <AbsoluteFill style={{
        display: 'flex', alignItems: 'center', justifyContent: 'center',
        padding: '120px 100px',
      }}>
        <div style={{
          textAlign: 'center', opacity,
          transform: `translateY(${slideUp}px)`,
        }}>
          <div style={{
            color: 'rgba(255,255,255,0.08)',
            fontSize: 28, fontWeight: 700, lineHeight: 1.6,
            maxWidth: 1400,
          }}>
            {script}
          </div>
        </div>
      </AbsoluteFill>

      {/* Subtitle bar */}
      {subtitleStyle !== 'none' && (
        <div style={{
          position: 'absolute', bottom: 80, left: 80, right: 80,
          textAlign: 'center',
        }}>
          {subtitleStyle === 'tiktok' ? (
            <div style={{ display: 'flex', flexWrap: 'wrap', justifyContent: 'center', gap: 8 }}>
              {captionWords.map((w, i) => (
                <span key={i} style={{
                  fontSize: 44, fontWeight: 900,
                  color: w.word === activeWord?.word ? 'transparent' : 'rgba(255,255,255,0.7)',
                  background: w.word === activeWord?.word
                    ? `linear-gradient(90deg, ${accentColor}, #ff47a3)` : 'none',
                  WebkitBackgroundClip: w.word === activeWord?.word ? 'text' : 'unset',
                  WebkitTextFillColor: w.word === activeWord?.word ? 'transparent' : 'rgba(255,255,255,0.7)',
                  textShadow: w.word === activeWord?.word ? `0 0 30px ${accentColor}99` : 'none',
                  transition: 'all 0.1s',
                }}>
                  {w.word}
                </span>
              ))}
            </div>
          ) : (
            <div style={{
              background: 'rgba(0,0,0,.8)', borderRadius: 16,
              padding: '16px 40px', display: 'inline-block',
              backdropFilter: 'blur(10px)',
              border: '1px solid rgba(255,255,255,.1)',
            }}>
              <span style={{ color: '#fff', fontSize: 40, fontWeight: 700, lineHeight: 1.4 }}>
                {activeWord?.word || ' '}
              </span>
            </div>
          )}
        </div>
      )}

      {/* Bottom progress bar */}
      <div style={{
        position: 'absolute', bottom: 0, left: 0, right: 0,
        height: 6,
        background: 'rgba(255,255,255,.08)',
      }}>
        <div style={{
          height: '100%',
          width: `${(currentSec / durationSec) * 100}%`,
          background: `linear-gradient(90deg, ${accentColor}, #ff47a3)`,
          transition: 'width 0.1s',
        }} />
      </div>
    </AbsoluteFill>
  );
};
