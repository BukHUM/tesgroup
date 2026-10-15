/* Mockup behaviour only (vanilla JS). The app implements the same behaviour in Flutter:
   groups/panels are saved per user via UserPreferences — mockups keep state in memory only. */
(() => {
  const $ = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];
  const shell = $('.shell');
  const large = () => window.matchMedia('(min-width: 1024px)').matches;

  // Sidebar groups: collapsed by default, the active group is rendered open in the HTML.
  $$('.nav-group__header').forEach((btn) => btn.addEventListener('click', (event) => {
    if (shell?.dataset.rail === 'true' && large()) return openFlyout(btn, event);
    const open = btn.getAttribute('aria-expanded') !== 'true';
    btn.setAttribute('aria-expanded', String(open));
    $('#' + btn.getAttribute('aria-controls')).hidden = !open;
  }));

  // Hamburger: ≥ 1024 full ↔ icon rail; < 1024 drawer + scrim.
  const toggle = $('[data-action="toggle-nav"]');
  const scrim = $('.scrim');
  const closeDrawer = () => { shell.dataset.drawer = 'closed'; scrim.hidden = true; toggle.setAttribute('aria-expanded', 'false'); };
  toggle?.addEventListener('click', () => {
    if (large()) {
      const rail = shell.dataset.rail !== 'true';
      shell.dataset.rail = String(rail);
      toggle.setAttribute('aria-expanded', String(!rail));
      $$('.sidebar [data-label]').forEach((el) => { el.title = rail ? el.dataset.label : ''; });
    } else {
      const open = shell.dataset.drawer !== 'open';
      shell.dataset.drawer = open ? 'open' : 'closed';
      scrim.hidden = !open;
      toggle.setAttribute('aria-expanded', String(open));
    }
  });
  scrim?.addEventListener('click', closeDrawer);

  // Rail flyout: group title + items beside the rail; never changes saved group state.
  let flyout = null;
  function closeFlyout() { flyout?.remove(); flyout = null; }
  function openFlyout(btn, event) {
    event.stopPropagation();
    closeFlyout();
    const group = btn.closest('.nav-group');
    const rect = btn.getBoundingClientRect();
    flyout = document.createElement('div');
    flyout.className = 'flyout';
    flyout.setAttribute('role', 'menu');
    flyout.innerHTML = `<div class="flyout__title">${btn.dataset.label}</div>` +
      $$('.nav-group__items .nav-item', group).map((a) => a.outerHTML).join('');
    flyout.style.top = rect.top + 'px';
    flyout.style.insetInlineStart = rect.right + 8 + 'px';
    document.body.append(flyout);
    $('a', flyout)?.focus();
  }
  document.addEventListener('click', (e) => { if (flyout && !flyout.contains(e.target)) closeFlyout(); });
  window.addEventListener('resize', closeFlyout);
  window.addEventListener('scroll', closeFlyout, true);

  // User menu: click to open, first item focused, ↑/↓ move, Esc closes and returns focus.
  const menuBtn = $('.user-menu__button');
  const menu = $('#user-menu');
  const items = () => $$('.menu__item', menu);
  const setMenu = (open) => {
    menu.hidden = !open;
    menuBtn.setAttribute('aria-expanded', String(open));
    if (open) items()[0]?.focus();
  };
  menuBtn?.addEventListener('click', (e) => { e.stopPropagation(); setMenu(menu.hidden); });
  menu?.addEventListener('keydown', (e) => {
    const list = items(); const i = list.indexOf(document.activeElement);
    if (e.key === 'ArrowDown') { e.preventDefault(); list[(i + 1) % list.length].focus(); }
    if (e.key === 'ArrowUp') { e.preventDefault(); list[(i - 1 + list.length) % list.length].focus(); }
    if (e.key === 'Tab') setMenu(false);
  });
  document.addEventListener('click', (e) => { if (menu && !menu.hidden && !menu.contains(e.target)) setMenu(false); });
  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    if (menu && !menu.hidden) { setMenu(false); menuBtn.focus(); }
    closeFlyout();
    if (shell?.dataset.drawer === 'open') closeDrawer();
    $('.sheet')?.remove(); $('.sheet-backdrop')?.remove();
  });

  // Settings panels: collapsed by default, chevron rotates.
  $$('.panel__header').forEach((btn) => btn.addEventListener('click', () => {
    const open = btn.getAttribute('aria-expanded') !== 'true';
    btn.setAttribute('aria-expanded', String(open));
    $('#' + btn.getAttribute('aria-controls')).hidden = !open;
  }));

  // Copy buttons.
  $$('[data-copy]').forEach((btn) => btn.addEventListener('click', async () => {
    try { await navigator.clipboard.writeText(btn.dataset.copy); } catch { /* mockup only */ }
    btn.title = 'คัดลอกแล้ว';
  }));

  // Secret fields: "เปลี่ยนค่า" reveals an empty input (empty = keep old value).
  $$('[data-secret-change]').forEach((btn) => btn.addEventListener('click', () => {
    const wrap = btn.closest('.field');
    $('.secret', wrap).hidden = true;
    $('.secret-edit', wrap).hidden = false;
    $('input', wrap).focus();
  }));

  // Review bar: switch mockup states (normal / empty / loading / error / many / validation).
  $$('.review-bar [data-state]').forEach((btn) => btn.addEventListener('click', () => {
    $$('.review-bar [data-state]').forEach((b) => b.setAttribute('aria-pressed', String(b === btn)));
    document.body.dataset.state = btn.dataset.state;
    document.dispatchEvent(new CustomEvent('mockup:state', { detail: btn.dataset.state }));
  }));

  window.Mockup = { $, $$ };
})();
