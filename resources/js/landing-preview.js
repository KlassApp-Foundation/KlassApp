const observer = new IntersectionObserver((entries) => {
  entries.forEach(entry => { if (entry.isIntersecting) entry.target.classList.add('visible'); });
}, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });
document.querySelectorAll('.reveal').forEach(el => observer.observe(el));
const navbar = document.getElementById('navbar');
window.addEventListener('scroll', () => { navbar.classList.toggle('scrolled', window.scrollY > 10); }, { passive: true });

/* Mobile nav — toggle was previously a dead button (no panel, no handler). */
(function initMobileNav() {
  const toggle = document.getElementById('navbarMobileToggle');
  const panel = document.getElementById('navbarMobilePanel');
  if (!toggle || !panel) return;

  function setOpen(open) {
    panel.hidden = !open;
    panel.classList.toggle('is-open', open);
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    toggle.classList.toggle('is-open', open);
    document.body.classList.toggle('nav-open', open);
  }

  toggle.addEventListener('click', () => {
    setOpen(panel.hidden);
  });

  panel.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => setOpen(false));
  });

  window.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !panel.hidden) setOpen(false);
  });
})();

/* Hero role preview (landing-d1): one frame, four role screens. The frame's size
   follows data-role in CSS. Auto-advances every 5s while on screen; picking a tab
   or touching the frame stops it; the Pause/Play button toggles it. Reduced motion
   starts paused. */
(function initHeroRolePreview() {
  const frame = document.getElementById('heroFrame');
  const tabsEl = document.getElementById('heroRoleTabs');
  const play = document.getElementById('heroPlay');
  const label = document.getElementById('heroScreenLabel');
  if (!frame || !tabsEl || !play) return;

  const tabs = Array.from(tabsEl.querySelectorAll('.hero-tab'));
  const screens = Array.from(frame.querySelectorAll('.hero-screen'));
  const STEP = 5000;
  let i = 0;
  let auto = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let inView = false;
  let timer = null;

  function render() {
    const role = tabs[i].dataset.role;
    frame.dataset.role = role;
    screens.forEach((s) => s.classList.toggle('is-on', s.dataset.screen === role));
    tabs.forEach((t, ti) => {
      const on = ti === i;
      t.classList.toggle('is-on', on);
      t.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
    if (label) label.textContent = tabs[i].dataset.label || '';
    /* Restart the 5s fill on the active tab only while auto-playing. */
    tabsEl.classList.remove('is-running');
    if (auto && inView) { void tabsEl.offsetWidth; tabsEl.classList.add('is-running'); }
    play.textContent = auto ? 'Pause preview' : 'Play preview';
  }

  function schedule() {
    clearTimeout(timer);
    timer = null;
    if (auto && inView) timer = setTimeout(() => { i = (i + 1) % tabs.length; render(); schedule(); }, STEP);
  }

  function stopAuto() {
    if (!auto) return;
    auto = false;
    render();
    schedule();
  }

  tabs.forEach((t, ti) => t.addEventListener('click', () => { i = ti; auto = false; render(); schedule(); }));
  frame.addEventListener('pointerdown', stopAuto);
  play.addEventListener('click', () => { auto = !auto; render(); schedule(); });

  new IntersectionObserver((entries) => {
    entries.forEach((entry) => { inView = entry.isIntersecting; render(); schedule(); });
  }, { threshold: 0.25 }).observe(frame);

  render();
})();

/* Ledger dot ground: a few pixels of pointer parallax (off under reduced motion). */
(function initDotParallax() {
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const root = document.documentElement;
  document.addEventListener('pointermove', (e) => {
    root.style.setProperty('--px', ((e.clientX / innerWidth - 0.5) * 6).toFixed(1) + 'px');
    root.style.setProperty('--py', ((e.clientY / innerHeight - 0.5) * 6).toFixed(1) + 'px');
  }, { passive: true });
})();

/* Toshi chat demo: ask, Yes, done, one step every 2.2s while on screen. The markup ships
   the done state, which reduced motion keeps. */
(function initToshiChat() {
  const chat = document.getElementById('toshiChat');
  if (!chat || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  let step = 0;
  let timer = null;
  const start = () => {
    if (timer) return;
    chat.dataset.step = String(step);
    timer = setInterval(() => { step = (step + 1) % 5; chat.dataset.step = String(step); }, 2200);
  };
  const stop = () => { clearInterval(timer); timer = null; };
  new IntersectionObserver(([e]) => (e.isIntersecting ? start() : stop()), { threshold: 0.25 }).observe(chat);
})();

/* Announcement bar — dismissible, remembered across reloads. */
(function initAnnounce() {
  const bar = document.getElementById('announceBar');
  const btn = document.getElementById('announceClose');
  if (!bar || !btn) return;
  try { if (localStorage.getItem('ka-announce-dismissed') === '1') { bar.hidden = true; return; } } catch (e) { /* storage blocked */ }
  btn.addEventListener('click', () => {
    bar.hidden = true;
    try { localStorage.setItem('ka-announce-dismissed', '1'); } catch (e) { /* storage blocked */ }
  });
})();

/* How it works: scale the fixed 1120x650 stage to its column. Phones crop to the core
   (a 320px-wide window), so the scale there is width / 320. */
(function initHowStage() {
  const fit = document.getElementById('howStage');
  if (!fit) return;
  const phone = window.matchMedia('(max-width: 900px)');
  const size = () => {
    const w = fit.clientWidth;
    if (w > 0) fit.style.setProperty('--hw-s', String(w / (phone.matches ? 320 : 1120)));
  };
  new ResizeObserver(size).observe(fit);
  phone.addEventListener('change', size);
  size();
})();
