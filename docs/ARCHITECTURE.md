# GRC Consultant OS — Architecture

## Product

**GRC Consultant OS** is a consultant-operated cybersecurity GRC platform.

Tagline: *From Enterprise Discovery to Cybersecurity Governance, Risk and Compliance.*

Primary user: an independent cybersecurity consultant managing multi-client engagements. Client employees do not self-serve GRC inside this product in the initial release.

## Guiding principles

1. **Consultant-operated** — the consultant owns the engagement lifecycle.
2. **Engagement isolation** — client data never mixes across engagements/clients.
3. **Evidence before claims** — questionnaire answers do not prove control implementation.
4. **Human approval for AI** — AI suggestions never become official findings automatically.
5. **Laravel as business engine** — Python handles AI and advanced document/report processing.
6. **Phase-gated delivery** — build one phase at a time; no fake UI.

## High-level topology

```
┌─────────────┐     ┌──────────────┐     ┌─────────────────┐
│  React SPA  │────▶│  Nginx       │────▶│  Laravel API    │
│  (Vite/TS)  │     │  reverse     │     │  (Sanctum/RBAC) │
└─────────────┘     │  proxy       │     └────────┬────────┘
                    └──────────────┘              │
                           │                      ├── PostgreSQL
                           │                      ├── Redis (cache/queues)
                           │                      ├── MinIO (private objects)
                           └──────────────────────┼── FastAPI AI service
                                                  └── Report workers (Python)
```

## Repository structure

```
/
├── backend/                 # Laravel 11 API
├── frontend/                # React + Vite + TypeScript
├── ai-service/              # FastAPI (Phase 8+)
├── infra/
│   ├── nginx/
│   └── postgres/
├── docs/
├── scripts/
├── docker-compose.yml
├── README.md
└── DEVELOPMENT_STATUS.md
```

## Core domain model

```
User (consultant)
  └── Client (enterprise)
        └── Engagement (consulting mission)
              ├── Assessment
              ├── Questionnaire / Response
              ├── Asset
              ├── Evidence / Document
              ├── Risk
              ├── Control Assessment
              ├── Policy
              ├── Audit / Finding
              ├── Corrective Action
              ├── Maturity Assessment
              └── Report / Snapshot
```

Every engagement-scoped record must carry reliable `client_id` and `engagement_id` ownership. Authorization verifies ownership server-side via policies — never trust client-supplied IDs alone.

## Frontend architecture

- React Router for navigation
- TanStack Query for server state
- React Hook Form + Zod for forms
- shadcn/ui + Tailwind for UI
- Apache ECharts for analytics (Phase 7)
- Collapsible sidebar + top bar (engagement selector, search, theme, profile)

## Backend architecture

- REST API under `/api/v1`
- Laravel Sanctum for SPA/token auth
- Form Requests for validation
- Policies/Gates for authorization
- API Resources for response shaping
- Queues for reports, AI jobs, notifications
- UUID primary keys throughout

## Security posture (foundation)

- Password hashing (bcrypt/argon2)
- RBAC (roles + permissions)
- Server-side ownership checks
- Rate limiting on auth endpoints
- Private MinIO buckets; short-lived signed URLs
- Audit logging for critical mutations
- Secrets via environment variables only

## Deployment (development)

Docker Compose services:

| Service    | Role                          |
|------------|-------------------------------|
| nginx      | Reverse proxy                 |
| frontend   | Vite/React (dev or static)    |
| backend    | Laravel PHP-FPM / artisan     |
| postgres   | Primary database              |
| redis      | Cache, queues, sessions       |
| minio      | Private object storage        |
| ai-service | FastAPI (stub until Phase 8)  |
| mailpit    | Local email capture           |

## Phased delivery

See `docs/DEVELOPMENT_ROADMAP.md`. Current focus: **Phase 0 foundation + Phase 1 core workspace**.

## Non-goals (initial version)

- Kubernetes
- Multi-tenant SaaS self-service for enterprises
- Offline PWA sync (Phase 10)
- Prometheus/Grafana (later)
- Automatic certification/legal compliance claims
