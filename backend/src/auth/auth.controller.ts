// ── Auth Controller (DEMO) ────────────────────────────────
import { Controller, Post, Body, Get, UseGuards, Request } from '@nestjs/common';
import { AuthService } from './auth.service';
import { JwtAuthGuard } from '../common/guards/jwt-auth.guard';

// DTOs
class LoginDto {
  email: string;
  password: string;
  tenantSlug: string;
}

class RegisterDto {
  tenantName: string;
  email: string;
  password: string;
  name: string;
}

@Controller('auth')
export class AuthController {
  constructor(private authService: AuthService) {}

  // POST /api/v1/auth/login
  @Post('login')
  async login(@Body() dto: LoginDto) {
    // DEMO: returns mock JWT token
    return this.authService.login(dto);
  }

  // POST /api/v1/auth/register
  @Post('register')
  async register(@Body() dto: RegisterDto) {
    // DEMO: creates new tenant + owner user
    return this.authService.register(dto);
  }

  // GET /api/v1/auth/me
  @UseGuards(JwtAuthGuard)
  @Get('me')
  getMe(@Request() req) {
    return req.user;
  }
}
