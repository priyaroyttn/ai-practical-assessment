# Planning

Standard entry template: **Activity** · **Prompt** · **AI response summary** · **What I accepted** · **What I changed** · **What I rejected (and why)**

---

## Entry 1 — Prompt 0.1 (repo scaffold)

**Activity:** planning

**Prompt (verbatim or summary):**
> **Prompt 0.1 — scaffold the whole repo**
```
You are setting up the repository for an AI capability assessment (Project Option 1:
Backend-Heavy Support Ticket Management System), built as a Drupal 11 custom module.

Create the following in the current folder (repo root), creating every file and folder
yourself. Do NOT write application code yet — only structure and placeholders.

1. .gitignore with: OS/editor junk, settings.local.php, *.sql, .env and .env.*, and ignore
   web/ and vendor/ (we ship only the module, never a full Drupal site or secrets).
2. .cursorrules with the project rules I will paste next — for now create it empty with a
   single comment line "# rules to be filled by Prompt 0.2".
3. Empty (with a top H1 heading only) markdown files at repo root: README.md, candidate-info.md,
   tool-workflow.md, requirements-analysis.md, acceptance-criteria.md, implementation-plan.md,
   design-notes.md, api-contract.md, data-model.md, ui-flow.md, test-strategy.md, test-results.md,
   debugging-notes.md, code-review-notes.md, review-fixes.md, pr-description.md, reflection.md,
   final-ai-usage-summary.md
4. Folders with placeholder README.md files: src/, tests/, database/, ai-prompts/,
   tool-specific/cursor-workflow/ (see full prompt in git history).

List every file you created.
```

**AI response summary:** Created repo scaffold: `.gitignore` (secrets/site exclusions), placeholder `.cursorrules`, H1-only markdown stubs at repo root, `src/` (empty), `tests/README.md`, `database/` subtree with setup/seed/schema READMEs, full `ai-prompts/` set, and `tool-specific/cursor-workflow/` files (`project-context.md`, `spec.md`, `tasks.md`, `acceptance-criteria.md`, `cursor-rules-or-instructions.md`).

**What I accepted:** I accepted all root markdown (H1 heading only) files and folders created.

**What I changed:** Nothing.

**What I rejected (and why):** Nothing.

---

## Entry 2 — Prompt 0.2 (persistent context)

**Activity:** planning

**Prompt (verbatim or summary):**
> **Prompt 0.2 — write persistent context (.cursorrules + project-context + spec)**
```
Fill in three files with our persistent project context so all future work is spec-driven:
.cursorrules, tool-specific/cursor-workflow/cursor-rules-or-instructions.md,
tool-specific/cursor-workflow/project-context.md (see full prompt in repo).

LOG THIS PROMPT → ai-prompts/planning.md
```

**AI response summary:** Filled `.cursorrules` with full project rules (stack, entities, state machine, engineering standards, working agreement). Mirrored rules into `cursor-rules-or-instructions.md` with a standards-enforcement note. Wrote one-page `project-context.md` covering system overview, entities, state machine, tech approach, and repo-to-site mapping.

**What I accepted:** Filled rule files with the assignment requirements.

**What I changed:** I made changes in the `.cursorrules` file in the Working agreement section.

**What I rejected (and why):** Nothing.

---

## Entry 3 — Prompt 1.1 (requirement analysis)

**Activity:** planning

**Prompt (verbatim or summary):**
> **Prompt 1.1 — requirement analysis**
```
Write requirements-analysis.md for Project Option 1 (Support Ticket Management System) built
as a Drupal 11 custom module. (See full prompt for required sections.)

LOG THIS PROMPT → ai-prompts/planning.md
```

**AI response summary:** Wrote full `requirements-analysis.md` with all requested sections: plain-language understanding, 11 mapped functional requirements, non-functional requirements, Drupal 11 and core-user assumptions, 10 PO clarification questions, and edge-case tables.

**What I accepted:** Added `requirements-analysis.md` for full requirements.

**What I changed:** Accepted all.

**What I rejected (and why):** Nothing.

---

## Entry 4 — Prompt 1.2 (acceptance criteria)

**Activity:** planning

**Prompt (verbatim or summary):**
> **Prompt 1.2 — acceptance criteria (checklist)**
```
Write acceptance-criteria.md as GitHub-style checkboxes grouped under: Core, Validation,
Error Handling, Testing, Documentation. Mirror to tool-specific/cursor-workflow/acceptance-criteria.md.

LOG THIS PROMPT → ai-prompts/planning.md
```

**AI response summary:** Wrote `acceptance-criteria.md` with GitHub-style checkboxes in five groups (Core with all 11 required criteria, plus Validation, Error Handling, Testing, Documentation). Mirrored identical content to `tool-specific/cursor-workflow/acceptance-criteria.md`.

**What I accepted:** Added full acceptance criteria.

**What I changed:** Accepted all.

**What I rejected (and why):** Nothing.

---

## Entry 5 — Prompt 1.3 (implementation plan + tasks + spec)

**Activity:** planning

**Prompt (verbatim or summary):**
> **Prompt 1.3 — implementation plan + tasks + spec**
```
Write implementation-plan.md, tool-specific/cursor-workflow/tasks.md, and spec.md
(see full prompt for sections and build order).

LOG THIS PROMPT → ai-prompts/planning.md
```

**AI response summary:** Wrote `implementation-plan.md` (overview, 13-step task breakdown table, 5 milestones, AI usage plan, risks/mitigation). Created `tasks.md` as 13 ordered checkbox sections. Created `spec.md` with entities, fields, transitions, endpoints, validation rules, permissions, and out-of-scope items.

**What I accepted:** `implementation-plan.md` file changes.

**What I changed:** Accepted all.

**What I rejected (and why):** Nothing.
