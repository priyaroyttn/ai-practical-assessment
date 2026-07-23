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

---

**Activity:** documentation (final deliverables)
**Prompt (verbatim or summary):**
> ```
> Write four files:
> - README.md: project summary; prerequisites (Drupal 11, PHP 8.3+, Composer, Drush, MySQL/MariaDB);
>   EXACT setup steps to copy src/support_ticket into web/modules/custom, enable it, run seed,
>   and open the ticket list; how to run the tests; how to hit the API; and a mapping of each of
>   the 11 Core acceptance criteria to how to verify it manually.
> - pr-description.md: Summary; Features Implemented; Technical Changes; Database Changes; Testing
>   Done; AI Usage Summary; Screenshots/Demo Notes (placeholders I'll fill); Known Limitations;
>   Future Improvements.
> - reflection.md: What I Built; How I Used AI across the lifecycle; What AI Helped With Most; What
>   AI Got Wrong; How I Validated AI Output; What I Would Improve Next; Reusable Workflow.
> - final-ai-usage-summary.md: a concise summary of AI usage across the whole project with pointers
>   to the ai-prompts/ files and to key commits (e.g. the commit where I fixed an AI mistake).
> Base reflection and AI-usage strictly on what really happened in my ai-prompts logs.
>
> LOG THIS PROMPT → ai-prompts/documentation.md
> ```

**AI response summary:** Wrote root `README.md` (setup, tests, API, 11-criteria verification table), `pr-description.md`, `reflection.md`, and `final-ai-usage-summary.md` grounded in `ai-prompts/*.md` logs, `test-results.md`, git history, and real debugging/review outcomes. Highlighted commit `23f2134` as the key AI-mistake fix (comment form).
**What I accepted:**"Accepted All"
**What I changed:** "Accepted All"

---

**Activity:** documentation (candidate info)
**Prompt (verbatim or summary):**
> ```
> Fill candidate-info.md: Name / Role / Primary Technology Stack (Drupal 11 / PHP) / Primary AI
> Tool Used (Cursor) / Project Option Selected (Option 1) / Assessment Start Date / Submission
> Date / Project Summary / Tools Used / Setup Summary. Leave my personal fields as clearly-marked
> placeholders for me to fill.
>
> LOG THIS PROMPT → ai-prompts/documentation.md
> ```

**AI response summary:** Filled `candidate-info.md` with Option 1, Drupal 11/PHP 8.3+, Cursor, project/tools/setup summaries from the actual repo; left Name, Role, Assessment Start Date, and Submission Date as clearly marked `[PLACEHOLDER]` fields for the candidate to complete before submission.
**What I accepted:** "Accepted All"
**What I changed:** "Added correct information for candidate"
