// ── App Module (DEMO) ─────────────────────────────────────
import { Module } from '@nestjs/common';
import { TypeOrmModule } from '@nestjs/typeorm';
import { JwtModule } from '@nestjs/jwt';
import { AuthModule } from './auth/auth.module';
import { TenantsModule } from './tenants/tenants.module';
import { UsersModule } from './users/users.module';

@Module({
  imports: [
    // ── MySQL via MAMP ─────────────────────────────────
    TypeOrmModule.forRoot({
      type: 'mysql',
      host: 'localhost',
      port: 3306,
      username: 'root',
      password: 'root',
      database: 'ai-voice',
      entities: [__dirname + '/**/*.entity{.ts,.js}'],
      synchronize: false,        // ใช้ schema.sql แทน
      logging: true,
    }),

    // ── Feature Modules ────────────────────────────────
    AuthModule,
    TenantsModule,
    UsersModule,
  ],
})
export class AppModule {}
