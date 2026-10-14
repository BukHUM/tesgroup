@AGENTS.md

## Claude Code specifics

- Topic rules are in `.claude/rules/` (generated from `.ai/rules/` — edit the source, then run
  `php scripts/sync-ai-rules.php`). They load automatically when you open matching files.
- Use plan mode for Steps 1–3 of the workflow; exit plan mode only after the plan is approved.
- Track multi-step work with the task list; the last task is always "Verify" (AGENTS.md §3).
- Use subagents for broad codebase searches in Step 2 (finding reusable code / overlapping features).
