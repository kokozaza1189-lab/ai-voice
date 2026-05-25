// ── Square Template 1:1 (Phase 3) ─────────────────────────
import { AbsoluteFill, Audio, useCurrentFrame, useVideoConfig, interpolate } from 'remotion';
import type { VideoProps } from '../Root';

export const SquareTemplate: React.FC<VideoProps> = ({
  script, audioSrc, subtitles, accentColor, subtitleStyle, durationSec
}) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const currentSec = frame / fps;

  const activeWord = subtitles.find(
    w => currentSec >= w.start && currentSec <= w.end
  );

  const opacity = interpolate(frame, [0, 15], [0, 1], { extrapolateRight: 'clamp' });
  const scale   = interpolate(frame, [0, 15], [0.92, 1], { extrapolateRight: 'clamp' });

  // Pulse ring animation
  const pulse = interpolate(
    frame % 60, [0, 30, 60], [1, 1.12, 1],
    { extrapolateLeft: 'clamp', extrapolateRight: 'clamp' }
  );

  return (
    <AbsoluteFill style={{
      background: 'radial-gradient(circle at 50% 50%, #1a0a2e 0%, #0a0a0f 100%)',
      fontFamily: "'Sarabun', 'Segoe UI', sans-serif",
    }}>
      <Audio src={audioSrc} />

      {/* Corner accents */}
      {[
        { top: 0, left: 0, borderTop: `4px solid ${accentColor}`, borderLeft: `4px solid ${accentColor}` },
        { top: 0, right: 0, borderTop: `4px solid ${accentColor}`, borderRight: `4px solid ${accentColor}` },
        { bottom: 0, left: 0, borderBottom: `4px solid ${accentColor}`, borderLeft: `4px solid ${accentColor}` },
        { bottom: 0, right: 0, borderBottom: `4px solid ${accentColor}`, borderRight: `4px solid ${accentColor}` },
      ].map((s, i) => (
        <div key={i} style={{
          position: 'absolute', width: 40, height: 40,
          opacity: 0.5, ...s,
        }} />
      ))}

      {/* Center logo + waveform */}
      <AbsoluteFill style={{
        display: 'flex', flexDirection: 'column',
        alignItems: 'center', justifyContent: 'center',
        gap: 32,
        opacity,
        transform: `scale(${scale})`,
      }}>
        {/* Logo */}
        <div style={{
          display: 'flex', alignItems: 'center', gap: 16,
        }}>
          <div style={{
            width: 64, height: 64, borderRadius: 20,
            background: `linear-gradient(135deg, ${accentColor}, #ff47a3)`,
            display: 'flex', alignItems: 'center', justifyContent: 'center',
            fontSize: 32,
            boxShadow: `0 0 40px ${accentColor}66`,
            transform: `scale(${activeWord ? pulse : 1})`,
          }}>⚡</div>
          <span style={{ color: '#fff', fontWeight: 900, fontSize: 32 }}>HyperShorts</span>
        </div>

        {/* Waveform circle */}
        <div style={{
          position: 'relative',
          width: 300, height: 300,
          display: 'flex', alignItems: 'center', justifyContent: 'center',
        }}>
          {/* Pulse rings */}
          {[0.7, 0.85, 1].map((s, i) => (
            <div key={i} style={{
              position: 'absolute',
              width: 300 * s, height: 300 * s,
              borderRadius: '50%',
              border: `2px solid ${accentColor}`,
              opacity: activeWord ? (0.4 - i * 0.1) : 0.1,
              transform: `scale(${activeWord ? 1 + Math.sin(frame / 10 + i) * 0.05 : 1})`,
            }} />
          ))}

          {/* Waveform bars in circular pattern */}
          <div style={{
            display: 'flex', gap: 5, alignItems: 'center',
          }}>
            {[20,30,45,60,75,80,75,60,45,30,40,55,70,55,40].map((h, i) => (
              <div key={i} style={{
                width: 7, height: h,
                background: `linear-gradient(180deg, ${accentColor}, #ff47a3)`,
                borderRadius: 4,
                opacity: activeWord ? 1 : 0.3,
                transform: `scaleY(${activeWord ? 1 + Math.sin(frame / 5 + i) * 0.4 : 1})`,
              }} />
            ))}
          </div>
        </div>
      </AbsoluteFill>

      {/* Subtitle */}
      {subtitleStyle !== 'none' && (
        <div style={{
          position: 'absolute', bottom: 100, left: 50, right: 50,
          textAlign: 'center',
        }}>
          {subtitleStyle === 'tiktok' ? (
            <span style={{
              fontSize: 56, fontWeight: 900, color: '#fff',
              textShadow: `0 0 30px ${accentColor}99`,
              background: activeWord ? `linear-gradient(90deg,${accentColor},#ff47a3)` : 'transparent',
              WebkitBackgroundClip: 'text',
              WebkitTextFillColor: activeWord ? 'transparent' : '#fff',
              display: 'inline-block',
              letterSpacing: '-1px',
            }}>
              {activeWord?.word || ''}
            </span>
          ) : (
            <div style={{
              background: 'rgba(0,0,0,.8)', borderRadius: 16,
              padding: '14px 28px', display: 'inline-block',
              border: `1px solid ${accentColor}33`,
            }}>
              <span style={{ color: '#fff', fontSize: 40, fontWeight: 700 }}>
                {activeWord?.word || ' '}
              </span>
            </div>
          )}
        </div>
      )}

      {/* Bottom progress */}
      <div style={{
        position: 'absolute', bottom: 0, left: 0, right: 0, height: 6,
        background: `linear-gradient(90deg, ${accentColor}, #ff47a3)`,
        transform: `scaleX(${currentSec / durationSec})`,
        transformOrigin: 'left',
      }} />
    </AbsoluteFill>
  );
};
