---
trigger: model_decision
description: "How the docs/ folder is organised and how to write requirements, plans, mockups, ADRs, ops and QA documents. Read before creating or editing anything in docs/."
---

<!-- GENERATED from .ai/rules/ by scripts/sync-ai-rules.php — do not edit. -->

# Documentation (`docs/`)

| Folder | Contents | Naming |
|---|---|---|
| `requirements/` | one file per feature/requirement, from `_TEMPLATE.md` | `REQ-001-leave-request.md` |
| `plans/` | analysis + step-by-step plan before coding, from `_TEMPLATE.md` | `2026-09-29-leave-request.md` |
| `mockups/_shared/` | tokens, base layout, UI-kit preview used by all mockups | — |
| `mockups/<feature>/` | static HTML mockups + `README.md` (states, approval) | `leave-request/index.html` |
| `design/architecture.md` | modules, layers, integrations | — |
| `design/database/` | `erd.md` (Mermaid), `data-dictionary.md` | update with every migration |
| `design/api/` | `openapi.yaml` or `api-v1.md` | update with every endpoint |
| `design/ui/` | design system: tokens, components, do/don't | — |
| `decisions/` | Architecture Decision Records | `ADR-0001-use-ulid-public-ids.md` |
| `security/` | `threat-model.md`, `owasp-checklist.md` | — |
| `ops/` | environments, deployment, runbook, backup/restore, monitoring | — |
| `qa/` | `test-plan.md`, `verification-log/` | `verification-log/2026-09-29-leave-request.md` |
| `credentials/` | **local only, git-ignored** — API keys, service-account JSON, certificates, per-environment logins | `production-line-messaging.env` |
| `changelog.md` | user-visible changes per release | Keep a Changelog format |

Rules
- Docs are updated **in the same change** as the code they describe.
- Requirement status flow: `draft → analysed → planned → mockup-approved → in-progress → done`.
- A plan links its requirement; a mockup links its plan; the verification log links all three.
- Write docs in Thai (technical terms may stay English). Dates in docs: Thai format.
- Secrets and credentials live **only** in `docs/credentials/` (plus `.env`). Nowhere else in `docs/`,
  never real personal data. Other docs may name a credential file, never its value.

## `docs/credentials/` (local only)
- Git-ignored twice: `docs/credentials/.gitignore` (`*`, except itself and `README.md`) and the root
  `.gitignore` (`/docs/credentials/*` — lines in `.gitignore.kit`). Only those two files are ever tracked.
- AI agents: **do not open, read, list contents of, summarise, or copy from** this folder, and never write into it.
  It is also excluded via `.cursorignore`, `.aiexclude` and `.claude/settings.json` (deny rules).
  If a task needs a credential, ask the user to put it in `.env`; code reads it through `config()`.
- Never copy a value from it into code, config, tests, seeders, fixtures, logs, commit messages, docs or chat.
- Before every commit that touches `docs/` or `.gitignore`, verify:
  `git check-ignore -q docs/credentials/probe.txt` succeeds and `git ls-files docs/credentials`
  lists only `.gitignore` and `README.md`. If a credential was ever committed: rotate it at the provider
  first, then purge history — deleting the file is not enough.
