// ── Landing Page (DEMO) ───────────────────────────────────
import Link from 'next/link';

export default function HomePage() {
  return (
    <main className="min-h-screen flex flex-col items-center justify-center px-4"
          style={{ background: 'linear-gradient(135deg, #0a0a0f 0%, #13001a 50%, #0a0a0f 100%)' }}>

      {/* Logo */}
      <div className="mb-8 flex items-center gap-3">
        <div className="w-12 h-12 rounded-2xl flex items-center justify-center text-2xl"
             style={{ background: 'linear-gradient(135deg, #6c47ff, #ff47a3)' }}>
          ⚡
        </div>
        <span className="text-3xl font-bold tracking-tight">HyperShorts</span>
      </div>

      {/* Hero */}
      <h1 className="text-5xl font-extrabold text-center mb-4 leading-tight">
        สร้างวิดีโอไทย AI<br />
        <span style={{ background: 'linear-gradient(90deg, #6c47ff, #ff47a3)', WebkitBackgroundClip: 'text', WebkitTextFillColor: 'transparent' }}>
          อัตโนมัติ 100%
        </span>
      </h1>
      <p className="text-gray-400 text-xl text-center mb-10 max-w-xl">
        พิมพ์สคริปต์ → AI แปลงเป็นเสียงไทย → Subtitle อัตโนมัติ → Export TikTok / Reels / Shorts
      </p>

      {/* CTA */}
      <div className="flex gap-4">
        <Link href="/register"
              className="px-8 py-3 rounded-xl font-semibold text-white"
              style={{ background: 'linear-gradient(135deg, #6c47ff, #ff47a3)' }}>
          เริ่มใช้งานฟรี
        </Link>
        <Link href="/login"
              className="px-8 py-3 rounded-xl font-semibold border border-gray-700 text-gray-300 hover:border-purple-500 transition-colors">
          เข้าสู่ระบบ
        </Link>
      </div>

      {/* Features */}
      <div className="mt-20 grid grid-cols-3 gap-6 max-w-3xl w-full">
        {[
          { icon: '🎙️', title: 'Thai AI Voice', desc: 'เสียงไทยธรรมชาติ 600+ ภาษา ด้วย OmniVoice' },
          { icon: '✂️', title: 'Auto Subtitle', desc: 'Subtitle อัตโนมัติด้วย WhisperX แม่นยำ 95%+' },
          { icon: '📱', title: 'Multi-Export', desc: 'Export TikTok, Reels, Shorts ในคลิกเดียว' },
        ].map((f) => (
          <div key={f.title} className="p-6 rounded-2xl border border-gray-800 text-center"
               style={{ background: 'rgba(255,255,255,0.03)' }}>
            <div className="text-3xl mb-3">{f.icon}</div>
            <div className="font-semibold mb-1">{f.title}</div>
            <div className="text-sm text-gray-500">{f.desc}</div>
          </div>
        ))}
      </div>

      <p className="mt-8 text-xs text-gray-700">DEMO — Phase 1</p>
    </main>
  );
}
