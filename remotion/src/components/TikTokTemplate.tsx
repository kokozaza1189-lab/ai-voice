// ── TikTok Template 9:16 (Phase 3) ───────────────────────
import { AbsoluteFill, Audio, useCurrentFrame, useVideoConfig, interpolate } from 'remotion';
import type { VideoProps } from '../Root';

export const TikTokTemplate: React.FC<VideoProps> = ({
  script, audioSrc, subtitles, accentColor, subtitleStyle, durationSec
}) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const currentSec = frame / fps;

  // หา subtitle word ที่กำลังพูดอยู่
  const activeWord = subtitles.find(
    w => currentSec >= w.start && currentSec <= w.end
  );

  // Entrance animation
  const opacity = interpolate(frame, [0, 15], [0, 1], { extrapolateRight: 'clamp' });

  return (
    <AbsoluteFill style={{
      background: 'linear-gradient(180deg, #0a0a0f 0%, #160025 100%)',
      fontFamily: "'Sarabun', 'Segoe UI', sans-serif",
    }}>
      {/* Audio */}
      <Audio src={audioSrc} />

      {/* Logo */}
      <div style={{
        position: 'absolute', top: 60, left: 0, right: 0,
        display: 'flex', alignItems: 'center', justifyContent: 'center',
        gap: 12, opacity,
      }}>
        <div style={{
          width: 44, height: 44, borderRadius: 14,
          background: `linear-gradient(135deg, ${accentColor}, #ff47a3)`,
          display: 'flex', alignItems: 'center', justifyContent: 'center',
          fontSize: 22,
        }}>⚡</div>
        <span style={{ color: '#fff', fontWeight: 900, fontSize: 22 }}>HyperShorts</span>
      </div>

      {/* Main content area */}
      <AbsoluteFill style={{
        display: 'flex', alignItems: 'center', justifyContent: 'center',
        padding: '140px 60px',
      }}>
        {/* Waveform decoration (DEMO static) */}
        <div style={{
          position: 'absolute',
          display: 'flex', gap: 6, alignItems: 'center',
          bottom: 220,
        }}>
          {[20,35,50,40,55,45,30,50,35,45,25].map((h, i) => (
            <div key={i} style={{
              width: 8, height: h,
              background: `linear-gradient(180deg, ${accentColor}, #ff47a3)`,
              borderRadius: 4,
              opacity: activeWord ? 1 : 0.3,
              transform: `scaleY(${activeWord ? 1 + Math.sin(frame/5 + i) * 0.3 : 1})`,
            }} />
          ))}
        </div>
      </AbsoluteFill>

      {/* Subtitle */}
      {subtitleStyle !== 'none' && (
        <div style={{
          position: 'absolute', bottom: 120, left: 40, right: 40,
          textAlign: 'center',
        }}>
          {subtitleStyle === 'tiktok' ? (
            <span style={{
              fontSize: 52, fontWeight: 900, color: '#fff',
              textShadow: '0 0 20px rgba(108,71,255,.8)',
              background: activeWord ? `linear-gradient(90deg,${accentColor},#ff47a3)` : 'transparent',
              WebkitBackgroundClip: 'text',
              WebkitTextFillColor: activeWord ? 'transparent' : '#fff',
              display: 'inline-block',
            }}>
              {activeWord?.word || ''}
            </span>
          ) : (
            <div style={{
              background: 'rgba(0,0,0,.75)', borderRadius: 12,
              padding: '12px 24px', display: 'inline-block',
            }}>
              <span style={{ color: '#fff', fontSize: 36, fontWeight: 700 }}>
                {activeWord?.word || ''}
              </span>
            </div>
          )}
        </div>
      )}

      {/* Bottom bar */}
      <div style={{
        position: 'absolute', bottom: 0, left: 0, right: 0,
        height: 6,
        background: `linear-gradient(90deg, ${accentColor}, #ff47a3)`,
        transform: `scaleX(${currentSec / durationSec})`,
        transformOrigin: 'left',
      }} />
    </AbsoluteFill>
  );
};
