---
description: App shell layout — full-width content aligned with the header, top-right user menu (profile, logout), and the sidebar (collapsible groups remembered per user, hidden scrollbar, hamburger toggling full vs icon rail with flyouts). Read before touching the layout, sidebar, navigation config or user menu.
globs: resources/views/components/layouts/**, resources/views/components/sidebar.blade.php, resources/views/components/user-menu.blade.php, resources/js/components/sidebar.js, resources/js/components/dropdown.js, config/navigation.php, config/user_menu.php, app/Support/Navigation.php
alwaysApply: false
---

# App shell layout

## App shell width & alignment
- **Content uses the full width next to the sidebar.** No `mx-auto max-w-*` on `<main>` or on page wrappers —
  a centered fixed-width column leaves empty gutters on wide screens and no longer lines up with the header.
- Header and main share ONE gutter class, `.page-gutter` (`px-4 sm:px-6 lg:px-8`), so the left edge of the page
  title lines up with the breadcrumb and the right edge of cards/tables lines up with the user menu.
  Never give header and main different horizontal padding.
- Width limits belong to **elements**, not the page: form fields `max-w-md`/`max-w-xl`, long text `max-w-prose`,
  both left-aligned. Cards, tables, panels and empty states stretch to the full content width.
- Verify at 1280 and 1920 px: the right edge of the content equals the right edge of the header content.

## User menu (top-right)
- The user's avatar (initials) + name in the top bar opens a dropdown (`<x-user-menu>`): header with name + email,
  then items from `config/user_menu.php` (e.g. โปรไฟล์, เปลี่ยนรหัสผ่าน, ความปลอดภัยบัญชี), a divider, and
  **ออกจากระบบ last** (a `POST /logout` form with `@csrf`, never a GET link).
- **No logout button in the sidebar** — account actions live only in this menu.
- Behaviour: `aria-haspopup="menu"`, `aria-expanded`, `role="menu"`/`menuitem`; opens on click, first item focused;
  ↑/↓ move, `Esc` closes and returns focus to the button, click outside or `Tab` closes. Menu is right-aligned
  to the button and never overflows the viewport. Below `sm` only the avatar shows (name inside the menu header).

## Sidebar navigation
- One menu definition only: `config/navigation.php` (top-level links and groups → items, each item with
  `route`, optional `can` ability and `active` pattern). Built by `App\Support\Navigation`; never hard-code menus in views.
- **Groups (main menus) expand/collapse on click. Default: every group collapsed.** Accordion: only one top-level
  group is open at a time — opening another collapses the previous. The group that contains the current page opens
  automatically so the active item is always visible (and other groups stay closed).
- **The open group is remembered per user on the server** (`{prefix}user_preferences`, key `sidebar`) —
  not in localStorage/cookies — so the same user sees the same state after logging in again or on another
  device, and each user only ever sees their own state. Saving: Alpine sends a debounced
  `PATCH /preferences/sidebar` (CSRF, `auth`, throttled); `expanded` is at most one key from the config whitelist.
- State is rendered server-side on first paint (`aria-expanded`, `style="display:none"` on closed groups,
  `data-sidebar-collapsed` on the shell) — no flash of the wrong state before Alpine starts.
- Preferences are loaded **once per request** (scoped `UserPreferences` service) — no duplicate queries.
- **No visible scrollbar, but still scrollable:** the nav uses `overflow-y-auto overscroll-contain scrollbar-none`
  (wheel, touch and keyboard scrolling keep working).
- **Hamburger / toggle button** in the top bar (`aria-controls="app-sidebar"`, `aria-expanded`, label "เปิด/ปิดเมนู"):
  - ≥ `lg` (1024 px): switches between **full** (w-64, icons + labels) and **icon rail** (w-16, icons only) —
    never hides the menu completely, the user must always be able to navigate. Saved per user (`collapsed`).
    Rail behaviour:
    - Every top-level link and every group has its own distinct icon (required in `config/navigation.php`).
    - Hovering/focusing an icon shows its label (`title` + `aria-label`; labels stay available to screen readers).
    - Clicking a group icon opens a **flyout** beside the rail (group title + its items); closes on item click,
      click outside, `Esc`, scroll or resize. The flyout never changes the saved expanded-groups state.
    - The group containing the current page is highlighted in the rail; the active item in the flyout.
  - < `lg`: sidebar is an off-canvas drawer with overlay, closed by default; closes on overlay click, `Esc`,
    or navigation. Not persisted.
- Group header = button (`aria-expanded`, `aria-controls`) with label + chevron that rotates; items are links with
  `aria-current="page"` on the active one. Icons from the single icon set (SVG), never emoji.
- Visual: group labels 13 px medium `ink-600`, items 14 px with 16 px icon, active item = subtle `brand-50`
  background + `brand-700` text (no heavy left bars, no gradients).
