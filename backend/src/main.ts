// ── HyperShorts Backend — Entry Point (DEMO) ─────────────
import { NestFactory } from '@nestjs/core';
import { AppModule } from './app.module';
import { ValidationPipe } from '@nestjs/common';

async function bootstrap() {
  const app = await NestFactory.create(AppModule);

  // Global prefix
  app.setGlobalPrefix('api/v1');

  // Validation
  app.useGlobalPipes(new ValidationPipe({ whitelist: true }));

  // CORS — allow Next.js frontend
  app.enableCors({ origin: 'http://localhost:3000' });

  await app.listen(3001);
  console.log('🚀 HyperShorts API running on http://localhost:3001/api/v1');
}
bootstrap();
