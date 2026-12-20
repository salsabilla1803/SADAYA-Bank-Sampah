'use strict';
(() => {
  // Native HTML forms: never cancel, lock or replace the submit action.
  document.querySelectorAll('[data-password-toggle]').forEach(toggle => {
    const input = document.getElementById(toggle.getAttribute('aria-controls'));
    if (!input) return;
    toggle.hidden = false;
    toggle.addEventListener('click', () => {
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      toggle.textContent = show ? 'Sembunyikan' : 'Lihat';
      toggle.setAttribute('aria-pressed', String(show));
    });
  });
  const menu = document.querySelector('[data-menu]');
  const sidebar = document.getElementById('sidebar');
  const backdrop = document.querySelector('[data-menu-backdrop]');
  if (!menu || !sidebar) return;
  const setOpen = open => {
    document.body.classList.toggle('menu-open', open);
    menu.setAttribute('aria-expanded', String(open));
    if (backdrop) backdrop.hidden = !open;
  };
  menu.setAttribute('aria-controls','sidebar');
  menu.addEventListener('click', () => setOpen(!document.body.classList.contains('menu-open')));
  if (backdrop) backdrop.addEventListener('click', () => setOpen(false));
  sidebar.querySelectorAll('a').forEach(a => a.addEventListener('click', () => setOpen(false)));
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && document.body.classList.contains('menu-open')) { setOpen(false); menu.focus(); } });
  const media = window.matchMedia('(min-width:761px)');
  const reset = () => { if (media.matches) setOpen(false); };
  if (media.addEventListener) media.addEventListener('change', reset); else media.addListener(reset);
  window.addEventListener('pageshow', () => setOpen(false));
})();
