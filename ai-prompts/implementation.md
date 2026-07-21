# Implementation

---

**Activity:** implementation
**Prompt (verbatim or summary):**
> **Prompt 2.1 — module scaffold**
```
Create the Drupal 11 custom module skeleton at src/support_ticket/. PHP 8.3+, no deprecated
APIs. Create:
- support_ticket.info.yml (name, type: module, core_version_requirement: ^11, package: Custom,
  dependencies: drupal:jsonapi if we use JSON:API).
- support_ticket.module (empty with file docblock + hook_help stub).
- support_ticket.install (empty install/uninstall hooks for now; we'll add seeding later).
- support_ticket.routing.yml, support_ticket.links.menu.yml, support_ticket.permissions.yml,
  support_ticket.services.yml — created with headers/placeholders.
- src/ (PSR-4 Drupal\support_ticket\...) folders: Entity/, StateMachine/, Controller/, Form/.
- templates/, css/, and tests/src/Kernel + tests/src/Functional folders.
Explain how I enable this module in my local Drupal 11 site to verify it installs cleanly.

LOG THIS PROMPT → ai-prompts/implementation.md
```

**AI response summary:** Created `src/support_ticket/` module skeleton: `.info.yml` (Drupal 11, jsonapi dep), `.module` (hook_help stub), `.install` (empty install/uninstall), placeholder routing/menu/permissions/services YAML, PSR-4 folders (Entity, StateMachine, Controller, Form), templates/css/tests directories.
**What I accepted:** "Accepted the drupal custom module full structure with all required files/folders"
**What I changed:** "Unit test folder was missing so I asked to add that and changed the documentation to mention that we also have written unit tests."
