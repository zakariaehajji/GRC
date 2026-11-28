# GRC Consultant OS — API Design

Base URL (development): `http://localhost/api/v1`

Authentication: Laravel Sanctum (SPA cookie session + optional bearer tokens).

## Conventions

- JSON request/response bodies
- UUID path parameters
- Pagination: `?page=1&per_page=20`
- Search: `?search=`
- Sort: `?sort=created_at&direction=desc`
- Filters: resource-specific query params
- Validation errors: `422` with `{ message, errors: { field: [...] } }`
- Unauthorized: `401` / Forbidden: `403` / Not found: `404`

## Envelope (list)

```json
{
  "data": [],
  "meta": {
    "current_page": 1,
    "per_page": 20,
    "total": 0,
    "last_page": 1
  }
}
```

## Phase 1 endpoints

### Auth

| Method | Path | Description |
|--------|------|-------------|
| POST | `/auth/login` | Login (email/password) |
| POST | `/auth/logout` | Logout |
| GET | `/auth/me` | Current user + roles/permissions |
| POST | `/auth/register` | Disabled in production; available in local seed flows only if enabled |

### Clients

| Method | Path | Description |
|--------|------|-------------|
| GET | `/clients` | List/search/filter |
| POST | `/clients` | Create |
| GET | `/clients/{client}` | Show |
| PUT/PATCH | `/clients/{client}` | Update |
| DELETE | `/clients/{client}` | Soft-delete / archive |
| POST | `/clients/{client}/archive` | Archive |
| POST | `/clients/{client}/restore` | Restore |
| GET | `/clients/{client}/engagements` | Engagement history |
| GET | `/clients/{client}/contacts` | List contacts |
| POST | `/clients/{client}/contacts` | Add contact |
| PUT | `/clients/{client}/contacts/{contact}` | Update contact |
| DELETE | `/clients/{client}/contacts/{contact}` | Remove contact |

### Engagements

| Method | Path | Description |
|--------|------|-------------|
| GET | `/engagements` | List (optional `client_id`) |
| POST | `/engagements` | Create |
| GET | `/engagements/{engagement}` | Show |
| PUT/PATCH | `/engagements/{engagement}` | Update |
| DELETE | `/engagements/{engagement}` | Soft-delete |
| GET | `/engagements/{engagement}/dashboard` | Engagement KPIs (Phase 1 basics) |
| GET | `/engagements/{engagement}/milestones` | List milestones |
| POST | `/engagements/{engagement}/milestones` | Add milestone |
| PUT | `/engagements/{engagement}/milestones/{milestone}` | Update |
| DELETE | `/engagements/{engagement}/milestones/{milestone}` | Delete |
| GET | `/engagements/{engagement}/stakeholders` | List |
| POST | `/engagements/{engagement}/stakeholders` | Add |
| PUT | `/engagements/{engagement}/stakeholders/{stakeholder}` | Update |
| DELETE | `/engagements/{engagement}/stakeholders/{stakeholder}` | Delete |

### Dashboard

| Method | Path | Description |
|--------|------|-------------|
| GET | `/dashboard/overview` | Consultant-wide KPIs (authorized clients only) |

### Health

| Method | Path | Description |
|--------|------|-------------|
| GET | `/health` | Liveness |

## Authorization

- All mutating routes require authentication.
- Client/engagement policies enforce ownership and role permissions (`clients.view`, `clients.manage`, `engagements.view`, `engagements.manage`, etc.).
- Changing a path UUID must not grant access to another client's data.

## OpenAPI

OpenAPI generation is planned via `l5-swagger` or Scribble once Phase 1 endpoints stabilize. Until then this document is the contract.
