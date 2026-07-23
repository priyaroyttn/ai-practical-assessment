# Candidate Info

## Personal details *(fill in before submission)*

| Field | Value |
|-------|-------|
| **Name** | `Priya Roy Chowdhury` |
| **Role** | `ATL` |
| **Assessment start date** | `2026-07-21` |
| **Submission date** | `2026-07-23` |

---

## Project selection

| Field | Value |
|-------|-------|
| **Project option** | **Option 1 — Backend-Heavy Support Ticket Management System** |
| **Primary technology stack** | **Drupal 11** / **PHP 8.3+** |
| **Primary AI tool used** | **Cursor** (Cursor Agent) |

---

## Project summary

Built a Drupal 11 custom module (`support_ticket`) that delivers a full support ticket system: **Ticket** and **TicketComment** content entities, a backend-enforced **status state machine** (Open → In Progress → Resolved → Closed; cancel paths from Open/In Progress), admin UI with Twig templates (list, detail, empty/error states), **keyword search** and **status filter**, **inline add-comment** on the ticket detail page, **JSON:API** entity CRUD, and a guarded **`POST /api/support-ticket/{id}/transition`** REST endpoint.

The repo ships only the module in `src/support_ticket/` (not a full Drupal site). Install-time seed data creates demo users, six sample tickets, and comments. PHPUnit coverage includes Unit (state machine), Kernel (validation, transitions, comment rendering), and Functional (create → list → view → update → status transition).

Key documentation: `README.md`, `api-contract.md`, `test-results.md`, `debugging-notes.md`, `reflection.md`, `final-ai-usage-summary.md`.

---

## Tools used

| Category | Tools |
|----------|-------|
| **CMS / framework** | Drupal 11, Drupal Entity API, Form API, JSON:API (core) |
| **Language** | PHP 8.3+ (`declare(strict_types=1)`, PHP 8 attributes) |
| **Database** | MySQL 8 / MariaDB (via Drupal DB layer) |
| **CLI** | Composer, Drush (`en`, `cr`, `updatedb`) |
| **Testing** | PHPUnit 10 (Unit, Kernel, Functional via Drupal core test harness) |
| **AI** | Cursor Agent — planning, design, implementation, tests, debugging, code review, docs |
| **Local environment** | Docker (Drupal 11 appserver + MySQL) — optional; module copy/sync into `web/modules/custom/` |
| **Version control** | Git |

---

## Setup summary

1. **Clone** the `ai-practical-assessment` repository.
2. **Copy** `src/support_ticket/` into a Drupal 11 site at `web/modules/custom/support_ticket/` (`cp -R` or `rsync`).
3. **Configure** database credentials in `web/sites/default/settings.local.php` on the Drupal site (never committed).
4. **Enable** the module: `drush en support_ticket -y && drush cr` — runs `hook_install()` (JSON:API writes + seed data).
5. **Verify** at `/admin/content/support-tickets` (list) and `/support-ticket/{id}` (detail). Seed login: `agent.alice` / `ChangeMe123!` (local dev only).
6. **Run tests** from the Drupal site root with `vendor/bin/phpunit` and `SIMPLETEST_DB` (see `tests/README.md`).

Full steps and the 11 Core acceptance criteria checklist: [README.md](README.md). Database and seed detail: [database/setup-notes.md](database/setup-notes.md).
