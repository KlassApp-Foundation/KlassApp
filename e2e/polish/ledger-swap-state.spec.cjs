// Ledger shell: a page swap keeps the client-side state on <html>.
// Livewire's navigate copies the new page's <html> attributes onto the live element, which removed the
// toshi-collapsed / ka-toshi-docked classes and the --toshi-w width that the head prepaint had set. The
// head script never runs again, so after every swap Toshi docked open at 400px and the sidebar fell to the
// icon rail at 1024, whatever the teacher had chosen. This runs the real Livewire bundle and a real swap.
// Run: node e2e/polish/ledger-swap-state.spec.cjs
const path = require('path');
const { createRequire } = require('module');
const requireFromApp = createRequire(path.resolve(__dirname, '../../package.json'));
const { chromium, webkit } = requireFromApp('playwright');

const root = path.resolve(__dirname, '../..');
const ORIGIN = 'http://shell.test';

function assert(cond, message) {
  if (!cond) throw new Error(message);
}

// What the server renders: <html lang> only. The prepaint adds the state classes in the browser.
function pageHtml(name) {
  return `<!doctype html><html lang="en"><head>
<script>document.documentElement.classList.add('toshi-collapsed');</script>
<script src="/livewire.js"></script>
<script src="/ledger-swap-state.js" defer></script>
</head><body class="ledger-shell" data-ledger-shell><main id="page">${name}</main></body></html>`;
}

async function check(browser, name) {
  const page = await browser.newPage();
  await page.route(ORIGIN + '/**', (route) => {
    const url = new URL(route.request().url());
    if (url.pathname === '/livewire.js') return route.fulfill({ contentType: 'text/javascript', path: path.join(root, 'vendor/livewire/livewire/dist/livewire.js') });
    if (url.pathname === '/ledger-swap-state.js') return route.fulfill({ contentType: 'text/javascript', path: path.join(root, 'public/js/ledger-swap-state.js') });
    return route.fulfill({ contentType: 'text/html', body: pageHtml(url.pathname) });
  });
  await page.goto(ORIGIN + '/teacher/a');
  await page.waitForFunction(() => window.Livewire && typeof window.Livewire.navigate === 'function');
  await page.evaluate(() => {
    window.__loads = (window.__loads || 0) + 1;
    // Registered after the shell's listener, so its onSwap callback runs after the restore: what it
    // records is what the first frame after the swap paints.
    document.addEventListener('livewire:navigating', (e) => e.detail.onSwap(() => {
      window.__atSwap = { html: document.documentElement.className, w: document.documentElement.style.getPropertyValue('--toshi-w'), body: document.body.className };
    }));
  });

  async function swapTo(p) {
    await page.evaluate((u) => window.Livewire.navigate(u), p);
    await page.waitForFunction((u) => location.pathname === u && document.getElementById('page') && document.getElementById('page').textContent === u, p);
    await page.waitForTimeout(100);
    return page.evaluate(() => ({ atSwap: window.__atSwap, loads: window.__loads }));
  }

  // 1. Toshi closed (the default): it stays closed after the swap, and the body mirrors it.
  let r = await swapTo('/teacher/b');
  assert(r.loads === 1, `${name}: the swap reloaded the page`);
  assert(/\btoshi-collapsed\b/.test(r.atSwap.html), `${name}: closed Toshi lost toshi-collapsed on <html> at swap (got "${r.atSwap.html}")`);
  assert(!/\bka-toshi-docked\b/.test(r.atSwap.html), `${name}: closed Toshi came back docked`);
  assert(/\btoshi-collapsed\b/.test(r.atSwap.body), `${name}: body does not mirror toshi-collapsed at swap`);

  // 2. Toshi open and resized during the visit: open, at that width, after the swap.
  await page.evaluate(() => {
    const h = document.documentElement;
    h.classList.remove('toshi-collapsed');
    h.classList.add('ka-toshi-docked');
    h.style.setProperty('--toshi-w', '480px');
  });
  r = await swapTo('/teacher/c');
  assert(/\bka-toshi-docked\b/.test(r.atSwap.html) && !/\btoshi-collapsed\b/.test(r.atSwap.html), `${name}: open Toshi did not stay open (got "${r.atSwap.html}")`);
  assert(r.atSwap.w.trim() === '480px', `${name}: Toshi width was not kept (got "${r.atSwap.w}")`);
  assert(!/\btoshi-collapsed\b/.test(r.atSwap.body), `${name}: body says collapsed while Toshi is open`);

  // 3. Server attributes still apply (lang), and the back button keeps the current state too.
  const lang = await page.evaluate(() => document.documentElement.getAttribute('lang'));
  assert(lang === 'en', `${name}: lang attribute lost`);
  await page.goBack();
  await page.waitForFunction(() => location.pathname === '/teacher/b' && document.getElementById('page').textContent === '/teacher/b');
  await page.waitForTimeout(100);
  const back = await page.evaluate(() => document.documentElement.className);
  assert(/\bka-toshi-docked\b/.test(back) && !/\btoshi-collapsed\b/.test(back), `${name}: back button restored stale Toshi state (got "${back}")`);

  await page.close();
  console.log(`${name}: OK (closed stays closed, open stays open at its width, back button keeps state)`);
}

(async () => {
  const chrome = await chromium.launch({ channel: 'chrome', headless: true });
  try { await check(chrome, 'chromium'); } finally { await chrome.close(); }
  let wk = null;
  try { wk = await webkit.launch(); } catch (e) { console.log('webkit: SKIPPED (browser not installed)'); }
  if (wk) { try { await check(wk, 'webkit'); } finally { await wk.close(); } }
})().catch((e) => { console.error('FAIL:', e.message); process.exit(1); });
