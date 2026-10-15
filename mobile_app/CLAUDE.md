@AGENTS.md

# Claude Code specifics

- Topic rules are in `.claude/rules/*.md` (generated from `.ai/rules/` by `dart run scripts/sync_ai_rules.dart`)
  and load by `paths`. Edit only `.ai/rules/` or `AGENTS.md`, then run the sync script — never the generated copies.
- `.claude/settings.json` denies Read/Edit on `docs/credentials/**`, `.env*`, `env/*.json`, signing files.
  Do not try to work around these rules (no `cat`, `ls`, `grep`, copies or scripts that touch those paths).
- Before reporting a task as done, run the commands in AGENTS.md §3 and paste the verification report
  (`.ai/rules/80-testing.md`). If a command cannot run here (no emulator, no macOS), say so explicitly.
- Answer in Thai; code, identifiers and commit messages in English.
- Never hand-edit generated files (`*.g.dart`, `lib/l10n/app_localizations*.dart`, `docs/mockups/_shared/tokens.css`).
