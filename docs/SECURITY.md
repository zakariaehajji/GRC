# GRC Consultant OS — Security

## Threat model (summary)

Primary assets: client confidential documents, interview notes, risk registers, findings, credentials.

Primary threats: cross-client data leakage, unauthorized API access, malicious uploads, credential theft, prompt injection (AI phase), offline cache exposure (Phase 10).

## Controls — Phase 0/1

| Control | Status |
|---------|--------|
| Password hashing (bcrypt) | Implemented |
| Sanctum SPA authentication | Implemented |
| RBAC (roles/permissions + policies) | Implemented |
| Server-side ownership checks | Implemented |
| Soft deletes for clients/engagements | Implemented |
| Rate limiting on login | Implemented |
| Secrets via `.env` | Implemented |
| CORS restricted to frontend origin | Implemented (`config/cors.php` + `CORS_ALLOWED_ORIGINS`) |
| Audit logging for client/engagement mutations | Implemented |
| Cross-engagement isolation tests | Implemented (`EngagementIsolationTest`) |
| Demo seed password overrides | Implemented (`DEMO_*_PASSWORD`) |
| MFA | Flag on user model; full enrollment/challenge flow Phase 10 |
| MinIO private storage + signed URLs | Implemented (`EVIDENCE_DISK=s3`, 10-minute URLs) |
| Encryption at rest (DB/disk) | Host/infra responsibility |
| Malware scanning | Phase 3+ |
| Prompt injection defenses | Phase 8 |

## Authorization rules

1. Never trust client-supplied ownership IDs without policy checks.
2. Engagement access implies access only to that engagement's client context.
3. Viewer role is read-only.
4. Admin may manage users/roles; consultants manage assigned clients/engagements.

## Data handling

- Do not log passwords, tokens, or document contents.
- Evidence files are never stored under public web roots.
- Downloads use short-lived signed URLs (S3/MinIO) or authenticated stream (local disk).
- Production: HTTPS only; secure cookies; `SESSION_SECURE_COOKIE=true`.
- Never ship default `ChangeMe!*` passwords into a production tenancy.

## Secure development

- Form Requests for all writes
- Eloquent parameterized queries (no raw user SQL)
- XSS mitigated by React escaping + CSP later
- CSRF for cookie-based Sanctum SPA flows

## Incident readiness (later)

- Audit log retention
- Backup/restore procedures
- Key rotation for Sanctum and MinIO
