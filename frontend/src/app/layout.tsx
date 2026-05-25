import type { Metadata } from 'next';
import './globals.css';

export const metadata: Metadata = {
  title: 'HyperShorts — Thai AI Video Platform',
  description: 'สร้างวิดีโอไทย AI อัตโนมัติ สำหรับ TikTok, Reels, Shorts',
};

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="th">
      <body className="bg-gray-950 text-white antialiased">{children}</body>
    </html>
  );
}
