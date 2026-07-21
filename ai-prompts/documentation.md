# Documentation

---

**Activity:** documentation
**Prompt (verbatim or summary):**
> **Prompt 1.5 — Part A workflow doc**
```
Write tool-workflow.md answering all 11 Part A questions for MY workflow using Cursor on this
Drupal 11 project: (1) primary AI tool; (2) how I provide project context (.cursorrules +
project-context.md + spec.md); (3) requirement analysis with AI; (4) planning/design with AI;
(5) code generation with AI; (6) how I validate AI-generated code (enable module, run tests,
read diffs); (7) testing with AI; (8) debugging with AI; (9) code review with AI; (10) what I
avoid sharing with AI (real secrets, credentials, proprietary data); (11) how I'd reuse this
workflow on a real project. Keep it specific to what we're actually doing here.

LOG THIS PROMPT → ai-prompts/documentation.md
```

**AI response summary:** Wrote `tool-workflow.md` with all 11 Part A sections tailored to this assessment: Cursor Agent on `ai-practical-assessment`, three-layer context (`.cursorrules`, `project-context.md`, `spec.md`), spec-driven planning/design prompts completed so far, validation loop (diff → Drush → UI → API → PHPUnit), testing/debugging/review practices, secrets policy, and reuse checklist for real projects.
**What I accepted:** The 11 sections covered
Primary AI tool — Cursor Agent, workspace = repo root
Project context — .cursorrules, project-context.md, spec.md
Requirement analysis — Prompt 1.1, review + log in ai-prompts/planning.md
Planning/design — Prompts 1.2–1.4, spec-driven order from tasks.md
Code generation — One feature per prompt/commit, log in implementation.md
Validation — Diff review, drush en, UI/API smoke tests, PHPUnit, no secrets in git
Testing — AI generates tests; you run them and record in test-results.md
Debugging — Reproduce, paste exact errors, minimal fixes, log in debugging.md
Code review — Self-review + AI review prompt; notes in code-review-notes.md
What to avoid sharing — Credentials, production data, full settings.php
Reuse on real projects — Template: rules, spec, small PRs, CI, secrets local
**What I changed:** "Accepted All"
