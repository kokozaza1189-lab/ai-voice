// ── Login Page (DEMO) ─────────────────────────────────────
'use client';
import { useState } from 'react';
import Link from 'next/link';
import { useRouter } from 'next/navigation';

export default function LoginPage() {
  const router = useRouter();
  const [form, setForm] = useState({ email: 'admin@demo.com', password: 'demo1234', tenantSlug: 'demo' });
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoading(true);
    setError('');
    try {
      // DEMO: call NestJS API
      const res = await fetch('http://localhost:3001/api/v1/auth/login', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(form),
      });
      if (!res.ok) throw new Error('Login failed');
      const data = await res.json();
      localStorage.setItem('token', data.access_token);
      router.push('/dashboard');
    } catch {
      setError('อีเมลหรือรหัสผ่านไม่ถูกต้อง');
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="min-h-screen flex items-center justify-center px-4"
         style={{ background: 'linear-gradient(135deg, #0a0a0f 0%, #13001a 100%)' }}>
      <div className="w-full max-w-sm">
        {/* Logo */}
        <div className="text-center mb-8">
          <div className="inline-flex w-12 h-12 rounded-2xl items-center justify-center text-2xl mb-3"
               style={{ background: 'linear-gradient(135deg, #6c47ff, #ff47a3)' }}>⚡</div>
          <h1 className="text-2xl font-bold">เข้าสู่ระบบ</h1>
          <p className="text-gray-500 text-sm mt-1">HyperShorts Platform</p>
        </div>

        <form onSubmit={handleSubmit} className="space-y-4">
          {/* Tenant Slug */}
          <div>
            <label className="block text-sm text-gray-400 mb-1">Workspace</label>
            <input
              type="text"
              value={form.tenantSlug}
              onChange={e => setForm({ ...form, tenantSlug: e.target.value })}
              placeholder="your-company"
              className="w-full px-4 py-3 rounded-xl bg-gray-900 border border-gray-700 text-white focus:border-purple-500 outline-none"
            />
          </div>
          {/* Email */}
          <div>
            <label className="block text-sm text-gray-400 mb-1">อีเมล</label>
            <input
              type="email"
              value={form.email}
              onChange={e => setForm({ ...form, email: e.target.value })}
              className="w-full px-4 py-3 rounded-xl bg-gray-900 border border-gray-700 text-white focus:border-purple-500 outline-none"
            />
          </div>
          {/* Password */}
          <div>
            <label className="block text-sm text-gray-400 mb-1">รหัสผ่าน</label>
            <input
              type="password"
              value={form.password}
              onChange={e => setForm({ ...form, password: e.target.value })}
              className="w-full px-4 py-3 rounded-xl bg-gray-900 border border-gray-700 text-white focus:border-purple-500 outline-none"
            />
          </div>

          {error && <p className="text-red-400 text-sm">{error}</p>}

          <button
            type="submit"
            disabled={loading}
            className="w-full py-3 rounded-xl font-semibold text-white disabled:opacity-50"
            style={{ background: 'linear-gradient(135deg, #6c47ff, #ff47a3)' }}>
            {loading ? 'กำลังเข้าสู่ระบบ...' : 'เข้าสู่ระบบ'}
          </button>
        </form>

        <p className="text-center text-gray-500 text-sm mt-6">
          ยังไม่มีบัญชี?{' '}
          <Link href="/register" className="text-purple-400 hover:underline">สมัครใช้งานฟรี</Link>
        </p>
      </div>
    </div>
  );
}
