---
description: UI/UX rules for Blade + Alpine + Tailwind — clean hand-crafted design (not AI-looking), responsive tables on every device, single focus indicator, pagination UI, mockup-first. Read before any view, CSS, JS or mockup work.
globs: resources/views/**/*.blade.php, resources/css/**/*.css, resources/js/**/*.js, docs/mockups/**
alwaysApply: false
---

# UI / UX

## Mockup first
- No page is coded before its mockup in `docs/mockups/<feature>/` is approved.
- Mockups are static HTML using the same Tailwind tokens as the app (`docs/mockups/_shared/`),
  so the approved markup converts directly into Blade components.
- Each mockup shows: desktop (1280), tablet (768), mobile (360); empty, loading, error,
  validation-error and "many rows" states.

## Stack
- Blade components for structure, Alpine.js for interaction (dropdowns, modals, tabs, inline
  filters, optimistic toggles). No jQuery, no second JS framework.
- Reusable Alpine logic goes in `resources/js/components/*.js` as `Alpine.data('name', …)`,
  not long inline `x-data="{…}"` blobs repeated across pages.
- Use the shared UI kit in `resources/views/components/ui/` (button, input, select, textarea,
  checkbox, badge, card, table, modal, drawer, dropdown, pagination, per-page, empty-state,
  flash). Add to the kit instead of styling one-off elements.

## Visual direction — clean, quiet, hand-crafted
- Neutral base (zinc/slate/stone scale) + **one** brand colour + semantic colours
  (success, warning, danger, info). Colours only through tokens defined in `resources/css/ui-kit.css` (`@theme`).
- Thai-friendly font, self-hosted: `IBM Plex Sans Thai` / `Noto Sans Thai` / `Anuphan`
  (pick one per project). Line-height ≥ 1.6 for Thai body text. Base size 14–16 px.
- Spacing on a 4 px grid; consistent radius (6–8 px) everywhere; 1 px borders over heavy shadows.
- Hierarchy via type size/weight and whitespace — not via colour blocks and icons.
- Left-aligned content; numbers right-aligned in tables with `tabular-nums`.
- Real Thai copy in mockups and seed data — no lorem ipsum, no "John Doe".

### Things that make a UI look AI-generated — do not use
- Purple/blue/pink gradients, gradient text, glowing blobs, mesh backgrounds.
- Glassmorphism / `backdrop-blur` cards everywhere; neon shadows; `shadow-2xl` on every card.
- Emoji in headings, buttons, menus or empty states (✨🚀👋🎉).
- Sparkle/magic-wand icons, "AI-powered" badges, decorative icons in coloured circles on every card.
- The generic dashboard: 4 identical KPI cards with random icons + big rounded chart + "Welcome back!".
- Oversized hero sections, centered-everything layouts, `rounded-3xl` pills on every element.
- Filler text ("Streamline your workflow", "Unlock insights"), fake testimonials, meaningless % badges.
- Mixed icon sets or inconsistent icon sizes. Use one set (Lucide or Heroicons), 16/20 px.
- Animations on everything. Motion only for feedback (≤ 200 ms, `prefers-reduced-motion` respected).

## Forms & focus
- **Exactly one focus indicator: a ring.** The border colour stays the same on focus.
  Use the `.form-control` class / `<x-ui.input>`; never add `focus:border-*` next to `focus:ring-*`.
  If `@tailwindcss/forms` is installed, use `strategy: 'class'` so it doesn't inject its own focus border.
- Buttons/links use `focus-visible:ring-*` (keyboard only), same ring token.
- Labels always visible (no placeholder-only labels); required fields marked; errors under the field
  in Thai, linked with `aria-describedby`.
- Disable submit + show progress while submitting (Alpine) to prevent double posts.
- Date inputs store ISO (`Y-m-d`); display the Thai date next to/inside the picker.

## Tables on every device
- Every table uses `<x-ui.table>`; columns declare a priority:
  - `primary` — always visible (identifier, main status, main action)
  - `secondary` — hidden below `md` (`hidden md:table-cell`)
  - `tertiary` — hidden below `lg` (`hidden lg:table-cell`)
- Below `sm` the table switches to a **lite card list**: each row becomes a compact card showing
  primary fields; tapping opens a detail drawer with all fields. Never force horizontal scrolling
  as the only mobile solution.
- Sticky header on long tables; row actions in a kebab menu on small screens.
- Always show: result count, active filters (removable chips), sort indicator, empty state with a next action.

## App shell, sidebar, user menu
See `.ai/rules/55-layout.md`.

## Settings & multi-section pages
Applies to settings, profile, system config and any page with several independent function groups.
- **Level 1 = tabs.** Each top-level section is a tab (`<x-ui.tabs>`), driven by the URL (`?tab=security`)
  so it is linkable and survives reload. The tab key is whitelisted (`App\Support\TabSelection`); unknown → first tab.
  Only the active tab's content and data are loaded. On small screens the tab bar scrolls horizontally without a scrollbar.
- **Level 2 = collapsible panels, no nested tabs.** Sub-sections inside a tab are cards (`<x-ui.panel>`):
  header (title, one-line description, optional status badge such as "ยังไม่เปิดใช้" / "เชื่อมต่อแล้ว") + body.
  - **Collapsed by default.** Click the header to expand/collapse; chevron rotates; `aria-expanded`/`aria-controls`.
  - **Last state remembered per user** in `{prefix}user_preferences` (key `panels`, list of expanded panel keys)
    via debounced `PATCH /preferences/panels` — same mechanism as the sidebar; restored after re-login, never shared.
  - Panel keys are stable dotted slugs: `{page}.{tab}.{panel}` e.g. `settings.integrations.line`.
  - A panel whose fields have validation errors opens automatically (pass `:fields`), so errors are never hidden.
  - The status badge stays visible while collapsed, so users can scan state without opening every panel.
  - One form + one Form Request + one save button per panel. Never one giant form for the whole page.
- **Hints are required** where the purpose or the source of a value is not obvious (`<x-ui.hint>` at the top of the panel body):
  1. **Why** — one or two sentences on what the setting does and what breaks without it.
  2. **Where to get it** — link(s) to the official page, defined once in `config/external_links.php`
     (e.g. Google Cloud Console → Credentials, LINE Developers Console). Opens in a new tab,
     `rel="noopener noreferrer"`, shows the host, HTTPS only.
  3. **Steps** — 2–5 short numbered steps, naming fields exactly as the provider shows them
     (e.g. "Channel ID", "Channel secret", "Channel access token").
  4. **Values to copy back** — e.g. the callback/webhook URL of this app, with a copy button.
  - Field-level help goes in the input `hint` (`<x-ui.input hint="…">`), not in the panel hint.
  - **Copy quality is a gate:** hints, panel titles/descriptions, menu labels and tab names must be
    **native Thai** (short, plain, office-admin readable) — not English translated word-for-word.
    Anti-patterns and rewrite checklist: `.ai/rules/70-localization.md` → Text.
- **Secrets** (API keys, channel secrets, tokens): `encrypted` cast, never re-displayed — show `••••  ตั้งค่าแล้ว` +
  "เปลี่ยนค่า"; saving an empty secret field keeps the old value. Provide "ทดสอบการเชื่อมต่อ" where the provider allows it.

## Pagination
- Every list is paginated (`App\Support\PerPage`): default 20, selector 20 / 40 / 50 / 100.
- `<x-ui.per-page />` + `<x-ui.pagination :paginator="$items" />` (Thai labels).
  Page, per-page, filters and sort persist in the query string (`withQueryString()`).
- Mobile shows simple prev/next + "หน้า 3 จาก 12".

## Accessibility (WCAG 2.2 AA)
- Contrast ≥ 4.5:1 for text; touch targets ≥ 40 × 40 px; full keyboard navigation;
  `aria-*` on custom Alpine widgets (modal focus trap, `Esc` closes); semantic HTML first.

## Speed in the UI
- No layout shift: set image dimensions, reserve space for async content (skeletons).
- Lazy-load below-the-fold images (`loading="lazy"`), serve WebP/AVIF, correct sizes.
- Alpine `x-cloak` for hidden-until-ready elements. Defer non-critical JS.
