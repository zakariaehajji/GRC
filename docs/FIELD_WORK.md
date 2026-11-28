# Field Work (mobile web)

Phone-first workflow for the 5-person CES ESIAI engagement team.

## Open on phone

1. Start API + UI (`php artisan serve --port=8001`, `npm run dev`)
2. On each phone browser open: `http://<your-pc-lan-ip>:5173/field/login`
3. Add to Home Screen (PWA) for app-like use
4. Switch language with **FR / ع** (French + Arabic, RTL for Arabic). Default: French.

## Team logins (default password `ChangeMe!Field123`)

| Role | Email |
|------|-------|
| GRC Project Manager | field.pm@grc.local |
| IT Asset Manager | field.assets@grc.local |
| Security Auditor | field.auditor@grc.local |
| Risk Manager | field.risk@grc.local |
| Compliance Officer | field.compliance@grc.local |

## How a day works

1. System is on **Day N** for engagement `ENG-YYYY-ESIAI`
2. Each member opens **Today** → sees only their role tasks
3. Open a task → read **Method** + checklist → upload **photo/file proofs**
4. Proofs also land in Evidence repository
5. Mark task **done** (requires proof when expected)
6. Open **Rapport d’étape / تقرير مرحلي** (`/field/report`) for a professional stage report (print/PDF)
7. PM opens **Team board** → when day clear → **Advance** (auto-saves the stage report)
8. Anytime: **Still needed** lists open tasks + system inputs still missing

## Playbook

7 days × 5 roles seeded in `FieldPlaybookSeeder` (kickoff → inventory → audit → risks → findings → client validation → closeout).

## After you finish a cycle

Send the PM **Still needed** export / screenshots back to the platform team — that list is what we add next into the GRC modules.
