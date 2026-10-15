---
description: App shell layout — full-width content aligned with the top bar (shared AppGutter), top-right user menu (profile, logout last), and navigation (groups collapsed by default and remembered per user, hidden scrollbar, hamburger toggling full sidebar vs icon rail with tooltips and flyouts on ≥1024 px, drawer below). Read before touching the shell, sidebar, navigation config, router shell or user menu.
globs: lib/ui/shell/**/*.dart, lib/navigation/**/*.dart, lib/core/preferences/**/*.dart, docs/mockups/_shared/**
alwaysApply: false
---

# App shell layout

## App shell width & alignment
- **Content uses the full width next to the navigation.** No `Center` + `ConstrainedBox(maxWidth: …)` around a
  screen body — a centered fixed-width column leaves empty gutters on tablets/desktop and no longer lines up
  with the top bar.
- Top bar and body share ONE gutter: `AppGutter.horizontal(context)` (16 / 24 / 32 at < 640 / < 1024 / ≥ 1024 px).
  Screens wrap their body in `AppPage`, which applies it. Never give the top bar and the body different horizontal padding.
- Width limits belong to **elements**, not the screen: form fields `AppLayout.fieldMaxWidth`/`fieldMaxWidthWide`,
  long text `AppLayout.proseMaxWidth`, all start-aligned. Cards, tables, panels and empty states stretch to the full width.
- Verify at 1280 and 1920 px (desktop/web/large tablets): the end edge of the content equals the end edge of the top bar content.
- Respect safe areas (`SafeArea` in the shell, not in every screen).

## User menu (top-right)
- The avatar (initials) + name in the top bar opens `UserMenu` (`MenuAnchor`): header with name + email, then items from
  `lib/navigation/user_menu_config.dart` (e.g. โปรไฟล์, เปลี่ยนรหัสผ่าน, ความปลอดภัยบัญชี), a divider, and
  **ออกจากระบบ last** (calls `SessionNotifier.signOut()` — revokes the token on the server, clears local data).
- **No logout or account items in the sidebar/drawer** — account actions live only in this menu.
- Behaviour: opens on tap/click; keyboard ↑/↓ move, `Esc` closes and returns focus to the button, tap outside closes.
  The menu is end-aligned to the button and never overflows the screen. Below 640 px only the avatar shows
  (name inside the menu header). Avatar button has a semantics label ("เมนูบัญชีผู้ใช้").

## Navigation
- One menu definition only: `lib/navigation/nav_config.dart` (`NavConfig.entries`: top-level `NavLink`s and
  `NavGroup`s → items; each item with `route`, optional `ability`, an `icon`, and a label from ARB).
  Never hard-code menus in widgets. `test/navigation/nav_config_test.dart` checks keys, icons and routes.
- **Groups expand/collapse on tap. Default: every group collapsed.** The group that contains the current location
  opens automatically so the active item is always visible (`NavState.isOpen(key, activeGroupKey:, location:)`).
- **Expanded groups are remembered per user** through `UserPreferences` key `sidebar`
  (`{"expanded": [...], "collapsed": bool}`):
  - backend present → `RemotePreferenceStore` (`GET /api/v1/me/preferences`, `PATCH /api/v1/me/preferences/{name}`), so the state follows the user
    to other devices and survives re-install;
  - no backend → `LocalPreferenceStore` (`{prefix}user_preferences`, unique `(user_id, name)`), keyed by the signed-in
    user's public id.
  Never `shared_preferences` or a global key; each user only ever sees their own state. Group keys are validated
  against `NavConfig.groupKeys` on load and save. Saves are debounced (500 ms).
- Preferences load **once per session** (`userPreferencesProvider` rebuilds only when the user changes) — no duplicate
  queries or requests. The shell renders the saved state on first frame; while preferences load, groups render collapsed
  except the active group (no flash of wrong state afterwards).
- **No visible scrollbar, but still scrollable:** the nav list uses
  `ScrollConfiguration(behavior: ScrollConfiguration.of(context).copyWith(scrollbars: false))`; wheel, touch and keyboard
  scrolling keep working.
- **Hamburger / toggle button** in the top bar (tooltip + semantics label "เปิด/ปิดเมนู", `expanded` state):
  - ≥ 1024 px: switches between **full** (`AppLayout.sidebarFull` = 256, icons + labels) and **icon rail**
    (`AppLayout.sidebarRail` = 64, icons only) — never hides the navigation completely. Saved per user (`collapsed`).
    Rail behaviour:
    - Every top-level link and every group has its own distinct icon (required in `nav_config.dart`).
    - Hover/focus on an icon shows its label (`Tooltip` + semantics label).
    - Tapping a group icon opens a **flyout** beside the rail (`MenuAnchor`, aligned top-end: group title + its items);
      closes on item tap, tap outside or `Esc`. The flyout never changes the saved expanded-groups state.
    - The group containing the current location is highlighted in the rail; the active item in the flyout.
  - < 1024 px: navigation is a `Drawer` (modal, scrim), closed by default; closes on scrim tap, back gesture/`Esc`,
    or navigation. The drawer open state is not persisted; expanded groups still are.
- Group header = button (semantics `button`, `expanded`) with icon, label and a chevron that rotates; items are links with
  `Semantics(selected: true)` on the active one. Icons from `AppIcons` (SVG-based icon font), never emoji.
- Visual: group labels 13 px medium `ink-600`, items 14 px with 16 px icon, active item = subtle `brand-50` background
  + `brand-700` text (no heavy side bars, no gradients). Touch targets stay ≥ 48 dp tall.

## Router integration
- go_router `ShellRoute` builds `AppShell(location: state.uri.path, child: child)`; guest redirect happens in `redirect`.
- Routes and nav entries share paths through constants in `nav_config.dart` / `app_router.dart` — no duplicated strings.
