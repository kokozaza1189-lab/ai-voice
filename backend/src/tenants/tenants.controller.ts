// ── Tenants Controller (DEMO) ─────────────────────────────
import { Controller, Get, UseGuards, Request } from '@nestjs/common';
import { JwtAuthGuard } from '../common/guards/jwt-auth.guard';

@Controller('tenants')
@UseGuards(JwtAuthGuard)
export class TenantsController {
  // GET /api/v1/tenants/me
  @Get('me')
  getMyTenant(@Request() req) {
    // DEMO: returns mock tenant data
    return {
      id: req.user.tenantId,
      slug: req.user.tenantSlug,
      name: 'Demo Company',
      plan: 'pro',
      status: 'active',
      usage: {
        videos_this_month: 12,
        video_quota: 100,
        storage_used_gb: 2.4,
        storage_gb: 20,
        users: 3,
        max_users: 10,
      },
    };
  }
}
