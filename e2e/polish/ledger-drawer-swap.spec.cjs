// Ledger shell, phone: a page swapped in from the open drawer must not start a second Livewire.
// While the drawer is open, custom.js marks everything outside it inert. It used to mark the body's
// <script data-navigate-once> for Livewire too. Livewire decides whether to run a body script again by
// hashing its tag, so the inert attribute made the Livewire script look new: it ran a second time,
// "Detected multiple instances of Livewire running", Livewire.navigate was undefined, and every link
// after the first drawer swap was a full page load (found by the PR 1 marks click-through at 390).
// Real Livewire bundle, real custom.js, real swap. Run: node e2e/polish/ledger-drawer-swap.spec.cjs
const path = require('path');
const { createRequire } = require('module');
const requireFromApp = createRequire(path.resolve(__dirname, '../../package.json'));
const { chromium } = requireFromApp('playwright');

const root = path.resolve(__dirname, '../..');
const ORIGIN = 'http://shell.test';

function assert(cond, message) {
  if (!cond) throw new Error(message);
}

function pageHtml(name) {
  return `<!doctype html><html lang="en"><head><meta charset="utf-8">
<script src="/jquery.min.js"></script>
<script src="/custom.js" defer></script>
</head><body class="ledger-shell" data-ledger-shell>
<button type="button" id="mobile-menu-trigger" aria-expanded="false">Menu</button>
<div id="sidebar-scrim" hidden></div>
<aside><div id="res_sidebar" class="hidden"><a href="/teacher/b" wire:navigate aria-label="Next">Next</a></div></aside>
<main id="page">${name}</main>
<script src="/livewire.js" data-csrf="token" data-update-uri="/livewire/update" data-navigate-once="true"></script>
</body></html>`;
}

(async () => {
  const browser = await chromium.launch(process.env.PW_CHANNEL ? { channel: process.env.PW_CHANNEL } : {});
  const page = await browser.newPage({ viewport: { width: 390, height: 844 } });
  const warnings = [];
  page.on('console', (m) => { if (/multiple instances/i.test(m.text())) warnings.push(m.text()); });
  await page.route(ORIGIN + '/**', (route) => {
    const url = new URL(route.request().url());
    if (url.pathname === '/livewire.js') return route.fulfill({ contentType: 'text/javascript', path: path.join(root, 'vendor/livewire/livewire/dist/livewire.js') });
    if (url.pathname === '/jquery.min.js') return route.fulfill({ contentType: 'text/javascript', path: path.join(root, 'public/js/jquery.min.js') });
    if (url.pathname === '/custom.js') return route.fulfill({ contentType: 'text/javascript', path: path.join(root, 'public/js/custom.js') });
    return route.fulfill({ contentType: 'text/html; charset=utf-8', body: pageHtml(url.pathname) });
  });
  let loads = 0;
  page.on('request', (rq) => { if (rq.isNavigationRequest() && rq.frame() === page.mainFrame()) loads++; });

  await page.goto(ORIGIN + '/teacher/a');
  await page.waitForFunction(() => window.Livewire && typeof window.Livewire.navigate === 'function');
  await page.evaluate(() => { window.__firstLivewire = window.Livewire; });

  await page.click('#mobile-menu-trigger');
  const inertScripts = await page.evaluate(() => Array.from(document.querySelectorAll('body > script[inert]')).length);
  assert(inertScripts === 0, `the open drawer marked ${inertScripts} body script(s) inert`);
  assert(await page.evaluate(() => document.querySelector('main').hasAttribute('inert')), 'the open drawer no longer makes the page inert');

  await page.click('#res_sidebar a');
  await page.waitForFunction(() => document.getElementById('page') && document.getElementById('page').textContent === '/teacher/b');
  await page.waitForTimeout(200);
  const after = await page.evaluate(() => ({ same: window.Livewire === window.__firstLivewire, nav: typeof window.Livewire.navigate }));
  assert(warnings.length === 0, `a second Livewire started after the drawer swap: ${warnings.join('; ')}`);
  assert(after.same && after.nav === 'function', `Livewire after the drawer swap: ${JSON.stringify(after)}`);

  // The next link still swaps.
  await page.evaluate(() => window.Livewire.navigate('/teacher/c'));
  await page.waitForFunction(() => document.getElementById('page').textContent === '/teacher/c');
  assert(loads === 1, `full page loads: ${loads} (expected only the first)`);

  await browser.close();
  console.log('ledger-drawer-swap: OK (no inert scripts, one Livewire after a drawer swap, 1 document load)');
})().catch((e) => { console.error('FAIL:', e.message); process.exit(1); });
