// ── Auth Service (DEMO) ───────────────────────────────────
import { Injectable, UnauthorizedException } from '@nestjs/common';
import { JwtService } from '@nestjs/jwt';

@Injectable()
export class AuthService {
  constructor(private jwtService: JwtService) {}

  async login(dto: { email: string; password: string; tenantSlug: string }) {
    // DEMO: mock login — replace with real DB lookup in production
    if (dto.email === 'admin@demo.com' && dto.password === 'demo1234') {
      const payload = {
        sub: '22222222-2222-2222-2222-222222222222',
        email: dto.email,
        tenantId: '11111111-1111-1111-1111-111111111111',
        tenantSlug: dto.tenantSlug,
        role: 'owner',
      };
      return {
        access_token: this.jwtService.sign(payload),
        user: { email: dto.email, name: 'Admin Demo', role: 'owner' },
        tenant: { slug: dto.tenantSlug, name: 'Demo Company' },
      };
    }
    throw new UnauthorizedException('Invalid credentials');
  }

  async register(dto: { tenantName: string; email: string; password: string; name: string }) {
    // DEMO: mock register — returns placeholder response
    return {
      message: 'Tenant & user created (DEMO)',
      tenant: { name: dto.tenantName, slug: dto.tenantName.toLowerCase().replace(/\s+/g, '-') },
      user: { email: dto.email, name: dto.name, role: 'owner' },
    };
  }
}
