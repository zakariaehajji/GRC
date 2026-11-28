# GRC Consultant OS

**From Enterprise Discovery to Cybersecurity Governance, Risk and Compliance.**

Consultant-operated cybersecurity GRC platform for multi-client engagements.

## Status

Initial full platform (**v1.0.0**) across Phases 0–10 foundation scope.

See `DEVELOPMENT_STATUS.md`.

## Stack

- Frontend: React + TypeScript + Vite + Tailwind
- Backend: Laravel API + Sanctum + PostgreSQL-ready UUID schema
- AI/Reports: FastAPI + ReportLab + python-docx + openpyxl
- Infra: Docker Compose (Postgres, Redis, MinIO, Nginx, Mailpit)

## Quick start

```bash
# Backend
cd backend
composer install
php artisan migrate:fresh --seed
php artisan serve

# Frontend
cd frontend
npm install
npm run dev

# Optional AI/report renderer
cd ai-service
pip install -r requirements.txt
uvicorn app.main:app --reload --port 8100
```

- UI: http://localhost:5173
- API: http://localhost:8000/api/v1

### Demo users

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@grc.local | ChangeMe!Admin123 |
| Consultant | consultant@grc.local | ChangeMe!Consult123 |
| Viewer | viewer@grc.local | ChangeMe!Viewer123 |
| Field M1 — Project Manager | field.pm@grc.local | ChangeMe!Field123 |
| Field M2 — Asset Manager | field.assets@grc.local | ChangeMe!Field123 |
| Field M3 — Security Auditor | field.auditor@grc.local | ChangeMe!Field123 |
| Field M4 — Risk Manager | field.risk@grc.local | ChangeMe!Field123 |
| Field M5 — Compliance Officer | field.compliance@grc.local | ChangeMe!Field123 |

## Docker

```bash
docker compose up --build
docker compose --profile ai up --build
```

See [docs/DEPLOY.md](docs/DEPLOY.md) for laptop, MinIO evidence, and VPS steps.

### Field team (mobile web)

CES ESIAI 5-person playbook: open `/field/login` on phones. See [docs/FIELD_WORK.md](docs/FIELD_WORK.md).

## Important notes

- Framework seeds are labeled **`[DEMO — NOT OFFICIAL]`**. Never present them as licensed ISO/NIST/CIS text.
- Evidence uses private local disk or MinIO (`EVIDENCE_DISK=s3`) with short-lived signed download URLs.
- Change demo passwords via `DEMO_*_PASSWORD` before any real client data.
- AI suggestions require human review and never auto-create findings.
- Questionnaire answers do not prove control implementation.
- Compliance percentages are implementation metrics, not certification claims.

## Tests

```bash
cd backend && php artisan test
php scripts/smoke_engagement.php
php scripts/audit_soft_deletes.php
cd frontend && npm run build
```
