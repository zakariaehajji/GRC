# GRC Consultant OS — Database Design

## Engine

- PostgreSQL 16+
- UUID primary keys (`uuid` / `gen_random_uuid()`)
- Foreign key constraints
- Soft deletes where appropriate (`deleted_at`)
- Explicit indexes on foreign keys and common filters
- Transactions for multi-record writes

## Conventions

| Rule | Detail |
|------|--------|
| PKs | `id uuid PRIMARY KEY DEFAULT gen_random_uuid()` |
| Timestamps | `created_at`, `updated_at` |
| Soft delete | Clients, engagements, assets, documents, policies |
| Ownership | Engagement-scoped tables include `client_id` + `engagement_id` |
| Audit | Critical mutations also written to `audit_logs` |

## Phase 1 schema (implemented)

### Authentication & RBAC

- `users` — consultants and future staff
- `roles` — named roles (`admin`, `consultant`, `viewer`)
- `permissions` — granular permission keys
- `role_permissions` — M:N
- `user_roles` — M:N
- `personal_access_tokens` — Sanctum

### Clients

- `clients` — enterprise receiving services
- `client_contacts` — people at the client
- `departments` — org units (scaffold; expanded Phase 2)
- `locations` — sites (scaffold; expanded Phase 2)

### Engagements

- `engagements` — consulting missions
- `engagement_stakeholders` — named stakeholders
- `engagement_milestones` — progress milestones
- `engagement_frameworks` — selected frameworks (FK ready for Phase 4)

### System

- `audit_logs` — who/what/when for critical ops
- `notifications` — Laravel notifications table
- `settings` — key/value configuration

## Phase 1 table details

### users

| Column | Type | Notes |
|--------|------|-------|
| id | uuid PK | |
| name | string | |
| email | string unique | |
| email_verified_at | timestamp nullable | |
| password | string | hashed |
| mfa_enabled | boolean default false | Phase 1 flag; MFA flow Phase 10 |
| mfa_secret | text nullable | encrypted at rest later |
| status | string | active / disabled |
| last_login_at | timestamp nullable | |
| remember_token | string nullable | |
| created_at / updated_at / deleted_at | | |

### clients

| Column | Type | Notes |
|--------|------|-------|
| id | uuid PK | |
| company_name | string | required |
| legal_name | string nullable | |
| industry | string nullable | |
| country | string nullable | |
| city | string nullable | |
| address | text nullable | |
| website | string nullable | |
| company_size | string nullable | |
| employee_count | integer nullable | |
| main_contact_name | string nullable | |
| email | string nullable | |
| telephone | string nullable | |
| description | text nullable | |
| business_activities | text nullable | |
| status | string | active / archived |
| created_by | uuid FK → users | |
| created_at / updated_at / deleted_at | | |

Indexes: `(company_name)`, `(status)`, `(created_by)`

### engagements

| Column | Type | Notes |
|--------|------|-------|
| id | uuid PK | |
| client_id | uuid FK | required |
| reference | string unique | e.g. ENG-2026-0001 |
| title | string | |
| engagement_type | string | |
| description | text nullable | |
| objectives | text nullable | |
| scope | text nullable | |
| exclusions | text nullable | |
| start_date | date nullable | |
| expected_end_date | date nullable | |
| actual_end_date | date nullable | |
| consultant_id | uuid FK → users | |
| methodology | text nullable | |
| status | string | draft…archived |
| created_by | uuid FK → users | |
| created_at / updated_at / deleted_at | | |

Statuses: `draft`, `planning`, `in_progress`, `under_review`, `awaiting_client_validation`, `completed`, `archived`

Indexes: `(client_id)`, `(status)`, `(consultant_id)`, `(reference)`

## Future tables (documented, not yet migrated)

See master prompt §23 for full inventory:

Questionnaires, assets, evidence, frameworks, compliance, risk, governance, audits, actions, maturity, reporting, AI jobs.

These are introduced in Phases 2–9 with dedicated migrations.

## Isolation rules

1. Every query for engagement data filters by authorized ownership.
2. Policies resolve `engagement → client` and verify the acting user may access that client/engagement.
3. Soft-deleted clients/engagements remain hidden from default queries.
4. Cross-client aggregation on dashboards never returns another client's confidential records to an unauthorized user.

## Seed data (development only)

- Admin user + consultant user
- Roles/permissions
- Sample clients and engagements for demos

Never seed fake production data.
