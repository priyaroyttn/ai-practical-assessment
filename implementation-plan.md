# Implementation Plan

## Overview

This plan describes how to build the **Support Ticket Management System** as a single Drupal 11
custom module (`support_ticket`) at `src/support_ticket/`. The module delivers custom content
entities (Ticket, TicketComment), a server-enforced status state machine, CRUD UI flows,
comments, search/filter, JSON:API/REST exposure, seed data, tests, and supporting documentation.

Work proceeds in small, reviewable increments — one feature per commit — with manual verification
after each step (enable module, exercise UI/API, run tests). The repo ships only the module and
assessment artifacts; a separate local Drupal 11 site is used for runtime verification.

**Build order:**

1. Module scaffold
2. Ticket entity
3. Comment entity
4. Seed users (roles + demo users in `hook_install`)
5. State-machine service
6. CRUD controllers/forms
7. Status-transition endpoint
8. Comments
9. Search + status filter
10. UI templates with empty/error states
11. JSON:API/REST exposure
12. Tests
13. Docs

---

## Task Breakdown

| # | Task | Key deliverables | Verify by |
|---|------|------------------|-----------|
| 1 | **Module scaffold** | `.info.yml`, `.module`, `.install`, routing, permissions, services, folder structure | `drush en support_ticket -y` succeeds |
| 2 | **Ticket entity** | `Ticket.php`, base fields, list builder, form/view handlers, routes | Entity schema in DB; add form loads |
| 3 | **Comment entity** | `TicketComment.php`, base fields, handlers, ticket reference | Comment entity installs; cascade on ticket delete documented |
| 4 | **Seed users** | `hook_install`: support role, 3–4 users, permissions wired | Users exist after module enable |
| 5 | **State-machine service** | `TicketStateMachine.php`, service registration, presave enforcement | Invalid transition rejected on save |
| 6 | **CRUD controllers/forms** | List, detail, create, edit (fields + reassign) | Full ticket lifecycle via UI |
| 7 | **Status-transition endpoint** | `TicketStatusForm` or action + custom REST `POST .../transition` | Only valid next statuses offered; invalid → error |
| 8 | **Comments** | `CommentForm`, render on detail page | Comment saved and displayed |
| 9 | **Search + status filter** | Entity query on list; URL-persisted filters | Keyword + status filter work; empty state shown |
| 10 | **UI templates** | Twig templates, CSS library, empty/success/error states | Visual states visible on list and detail |
| 11 | **JSON:API/REST** | JSON:API for entities; transition endpoint documented in `api-contract.md` | API returns correct JSON; 422 on bad transition |
| 12 | **Tests** | Kernel tests (state machine, validation); functional happy path | `phpunit` green; results in `test-results.md` |
| 13 | **Docs** | Finalise `api-contract.md`, `data-model.md`, `ui-flow.md`, `database/setup-notes.md`, README | All acceptance-criteria documentation items checked |

---

## Milestones

### M1 — Foundation (Tasks 1–4)
Module installs cleanly; Ticket and TicketComment entities exist; seed users and role are in
place. **Exit criteria:** `drush en support_ticket -y` creates tables and seed users without error.

### M2 — Domain logic (Task 5)
State machine service enforces all five allowed transitions and rejects everything else at the
entity layer. **Exit criteria:** Attempting Open → Closed via Drush/entity API throws or blocks.

### M3 — UI flows (Tasks 6–9)
Staff can create, list, view, update, reassign, transition, comment, and search/filter tickets
through the Drupal UI. **Exit criteria:** Manual walkthrough of full ticket lifecycle succeeds.

### M4 — API + polish (Tasks 10–11)
Twig/CSS polish with explicit states; JSON:API and custom transition endpoint live.
**Exit criteria:** API contract matches real endpoints; transition returns 422 on invalid input.

### M5 — Quality + delivery (Tasks 12–13)
Automated tests pass; documentation and setup notes complete; acceptance checklist reviewed.
**Exit criteria:** All Core acceptance criteria in `acceptance-criteria.md` checked off.

---

## AI Usage Plan

| Phase | AI role | Human role |
|-------|---------|------------|
| **Planning (done)** | Generate requirements analysis, acceptance criteria, this plan, spec, tasks | Review for accuracy; fill "accepted/changed/rejected" in `ai-prompts/planning.md` |
| **Design** | Draft `design-notes.md`, `api-contract.md`, `data-model.md`, `ui-flow.md` | Validate entity fields and API shapes against `.cursorrules` |
| **Implementation** | Generate module code in small prompts (one entity, one feature at a time) | Review every diff; enable module; fix wrong suggestions; log in `ai-prompts/implementation.md` |
| **Testing** | Write kernel/functional tests; draft `test-results.md` | Run PHPUnit locally; record real pass/fail counts |
| **Debugging** | Help diagnose failures from error output | Reproduce bugs; confirm fixes; log in `ai-prompts/debugging.md` |
| **Code review** | Self-review prompts for security, DI, Drupal standards | Apply fixes; document in `code-review-notes.md` and `review-fixes.md` |
| **Documentation** | Draft README, setup notes, reflection, final AI summary | Ensure docs match what was actually built |

**Conventions:**
- Persistent context in `.cursorrules`, `project-context.md`, and `spec.md`.
- Each prompt logged with activity, summary, and honest review notes.
- Prefer Agent mode for file creation; never skip manual verification.

---

## Risks

| Risk | Likelihood | Impact |
|------|------------|--------|
| AI generates deprecated Drupal APIs | Medium | Module fails on Drupal 11 |
| State machine bypassed via direct entity save or API | Medium | Core acceptance criterion fails |
| Over-scoped UI (SPA, user management) | Low | Time lost on non-essential features |
| Seed data duplicates on reinstall | Medium | Messy demo environment |
| Tests not runnable without full site setup | Medium | Testing milestone blocked |
| Secrets accidentally committed | Low | Security / acceptance failure |
| JSON:API config drift from documented contract | Medium | API consumers break |
| Entity reference validation gaps (bad user ID) | Medium | Invalid data in DB |

---

## Mitigation

| Risk | Mitigation |
|------|------------|
| Deprecated APIs | `.cursorrules` mandates PHP 8.3+ and Drupal 11 only; review diffs for `@deprecated` usage |
| State machine bypass | Single `TicketStateMachine` service; enforce in presave + transition endpoint; integration tests |
| Scope creep | Stick to `spec.md` and acceptance criteria; no user-management UI |
| Seed duplication | Guard `hook_install` with existence checks (role name, user email) |
| Test setup | Document commands in `tests/README.md`; use Drupal's Kernel test base with minimal config |
| Secrets | `.gitignore` covers `.env`, `settings.local.php`; pre-commit review of staged files |
| API drift | Update `api-contract.md` in same commit as endpoint changes |
| Bad references | Entity reference constraints + validation handlers; test non-existent user assignment |
