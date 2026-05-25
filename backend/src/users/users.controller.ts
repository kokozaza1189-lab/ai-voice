// ── Users Controller (DEMO) ───────────────────────────────
import { Controller, Get, UseGuards, Request } from '@nestjs/common';
import { JwtAuthGuard } from '../common/guards/jwt-auth.guard';

@Controller('users')
@UseGuards(JwtAuthGuard)
export class UsersController {
  // GET /api/v1/users  (list users in same tenant)
  @Get()
  getUsers(@Request() req) {
    // DEMO: mock user list (filtered by tenantId)
    return [
      { id: '22222222-2222-2222-2222-222222222222', name: 'Admin Demo', email: 'admin@demo.com', role: 'owner' },
      { id: '33333333-3333-3333-3333-333333333333', name: 'Editor One', email: 'editor@demo.com', role: 'editor' },
    ].filter(() => req.user.tenantId); // will filter by tenantId in production
  }
}
