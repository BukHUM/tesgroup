---
description: UI/UX rules for Flutter (material_ui themed by design tokens) — clean hand-crafted design (not AI-looking), responsive tables/lists on every device, single ring focus indicator, pagination UI, settings screens (tabs → panels → hints), accessibility, mockup-first. Read before any widget, theme or mockup work.
globs: lib/ui/**/*.dart, lib/features/**/presentation/**/*.dart, lib/app.dart, design/tokens.json, docs/mockups/**
alwaysApply: false
---

# UI / UX

## Mockup first
- No screen is coded before its mockup in `docs/mockups/<feature>/` is approved.
- Mockups are static HTML using `docs/mockups/_shared/tokens.css` + `ui-kit.css`. Tokens come from
  `design/tokens.json` — the same source as `lib/ui/theme/app_tokens.g.dart` — so the approved mockup maps
  directly onto `lib/ui/kit/` widgets. Change tokens only in `design/tokens.json`, then run
  `dart run scripts/sync_mockup_tokens.dart`.
- Each mockup shows: phone (360), tablet (768), large tablet/desktop (1280); empty, loading, error,
  validation-error and "many rows" states.

## Stack
- `material_ui` widgets themed by `buildAppTheme()` (`lib/ui/theme/app_theme.dart`). No second design-system
  or UI component package. Icons from `AppIcons` only (Lucide via `lucide_icons_flutter`, 16/20 px).
- Use the shared kit in `lib/ui/kit/`: `AppTextField`, `AppButton`, `AppTable`, `AppPagination`, `AppTabs`,
  `AppPanel`, `AppHint`, `CopyField`, `SecretField`, `RingFocus`. Add to the kit instead of styling one-off widgets.
- Colours, spacing, radius, type sizes only from generated tokens (`AppColors`, `AppSpace`, `AppRadius`, `AppFont`)
  or `Theme.of(context)`. `Color(0x…)` literals outside `lib/ui/theme/` fail the convention test.

## Visual direction — clean, quiet, hand-crafted
- Neutral base (`ink` scale) + **one** brand colour + semantic colours (success, warning, danger, info).
- Material 3 structure, but neutralised: no seed-generated palettes (`ColorScheme.fromSeed`), `surfaceTintColor`
  transparent, elevation 0 with 1 px `ink-200` borders instead of shadows, radius 6–8 everywhere.
- Font: `IBM Plex Sans Thai`, bundled as an asset (no runtime font download). Body line height 1.6, base size 14–16.
- Spacing on a 4 px grid. Hierarchy via type size/weight and whitespace — not colour blocks and icons.
- Start-aligned content; numbers end-aligned in tables with tabular figures (`FontFeature.tabularFigures()`).
- Real Thai copy in mockups, ARB files and demo data — no lorem ipsum, no "John Doe".

### Things that make a UI look AI-generated — do not use
- Purple/blue/pink gradients, gradient text, glowing blobs, mesh backgrounds; the default Material purple seed.
- `BackdropFilter` glass cards, neon shadows, high elevation on every card.
- Emoji in titles, buttons, menus, snackbars or empty states (✨🚀👋🎉).
- Sparkle/magic-wand icons, "AI-powered" badges, decorative icons in coloured circles on every card.
- The generic dashboard: 4 identical KPI cards with random icons + big rounded chart + "ยินดีต้อนรับกลับ!".
- Oversized hero headers, centered-everything layouts, pill shapes (`StadiumBorder`) on every element,
  a gradient FAB on every screen.
- Filler text ("ยกระดับการทำงานของคุณ"), fake testimonials, meaningless % badges.
- Mixed icon sets or inconsistent icon sizes.
- Animations on everything (bounces, staggered list entrances, shimmer on loaded content). Motion only for feedback
  (≤ 200 ms) and disabled when `MediaQuery.disableAnimationsOf(context)` is true.

## Forms & focus
- **Exactly one focus indicator: a ring.** The border colour stays the same on focus: the theme sets
  `focusedBorder` = `enabledBorder` (and `focusedErrorBorder` = `errorBorder`); `RingFocus` draws the ring.
  Use `AppTextField`; never set `focusedBorder` in a screen.
- Buttons/links show the ring only for keyboard focus (`RingFocus(keyboardOnly: true)` uses
  `FocusHighlightMode.traditional`) — same ring token. Material focus overlays are disabled in the theme.
- Labels always visible above the field (no placeholder-only or floating-only labels); required fields marked
  with `*`; errors under the field in Thai and announced to screen readers.
- Disable submit and show progress while submitting (`AppButton(busy: true)`) to prevent double posts.
- Date fields store a date-only value (`ApiDate.dateOnly(picked)`) and show `ThaiDate.short` in the field.
- Field widths: inputs `AppLayout.fieldMaxWidth` (448) or `fieldMaxWidthWide` (576), start-aligned.

## Tables and lists on every device
- Every data table uses `AppTable<T>`; columns declare a priority:
  - `ColumnPriority.primary` — always visible (identifier, main status, main action)
  - `secondary` — hidden below 768 px
  - `tertiary` — hidden below 1024 px
- Below 640 px `AppTable` switches to a **lite card list**: each row is a compact card with primary fields;
  tapping opens a detail sheet with all fields. Never rely on horizontal scrolling as the only phone solution.
- Header stays visible while rows scroll (the table owns its scroll view); row actions in a kebab menu on small widths.
- Always show: result count, active filters as removable chips, sort indicator, empty state with a next action.
- Long lists use builders (`ListView.builder`/`AppTable`), never a `Column` of hundreds of children.

## App shell, sidebar, user menu
See `.ai/rules/55-layout.md`.

## Settings & multi-section screens
Applies to settings, profile, system config and any screen with several independent function groups.
- **Level 1 = tabs.** Each top-level section is a tab (`AppTabs`), driven by the route query (`/settings?tab=security`)
  so it is linkable and survives restart/deep link. The key is whitelisted (`TabSelection.resolve`); unknown → first tab.
  Only the active tab's content and providers are built. On narrow screens the tab bar scrolls without a scrollbar.
- **Level 2 = collapsible panels, no nested tabs.** Sub-sections inside a tab are `AppPanel`s:
  header (title, one-line description, optional status badge such as "ยังไม่เปิดใช้" / "เชื่อมต่อแล้ว") + body.
  - **Collapsed by default.** Tap the header to expand/collapse; chevron rotates; semantics `button` + `expanded`.
  - **Last state remembered per user** in `{prefix}user_preferences` (key `panels`, list of expanded panel keys)
    through `UserPreferences` (debounced save) — same mechanism as the sidebar; restored after re-login, never shared.
  - Panel keys are stable dotted slugs: `{screen}.{tab}.{panel}` e.g. `settings.integrations.line`.
  - A panel whose fields have validation errors opens automatically (`hasErrors: true`), so errors are never hidden.
  - The status badge stays visible while collapsed.
  - One form + one validator + one save button per panel. Never one giant form for the whole screen.
- **Hints are required** where the purpose or source of a value is not obvious (`AppHint` at the top of the panel body):
  1. **Why** — one or two sentences on what the setting does and what breaks without it.
  2. **Where to get it** — link(s) to the official page, defined once in `lib/core/links/external_links.dart`
     (e.g. Google Cloud Console → Credentials, LINE Developers Console). Opens in the external browser, https only,
     shows the host.
  3. **Steps** — 2–5 short numbered steps, naming fields exactly as the provider shows them
     (e.g. "Channel ID", "Channel secret", "Channel access token").
  4. **Values to copy back** — e.g. this app's callback/webhook URL, in a `CopyField`.
  - Field-level help goes in `AppTextField(hint: …)`, not in the panel hint.
  - Plain Thai for non-technical admins; no marketing tone.
- **Secrets** (API keys, channel secrets, tokens) are sent to the server and never re-displayed: `SecretField` shows
  `••••  ตั้งค่าแล้ว` + "เปลี่ยนค่า"; leaving it empty keeps the old value. Offer "ทดสอบการเชื่อมต่อ" where the provider allows it.

## Pagination
- Every list is paginated (`PerPage`): default 20, options 20 / 40 / 50 / 100.
- ≥ 640 px: `AppPagination` bar — "แสดง 1–20 จาก 356 รายการ", "แสดงหน้าละ" selector, ก่อนหน้า / page numbers / ถัดไป.
- < 640 px: simple ก่อนหน้า / "หน้า 3 จาก 12" / ถัดไป, or infinite scroll that loads the next page of the same size;
  the per-page choice lives in the filter sheet.
- Page, per-page, filters and sort live in the route query (`?page=2&per_page=40&sort=-created_at`) so back navigation
  and deep links restore them.

## Accessibility (WCAG 2.2 AA + platform guidelines)
- Text contrast ≥ 4.5:1; touch targets ≥ 48 × 48 dp; works at text scale 2.0 without clipping or overflow.
- Every icon-only control has a tooltip and semantics label; custom widgets set `Semantics` (button, selected,
  expanded); reading order matches visual order. Test with TalkBack and VoiceOver.
- Full keyboard navigation on tablets/desktop (focus traversal order, `Esc` closes menus/sheets).

## Speed in the UI
- `const` constructors wherever possible; no work in `build` beyond layout.
- Reserve space for async content (fixed-height skeleton rows); never shift layout when data arrives.
- Images: explicit size, `cacheWidth`/`cacheHeight` for thumbnails, placeholder + error builder.
- Heavy widgets (charts, editors) only on the screen that needs them.
