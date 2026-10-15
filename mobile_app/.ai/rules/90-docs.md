---
description: How the docs/ folder is organised and how to write requirements, plans, mockups, ADRs, ops/release and QA documents; how credentials, signing keys and env files are protected. Read before creating or editing anything in docs/, env/, or signing configuration.
globs: docs/**, env/**, design/**, android/key.properties, android/app/build.gradle*
alwaysApply: false
---

# Documentation (`docs/`)

| Folder | Contents | Naming |
|---|---|---|
| `requirements/` | one file per feature/requirement, from `_TEMPLATE.md` | `REQ-001-leave-request.md` |
| `plans/` | analysis + step-by-step plan before coding, from `_TEMPLATE.md` | `2026-09-29-leave-request.md` |
| `mockups/_shared/` | `tokens.css` (generated), `ui-kit.css`, `mockup.js`, shell + settings templates | — |
| `mockups/<feature>/` | static HTML mockups + `README.md` (states, widths, approval) from `_TEMPLATE/` | `leave-request/index.html` |
| `design/architecture.md` | features, layers, packages, integrations, platform targets | — |
| `design/database/` | `erd.md` (Mermaid), `data-dictionary.md` for the on-device database | update with every schema change |
| `design/api/` | `api-v1.md`: endpoints this app consumes (or a link to the backend kit's OpenAPI) | update with every new call |
| `design/ui/` | design system: tokens, kit widgets, do/don't | — |
| `decisions/` | Architecture Decision Records from `_TEMPLATE.md` | `ADR-0001-use-material-ui-package.md` |
| `security/` | `threat-model.md`, `owasp-checklist.md` (Mobile Top 10 + MASVS) | — |
| `ops/` | environments/flavors, release (signing, stores, versioning), runbook, monitoring | — |
| `qa/` | `test-plan.md`, `verification-log/` | `verification-log/2026-09-29-leave-request.md` |
| `credentials/` | **local only, git-ignored** — API keys, signing keystores + passwords, store/service-account JSON | `android-upload-keystore.jks` |
| `changelog.md` | user-visible changes per release (version + build number) | Keep a Changelog format |

Rules
- Docs are updated **in the same change** as the code they describe.
- Requirement status flow: `draft → analysed → planned → mockup-approved → in-progress → done`.
- A plan links its requirement; a mockup links its plan; the verification log links all three.
- Write docs in Thai (technical terms may stay English). Dates in docs: Thai format (`29 ก.ย. 2569`).
- Secrets and credentials live **only** in `docs/credentials/` (plus the CI secret store). Nowhere else in `docs/`,
  never real personal data. Other docs may name a credential file, never its value.

## `docs/credentials/` (local only)
- Git-ignored twice: `docs/credentials/.gitignore` (`*`, except itself and `README.md`) and the root `.gitignore`
  (`/docs/credentials/*` — lines in `.gitignore.kit`). Only those two files are ever tracked.
- AI agents: **do not open, read, list contents of, summarise, or copy from** this folder, and never write into it.
  It is also excluded via `.cursorignore`, `.aiexclude` and `.claude/settings.json` (deny rules).
  If a task needs a credential, ask the user to provide it through the CI secret store or a local git-ignored file;
  the app reads only non-secret config through `AppConfig`.
- Never copy a value from it into code, `env/*.json`, Gradle/Xcode files, tests, fixtures, logs, commit messages, docs or chat.
- Before every commit that touches `docs/`, `env/`, signing config or `.gitignore`, verify:
  `git check-ignore -q docs/credentials/probe.txt` succeeds and `git ls-files docs/credentials` lists only `.gitignore`
  and `README.md`. If a credential was ever committed: rotate it at the provider first, then purge history —
  deleting the file is not enough. A leaked upload key needs a Play Console upload-key reset.

## Signing and env files
- Android release signing (Flutter's documented `key.properties` approach): `android/key.properties` is git-ignored and
  only points to the keystore in `docs/credentials/`; CI writes it from secrets at build time.
- iOS signing uses Xcode automatic signing or CI-managed certificates/profiles; `.p12`, `.p8`, `.mobileprovision` never committed.
- `env/<flavor>.json` (for `--dart-define-from-file`) holds **non-secret** config only (API host, flavor name).
  Real files are git-ignored; `env/<flavor>.json.example` is committed as the template.
- Release symbols (`build/symbols/`) are build artefacts — store privately, never commit.
