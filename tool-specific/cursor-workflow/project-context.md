# Project Context

## What this system is

A **Support Ticket Management System** built as a single Drupal 11 custom module
(`support_ticket`). It lets support staff create tickets, assign them, transition them
through a fixed lifecycle, add comments, search/filter tickets, and interact via both a
Drupal-rendered UI and a JSON:API/REST API surface. This repo is the **AI Capability
Assessment** deliverable (Project Option 1: Backend-Heavy) — the module plus documentation
artifacts, not a full Drupal site.

## Entities

| Entity | Type | Key fields |
|--------|------|------------|
| **Ticket** | Custom content entity (code-defined) | title, description, priority, status, assignedTo, createdBy, createdAt, updatedAt |
| **Comment** (`TicketComment`) | Custom content entity (code-defined) | ticketId, message, createdBy, createdAt |
| **User** | Drupal core `user` entity | Seeded via `hook_install`; referenced by `createdBy` / `assignedTo`. No custom user-management UI. |

## Ticket state machine

All status changes are validated **server-side** by `TicketStateMachine`. Invalid
transitions are rejected with a clear error in both the UI and API.

```
Open ──────────────► In Progress ──────► Resolved ──────► Closed
  │                       │
  └──────► Cancelled ◄────┘
```

Allowed transitions only:

- Open → In Progress
- In Progress → Resolved
- Resolved → Closed
- Open → Cancelled
- In Progress → Cancelled

## Tech approach

- **Module location:** `src/support_ticket/` in this repo.
- **PHP 8.3+**, Drupal 11 APIs only (no deprecated calls).
- **Persistence:** Drupal entity storage (MySQL/MariaDB via the site's DB). Schema installs
  on module enable; seed data runs in `hook_install`.
- **UI:** Drupal controllers, forms, and Twig templates with explicit empty, error, and
  success states.
- **API:** JSON:API/REST endpoints for tickets and guarded status transitions.
- **Tests:** Kernel/functional tests in the module, especially for state-machine transitions
  and field validation.

## How this repo maps to a running Drupal 11 site

This repository ships **only the custom module and assessment docs**. It does not contain
`web/`, `vendor/`, or site settings (those are gitignored).

To run locally:

1. Maintain a separate local Drupal 11 site (PHP 8.3+, Composer, Drush, a database).
2. Copy or symlink `ai-practical-assessment/src/support_ticket/` into the site at
   `web/modules/custom/support_ticket/`.
3. Enable the module: `drush en support_ticket -y`.
4. Entity tables and seed users/tickets/comments are created automatically on install.

See `database/setup-notes.md` for detailed setup steps once written.
