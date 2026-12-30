/* N³ 1.0 · Optional. Farbauswahl und ausklappbare Navigation je .n3-Bereich. */
(() => {
  const valid = value => ['system','light','dark'].includes(value);
  document.querySelectorAll('.n3').forEach(root => {
    const theme = root.querySelector('[data-n3-picker]');
    if (theme) {
      const storageKey = root.dataset.n3Storage;
      let choice = root.dataset.n3Theme;
      try {
        const stored = storageKey && localStorage.getItem(storageKey);
        if (valid(stored)) choice = stored;
      } catch { /* Lokale Dateien können ohne Webspeicher geöffnet werden. */ }
      theme.value = valid(choice) ? choice : 'system';
      root.dataset.n3Theme = theme.value;
      theme.addEventListener('change', () => {
        if (!valid(theme.value)) return;
        root.dataset.n3Theme = theme.value;
        try { if (storageKey) localStorage.setItem(storageKey,theme.value); } catch {}
      });
    }
    root.querySelectorAll('[data-n3-toggle]').forEach(button => {
      const nav = document.getElementById(button.getAttribute('aria-controls'));
      if (!nav || !root.contains(nav)) return;
      const compact = window.matchMedia(nav.classList.contains('n3-sidenav')
        ? '(max-width: 63.999rem)' : '(max-width: 47.499rem)');
      function show(open) {
        button.setAttribute('aria-expanded',String(open));
        nav.dataset.collapsed = String(!open);
        button.setAttribute('aria-label',open ? 'Menü schließen':'Menü öffnen');
        const line = button.querySelector('path');
        if(line)line.setAttribute('d',open ? 'M6 6 18 18 M6 18 18 6':'M3 6h18 M3 12h18 M3 18h18');
      }
      function sync() { show(!compact.matches); }
      sync();
      button.hidden = false;
      button.addEventListener('click',()=>show(nav.dataset.collapsed === 'true'));
      nav.addEventListener('click',e=>{
        if (compact.matches && e.target.closest('a')) show(false);
      });
      root.addEventListener('keydown',e=>{
        if (e.key==='Escape' && compact.matches && nav.dataset.collapsed === 'false') {
          show(false);
          button.focus();
        }
      });
      if (compact.addEventListener) compact.addEventListener('change',sync);
      else compact.addListener(sync);
    });
  });
})();
