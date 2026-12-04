// Ledger shell: a page's own script starts after a swap, once, and cleans up when the page is left.
// A page swapped in by Livewire runs its body scripts again, but DOMContentLoaded and load never fire,
// so a page script waiting for them sat inert (marks entry showed "Saved" for 157; the attendance
// register never painted its counts). Page scripts start with window.kaOnPageReady (layouts/app.blade.php)
// and remove their document and window listeners with window.kaOnPageLeave. Real Livewire bundle, real swap.
// Run: node e2e/polish/ledger-page-scripts.spec.cjs
const path = require('path');
const fs = require('fs');
const { createRequire } = require('module');
const requireFromApp = createRequire(path.resolve(__dirname, '../../package.json'));
const { chromium, webkit } = requireFromApp('playwright');

const root = path.resolve(__dirname, '../..');
const ORIGIN = 'http://shell.test';

function assert(cond, message) {
  if (!cond) throw new Error(message);
}

// The helper exactly as the layout renders it (the inline <script> that defines kaOnPageReady).
const layout = fs.readFileSync(path.join(root, 'resources/views/layouts/app.blade.php'), 'utf8');
const helper = (layout.match(/<script>\s*(window\.kaOnPageReady[\s\S]*?)<\/script>/) || [])[1];

// A page script written the way the teacher pages now are: start on kaOnPageReady, bind a window
// listener, remove it on kaOnPageLeave. It records what it saw when it started.
function pageScript(name) {
  return `<script>
    window.kaOnPageReady(function () {
      var el = document.getElementById('page');
      window.__starts.push({ page: '${name}', seen: el ? el.textContent : null });
      function onOnline() { window.__online.push('${name}'); }
      window.addEventListener('online', onOnline);
      window.kaOnPageLeave(function () { window.removeEventListener('online', onOnline); window.__left.push('${name}'); });
    });
  </script>`;
}

function pageHtml(name) {
  return `<!doctype html><html lang="en"><head>
<script>window.__starts = window.__starts || []; window.__online = window.__online || []; window.__left = window.__left || [];</script>
<script>${helper}</script>
<script src="/livewire.js"></script>
</head><body class="ledger-shell" data-ledger-shell><main id="page">${name}</main>${pageScript(name)}</body></html>`;
}

async function check(browser, name) {
  assert(helper, 'kaOnPageReady is not defined inline in layouts/app.blade.php');
  const page = await browser.newPage();
  await page.route(ORIGIN + '/**', (route) => {
    const url = new URL(route.request().url());
    if (url.pathname === '/livewire.js') return route.fulfill({ contentType: 'text/javascript', path: path.join(root, 'vendor/livewire/livewire/dist/livewire.js') });
    return route.fulfill({ contentType: 'text/html', body: pageHtml(url.pathname) });
  });
  let loads = 0;
  page.on('request', (rq) => { if (rq.isNavigationRequest() && rq.frame() === page.mainFrame()) loads++; });

  await page.goto(ORIGIN + '/teacher/a');
  await page.waitForFunction(() => window.Livewire && typeof window.Livewire.navigate === 'function');
  let s = await page.evaluate(() => ({ starts: window.__starts.slice() }));
  assert(s.starts.length === 1 && s.starts[0].seen === '/teacher/a', `${name}: full load did not start the page script once: ${JSON.stringify(s)}`);

  async function swapTo(p) {
    await page.evaluate((u) => window.Livewire.navigate(u), p);
    await page.waitForFunction((u) => location.pathname === u && document.getElementById('page').textContent === u, p);
    await page.waitForTimeout(150);
  }

  await swapTo('/teacher/b');
  await swapTo('/teacher/c');
  await page.evaluate(() => window.dispatchEvent(new Event('online')));
  s = await page.evaluate(() => ({ starts: window.__starts.slice(), online: window.__online.slice(), left: window.__left.slice() }));

  assert(loads === 1, `${name}: a swap reloaded the page (${loads} document loads)`);
  const pages = s.starts.map((x) => x.page);
  assert(JSON.stringify(pages) === JSON.stringify(['/teacher/a', '/teacher/b', '/teacher/c']), `${name}: page scripts did not each start once after a swap: ${JSON.stringify(s.starts)}`);
  assert(s.starts.every((x) => x.seen === x.page), `${name}: a page script started before its page was in place: ${JSON.stringify(s.starts)}`);
  assert(JSON.stringify(s.left) === JSON.stringify(['/teacher/a', '/teacher/b']), `${name}: leaving a page did not run its cleanup: ${JSON.stringify(s.left)}`);
  assert(JSON.stringify(s.online) === JSON.stringify(['/teacher/c']), `${name}: a left page's window listener still ran: ${JSON.stringify(s.online)}`);

  await page.close();
  console.log(`${name}: OK (starts once per page after a swap, cleans up on leave, 1 document load)`);
}

(async () => {
  const chrome = await chromium.launch({ channel: 'chrome', headless: true });
  try { await check(chrome, 'chromium'); } finally { await chrome.close(); }
  let wk = null;
  try { wk = await webkit.launch(); } catch (e) { console.log('webkit: SKIPPED (browser not installed)'); }
  if (wk) { try { await check(wk, 'webkit'); } finally { await wk.close(); } }
})().catch((e) => { console.error('FAIL:', e.message); process.exit(1); });
