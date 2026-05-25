// ── Dashboard (DEMO) ──────────────────────────────────────
'use client';

// DEMO: mock data — จะดึงจาก API จริงใน Phase 2
const MOCK_STATS = [
  { label: 'วิดีโอทั้งหมด',     value: '12',    unit: 'clips',   icon: '🎬' },
  { label: 'โควต้าคงเหลือ',     value: '88',    unit: '/100',    icon: '📊' },
  { label: 'พื้นที่ใช้',         value: '2.4',   unit: 'GB / 20', icon: '💾' },
  { label: 'ผู้ใช้งาน',          value: '3',     unit: '/10',     icon: '👥' },
];

const MOCK_PROJECTS = [
  { id: 1, title: 'รีวิวกาแฟ Arabica Premium', status: 'completed', created: '23 พ.ค. 2026' },
  { id: 2, title: 'เคล็ดลับออมเงิน 5 ข้อ',    status: 'processing', created: '23 พ.ค. 2026' },
  { id: 3, title: 'สอนทำพาสต้า 5 นาที',       status: 'draft',      created: '22 พ.ค. 2026' },
];

const STATUS_STYLE: Record<string, string> = {
  completed:  'bg-green-900 text-green-300',
  processing: 'bg-yellow-900 text-yellow-300',
  draft:      'bg-gray-800 text-gray-400',
  failed:     'bg-red-900 text-red-300',
};

const STATUS_LABEL: Record<string, string> = {
  completed: 'เสร็จแล้ว', processing: 'กำลังสร้าง', draft: 'แบบร่าง', failed: 'ผิดพลาด',
};

export default function DashboardPage() {
  return (
    <div className="min-h-screen" style={{ background: '#0a0a0f' }}>
      {/* Top Nav */}
      <nav className="border-b border-gray-800 px-6 py-4 flex items-center justify-between">
        <div className="flex items-center gap-2">
          <span className="text-xl">⚡</span>
          <span className="font-bold">HyperShorts</span>
          <span className="ml-2 text-xs px-2 py-0.5 rounded-full bg-purple-900 text-purple-300">Demo Company</span>
        </div>
        <div className="flex items-center gap-4">
          <span className="text-sm text-gray-400">Admin Demo</span>
          <div className="w-8 h-8 rounded-full bg-purple-600 flex items-center justify-center text-sm font-bold">A</div>
        </div>
      </nav>

      <div className="max-w-6xl mx-auto px-6 py-8">
        {/* Header */}
        <div className="flex items-center justify-between mb-8">
          <div>
            <h1 className="text-2xl font-bold">Dashboard</h1>
            <p className="text-gray-500 text-sm mt-1">สวัสดี Admin Demo 👋</p>
          </div>
          <button
            className="px-5 py-2.5 rounded-xl font-semibold text-white text-sm"
            style={{ background: 'linear-gradient(135deg, #6c47ff, #ff47a3)' }}>
            + สร้างวิดีโอใหม่
          </button>
        </div>

        {/* Stats */}
        <div className="grid grid-cols-4 gap-4 mb-8">
          {MOCK_STATS.map((s) => (
            <div key={s.label}
                 className="p-5 rounded-2xl border border-gray-800"
                 style={{ background: 'rgba(255,255,255,0.03)' }}>
              <div className="text-2xl mb-2">{s.icon}</div>
              <div className="text-2xl font-bold">{s.value} <span className="text-sm text-gray-500 font-normal">{s.unit}</span></div>
              <div className="text-sm text-gray-500 mt-1">{s.label}</div>
            </div>
          ))}
        </div>

        {/* Projects Table */}
        <div className="rounded-2xl border border-gray-800 overflow-hidden"
             style={{ background: 'rgba(255,255,255,0.02)' }}>
          <div className="px-6 py-4 border-b border-gray-800 flex items-center justify-between">
            <h2 className="font-semibold">โปรเจกต์ล่าสุด</h2>
            <span className="text-xs text-gray-500">DEMO DATA</span>
          </div>
          <table className="w-full">
            <thead>
              <tr className="text-left text-sm text-gray-500 border-b border-gray-800">
                <th className="px-6 py-3">ชื่อโปรเจกต์</th>
                <th className="px-6 py-3">สถานะ</th>
                <th className="px-6 py-3">วันที่สร้าง</th>
                <th className="px-6 py-3">Actions</th>
              </tr>
            </thead>
            <tbody>
              {MOCK_PROJECTS.map((p) => (
                <tr key={p.id} className="border-b border-gray-800/50 hover:bg-white/5 transition-colors">
                  <td className="px-6 py-4 font-medium">{p.title}</td>
                  <td className="px-6 py-4">
                    <span className={`text-xs px-2 py-1 rounded-full ${STATUS_STYLE[p.status]}`}>
                      {STATUS_LABEL[p.status]}
                    </span>
                  </td>
                  <td className="px-6 py-4 text-gray-500 text-sm">{p.created}</td>
                  <td className="px-6 py-4">
                    <button className="text-xs text-purple-400 hover:underline mr-3">ดู</button>
                    <button className="text-xs text-gray-500 hover:underline">ลบ</button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>

        {/* Phase roadmap */}
        <div className="mt-8 p-5 rounded-2xl border border-purple-900/50"
             style={{ background: 'rgba(108,71,255,0.05)' }}>
          <p className="text-sm text-purple-400 font-medium mb-2">🚧 Roadmap</p>
          <div className="flex gap-6 text-sm">
            <span className="text-green-400">✅ Phase 1: Foundation & Auth</span>
            <span className="text-gray-500">⏳ Phase 2: AI Pipeline (TTS + Subtitle)</span>
            <span className="text-gray-500">⏳ Phase 3: Video Render & Export</span>
          </div>
        </div>
      </div>
    </div>
  );
}
