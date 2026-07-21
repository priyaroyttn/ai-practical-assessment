# API Contract

HTTP API for the Support Ticket Management System. Includes **JSON:API** (Drupal core) for
entity CRUD and **custom routes** for guarded status transitions and UI-adjacent list/search.

**Base URL:** `https://{site-host}` (local example: `https://support-ticket.ddev.site`)

**Authentication:** Session cookie (browser) or appropriate Drupal auth for API clients.
All endpoints require an authenticated user with the relevant permission unless noted.

**Content types:**
- JSON:API: `application/vnd.api+json`
- Custom REST: `application/json`

---

## 1. List tickets

| Property | Value |
|----------|-------|
| **Method** | `GET` |
| **Path (JSON:API)** | `/jsonapi/support_ticket/ticket` |
| **Path (UI)** | `/support-tickets` |
| **Purpose** | Return all tickets the current user may view |

### Query parameters (JSON:API)

| Param | Example | Purpose |
|-------|---------|---------|
| `page[offset]` | `0` | Pagination offset |
| `page[limit]` | `25` | Page size |
| `sort` | `-changed` | Sort by updatedAt descending |
| `filter[status]` | `Open` | Filter by status (JSON:API filter plugin) |

### Request JSON

None (GET).

### Response JSON (JSON:API — 200)

```json
{
  "jsonapi": { "version": "1.0" },
  "data": [
    {
      "type": "support_ticket--ticket",
      "id": "1",
      "attributes": {
        "title": "Login page returns 500",
        "description": "Users cannot log in since yesterday.",
        "priority": "High",
        "status": "Open",
        "created": "2026-07-20T10:00:00+00:00",
        "changed": "2026-07-20T10:00:00+00:00"
      },
      "relationships": {
        "assigned_to": { "data": { "type": "user--user", "id": "2" } },
        "created_by": { "data": { "type": "user--user", "id": "1" } }
      }
    }
  ],
  "links": { "self": "/jsonapi/support_ticket/ticket" }
}
```

### Validation rules

- Caller must have `view support tickets` permission.

### Error responses

| Status | When |
|--------|------|
| `401` | Not authenticated |
| `403` | Authenticated but forbidden |

---

## 2. Ticket detail

| Property | Value |
|----------|-------|
| **Method** | `GET` |
| **Path (JSON:API)** | `/jsonapi/support_ticket/ticket/{uuid}` |
| **Path (UI)** | `/support-ticket/{ticket}` |
| **Purpose** | Return one ticket with all fields |

### Request JSON

None (GET).

### Response JSON (JSON:API — 200)

```json
{
  "data": {
    "type": "support_ticket--ticket",
    "id": "1",
    "attributes": {
      "title": "Login page returns 500",
      "description": "Users cannot log in since yesterday.",
      "priority": "High",
      "status": "In Progress",
      "created": "2026-07-20T10:00:00+00:00",
      "changed": "2026-07-21T08:30:00+00:00"
    },
    "relationships": {
      "assigned_to": { "data": { "type": "user--user", "id": "2" } },
      "created_by": { "data": { "type": "user--user", "id": "1" } }
    }
  }
}
```

Include related comments via:

`GET /jsonapi/support_ticket/ticket_comment?filter[ticket_id]={uuid}`

### Validation rules

- Ticket must exist.
- Caller must have `view support tickets`.

### Error responses

| Status | When |
|--------|------|
| `404` | Ticket UUID/ID not found |
| `403` | Access denied |

---

## 3. Create ticket

| Property | Value |
|----------|-------|
| **Method** | `POST` |
| **Path (JSON:API)** | `/jsonapi/support_ticket/ticket` |
| **Path (UI)** | `POST /support-ticket/add` (form) |
| **Purpose** | Create a new ticket with status `Open` |

### Request JSON (JSON:API)

```json
{
  "data": {
    "type": "support_ticket--ticket",
    "attributes": {
      "title": "Payment gateway timeout",
      "description": "Checkout fails after 30 seconds on production.",
      "priority": "Critical"
    },
    "relationships": {
      "assigned_to": { "data": { "type": "user--user", "id": "2" } }
    }
  }
}
```

Note: `status` is omitted; server sets `Open`. `created_by` set from current user.

### Response JSON (201)

```json
{
  "data": {
    "type": "support_ticket--ticket",
    "id": "7",
    "attributes": {
      "title": "Payment gateway timeout",
      "description": "Checkout fails after 30 seconds on production.",
      "priority": "Critical",
      "status": "Open",
      "created": "2026-07-21T09:00:00+00:00",
      "changed": "2026-07-21T09:00:00+00:00"
    }
  }
}
```

### Validation rules

| Rule | Error if violated |
|------|-------------------|
| `title` non-empty | Field error |
| `description` non-empty | Field error |
| `priority` ∈ {Low, Medium, High, Critical} | Field error |
| `assigned_to` references existing user or omitted | Field error |
| Permission `create support tickets` | 403 |

### Error responses

| Status | Body (example) |
|--------|----------------|
| `400` | JSON:API `errors` array with `source.pointer` per field |
| `403` | `{"errors":[{"title":"Forbidden"}]}` |

---

## 4. Update ticket

| Property | Value |
|----------|-------|
| **Method** | `PATCH` |
| **Path (JSON:API)** | `/jsonapi/support_ticket/ticket/{uuid}` |
| **Path (UI)** | `POST /support-ticket/{ticket}/edit` (form) |
| **Purpose** | Update title, description, priority, assignedTo |

### Request JSON

```json
{
  "data": {
    "type": "support_ticket--ticket",
    "id": "1",
    "attributes": {
      "title": "Login page returns 500 — updated",
      "priority": "Medium"
    },
    "relationships": {
      "assigned_to": { "data": { "type": "user--user", "id": "3" } }
    }
  }
}
```

**Do not** change `status` via this endpoint — use transition endpoint (section 5).

### Response JSON (200)

Updated ticket resource (same shape as detail).

### Validation rules

| Rule | Error if violated |
|------|-------------------|
| Same field rules as create | 400 field errors |
| `assigned_to` must be valid user or null | 400 |
| `status` change in PATCH rejected or ignored | 422 if status change attempted |
| Permission `edit support tickets` | 403 |

### Error responses

| Status | When |
|--------|------|
| `400` | Validation failure |
| `404` | Ticket not found |
| `403` | Forbidden |

---

## 5. Transition status

| Property | Value |
|----------|-------|
| **Method** | `POST` |
| **Path** | `/api/support-ticket/{ticket}/transition` |
| **Path (UI)** | `POST /support-ticket/{ticket}/transition` (form) |
| **Purpose** | Move ticket to the next allowed status via state machine |

`{ticket}` is the numeric ticket ID (or UUID — pick one, document in routing; ID shown here).

### Request JSON

```json
{
  "to": "In Progress"
}
```

### Response JSON (200)

```json
{
  "ticket": {
    "id": 1,
    "title": "Login page returns 500",
    "status": "In Progress",
    "priority": "High",
    "assignedTo": 2,
    "createdBy": 1,
    "createdAt": "2026-07-20T10:00:00+00:00",
    "updatedAt": "2026-07-21T09:15:00+00:00"
  }
}
```

### Validation rules

| Rule | Error if violated |
|------|-------------------|
| `to` is a valid status string | 400 |
| Transition allowed by state machine (`from` → `to`) | 422 |
| Ticket exists | 404 |
| Permission `transition support ticket status` | 403 |

### Error responses

| Status | Body (example) |
|--------|----------------|
| `422` | `{"error": "Cannot transition from Open to Closed"}` |
| `400` | `{"error": "Missing or invalid \"to\" status"}` |
| `404` | `{"error": "Ticket not found"}` |
| `403` | `{"error": "Access denied"}` |

---

## 6. Add comment

| Property | Value |
|----------|-------|
| **Method** | `POST` |
| **Path (JSON:API)** | `/jsonapi/support_ticket/ticket_comment` |
| **Path (UI)** | `POST /support-ticket/{ticket}/comment` (form) |
| **Purpose** | Add a comment to a ticket |

### Request JSON (JSON:API)

```json
{
  "data": {
    "type": "support_ticket--ticket_comment",
    "attributes": {
      "message": "Reproduced on staging. Escalating to infra."
    },
    "relationships": {
      "ticket_id": { "data": { "type": "support_ticket--ticket", "id": "1" } }
    }
  }
}
```

`created_by` set from current user server-side.

### Response JSON (201)

```json
{
  "data": {
    "type": "support_ticket--ticket_comment",
    "id": "12",
    "attributes": {
      "message": "Reproduced on staging. Escalating to infra.",
      "created": "2026-07-21T09:20:00+00:00"
    },
    "relationships": {
      "ticket_id": { "data": { "type": "support_ticket--ticket", "id": "1" } },
      "created_by": { "data": { "type": "user--user", "id": "2" } }
    }
  }
}
```

### Validation rules

| Rule | Error if violated |
|------|-------------------|
| `message` non-empty | 400 |
| `ticket_id` references existing ticket | 404 |
| Permission `add support ticket comments` | 403 |

### Error responses

| Status | When |
|--------|------|
| `400` | Empty message |
| `404` | Ticket not found |
| `403` | Forbidden |

---

## 7. Search + filter

| Property | Value |
|----------|-------|
| **Method** | `GET` |
| **Path (UI)** | `/support-tickets?keyword={q}&status={status}` |
| **Path (JSON:API)** | `/jsonapi/support_ticket/ticket` with filters (see below) |
| **Purpose** | Find tickets by keyword and/or status |

### Query parameters (UI route)

| Param | Required | Example | Purpose |
|-------|----------|---------|---------|
| `keyword` | no | `login` | Match title or description (CONTAINS) |
| `status` | no | `Open` | Exact status match; omit for all |

### Query parameters (JSON:API alternative)

```
GET /jsonapi/support_ticket/ticket
  ?filter[or-group][group][conjunction]=OR
  &filter[title][condition][path]=title
  &filter[title][condition][operator]=CONTAINS
  &filter[title][condition][value]=login
  &filter[status-filter][condition][path]=status
  &filter[status-filter][condition][value]=Open
```

(Exact filter syntax depends on JSON:API Extras / core filter implementation.)

### Request JSON

None (GET).

### Response JSON (200)

Same collection shape as **List tickets**. Empty `data: []` when no matches (not an error).

### Validation rules

| Rule | Error if violated |
|------|-------------------|
| `status` if provided must be valid enum value | 400 |
| Permission `view support tickets` | 403 |

### Error responses

| Status | When |
|--------|------|
| `400` | Invalid status filter value |
| `403` | Forbidden |

---

## Common error envelope (JSON:API)

```json
{
  "errors": [
    {
      "status": "400",
      "title": "Unprocessable Entity",
      "detail": "Title field is required.",
      "source": { "pointer": "/data/attributes/title" }
    }
  ]
}
```

---

## Permission matrix

| Endpoint | Permission |
|----------|------------|
| List / detail / search | `view support tickets` |
| Create | `create support tickets` |
| Update | `edit support tickets` |
| Transition | `transition support ticket status` |
| Add comment | `add support ticket comments` |

---

## Versioning notes

- JSON:API field names in responses use the machine names defined on the entity (`assigned_to`
  vs `assignedTo` may differ — align implementation with this contract and update if needed).
- Custom transition endpoint is versioned implicitly with the module; no `/v1` prefix in v1.
