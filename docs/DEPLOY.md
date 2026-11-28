# GRC Consultant OS — Deployment

## Laptop / demo (Docker Compose)

```bash
docker compose up --build
# Optional AI/report renderer:
docker compose --profile ai up --build
```

Services:

| Service | Port | Notes |
|---------|------|-------|
| Nginx gateway | 8080 | Proxies UI + API |
| Frontend (Vite) | 5173 | Dev server |
| Backend (Laravel) | 8000 | Inside compose |
| Postgres | 5432 | `grc` / `grc_secret` |
| Redis | 6379 | Cache/queue/session |
| MinIO API | 9000 | Evidence bucket `grc-evidence` |
| MinIO console | 9001 | `grcminio` / `grcminio_secret` |
| Mailpit | 8025 | Dev mail UI |
| AI service | 8100 | Profile `ai` |

Compose sets `FILESYSTEM_DISK=s3` and MinIO credentials on the backend. Evidence downloads return **10-minute signed URLs**; `AWS_PUBLIC_URL` must be browser-reachable (`http://localhost:9000` on the host).

Healthchecks: Postgres, Redis, and MinIO. Backend waits for healthy Postgres/Redis before migrate/seed.

## Host-local without full stack

```bash
# Infra only
docker compose up -d postgres redis minio minio-init mailpit

cd backend
cp .env.example .env   # set DB_*, EVIDENCE_DISK=s3, AWS_*
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve --port=8001

cd frontend
npm install
npm run dev
```

## VPS production outline

1. Provision Ubuntu 22.04+ with Docker or Nginx + PHP-FPM 8.3 + Postgres 16 + Redis + MinIO.
2. Clone the repo; set production `.env`:
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://api.example.com`
   - Strong `APP_KEY`, DB, Redis, and MinIO/AWS secrets
   - `FRONTEND_URL` + `CORS_ALLOWED_ORIGINS` locked to the SPA origin
   - `EVIDENCE_DISK=s3`, private bucket, no public ACLs
   - `DEMO_*_PASSWORD` overrides (or disable `DemoDataSeeder` in production)
3. Terminate TLS at Nginx/Caddy (`SESSION_SECURE_COOKIE=true`).
4. Run `php artisan migrate --force`, `php artisan config:cache`, `php artisan route:cache`.
5. Serve the frontend build (`npm run build`) from Nginx or object storage.
6. Optional: `docker compose --profile ai` behind an internal network; set `INTERNAL_API_TOKEN`.

## Smoke check after deploy

```bash
php scripts/smoke_engagement.php
curl -s https://api.example.com/api/v1/health
```

## Security checklist

- [ ] Change all demo passwords / do not seed demo users in production
- [ ] HTTPS only; HSTS at the edge
- [ ] CORS allowlist = SPA origin only
- [ ] MinIO bucket private; rotate access keys
- [ ] Backups for Postgres + MinIO
- [ ] MFA (flag present; full flow still Phase 10)
