// ── Register Page (DEMO) ──────────────────────────────────
'use client';
import { useState } from 'react';
import Link from 'next/link';
import { useRouter } from 'next/navigation';

export default function RegisterPage() {
  const router = useRouter();
  const [form, setForm] = useState({ tenantName: '', name: '', email: '', password: '' });
  const [loading, setLoading] = useState(false);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoading(true);
    try {
      // DEMO: call NestJS register API
      const res = await fetch('http://localhost:3001/api/v1/auth/register', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(form),
      });
      if (!res.ok) throw new Error();
      router.push('/login');
    } catch {
      alert('เกิดข้อผิดพลาด กรุณาลองใหม่');
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="min-h-screen flex items-center justify-center px-4"
         style={{ background: 'linear-gradient(135deg, #0a0a0f 0%, #13001a 100%)' }}>
      <div className="w-full max-w-sm">
        <div className="text-center mb-8">
          <div className="inline-flex w-12 h-12 rounded-2xl items-center justify-center text-2xl mb-3"
               style={{ background: 'linear-gradient(135deg, #6c47ff, #ff47a3)' }}>⚡</div>
          <h1 className="text-2xl font-bold">สมัครใช้งาน</h1>
          <p className="text-gray-500 text-sm mt-1">ทดลองใช้ฟรี 14 วัน</p>
        </div>

        <form onSubmit={handleSubmit} className="space-y-4">
          {[
            { key: 'tenantName', label: 'ชื่อบริษัท / Workspace', placeholder: 'บริษัท ABC จำกัด' },
            { key: 'name',       label: 'ชื่อของคุณ',              placeholder: 'สมชาย ใจดี' },
            { key: 'email',      label: 'อีเมล',                   placeholder: 'you@company.com' },
            { key: 'password',   label: 'รหัสผ่าน',                placeholder: '8+ ตัวอักษร' },
          ].map(({ key, label, placeholder }) => (
            <div key={key}>
              <label className="block text-sm text-gray-400 mb-1">{label}</label>
              <input
                type={key === 'password' ? 'password' : 'text'}
                value={(form as any)[key]}
                onChange={e => setForm({ ...form, [key]: e.target.value })}
                placeholder={placeholder}
                required
                className="w-full px-4 py-3 rounded-xl bg-gray-900 border border-gray-700 text-white focus:border-purple-500 outline-none"
              />
            </div>
          ))}

          <button
            type="submit"
            disabled={loading}
            className="w-full py-3 rounded-xl font-semibold text-white disabled:opacity-50"
            style={{ background: 'linear-gradient(135deg, #6c47ff, #ff47a3)' }}>
            {loading ? 'กำลังสร้างบัญชี...' : 'สร้างบัญชีฟรี'}
          </button>
        </form>

        <p className="text-center text-gray-500 text-sm mt-6">
          มีบัญชีแล้ว?{' '}
          <Link href="/login" className="text-purple-400 hover:underline">เข้าสู่ระบบ</Link>
        </p>
      </div>
    </div>
  );
}
