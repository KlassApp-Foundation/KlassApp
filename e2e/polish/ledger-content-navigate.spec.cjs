// Ledger shell: in-content links swap in place through Livewire.navigate, and the exclusion list leaves
// downloads, new tabs, external links, anchors, file responses and pages outside the shell to the browser.
// Also: the phone drawer closes (scrim, body class, aria) when the window widens past 768px.
// Run: node e2e/polish/ledger-content-navigate.spec.cjs
const path = require('path');
const { createRequire } = require('module');
const requireFromApp = createRequire(path.resolve(__dirname, '../../package.json'));
const { chromium, webkit } = requireFromApp('playwright');

const root = path.resolve(__dirname, '../..');
const ORIGIN = 'http://shell.test';

function assert(cond, message) {
  if (!cond) throw new Error(message);
}

const LINKS = [
  // [id, attributes, expected: 'swap' or 'browser']
  ['enter-marks', 'href="/teacher/exam/marks"', 'swap'],
  ['continue', 'href="/teacher/exam/12/marks?step=2"', 'swap'],
  ['nested', 'href="/teacher/classes"><span id="nested-inner">Open', 'swap'],
  ['admin-page', 'href="/admin/teachers"', 'swap'],
  ['subadmin-page', 'href="/subadmin/dashboard"', 'swap'],
  ['sidebar-own', 'href="/teacher/timetable" wire:navigate', 'browser'],
  ['stateful-wizard', 'href="/admin/onboarding/wizard"', 'browser'],
  ['stateful-marks', 'href="/teacher/exam/12/marks/enter"', 'browser'],
  ['stateful-release', 'href="/admin/marks/releases"', 'browser'],
  ['new-tab', 'href="/teacher/events" target="_blank"', 'browser'],
  ['download-attr', 'href="/teacher/homeworks/file" download', 'browser'],
  ['opt-out', 'href="/teacher/notices" data-no-swap="uses a page-only widget"', 'browser'],
  ['mail', 'href="mailto:office@example.test"', 'browser'],
  ['external', 'href="https://example.org/teacher/x"', 'browser'],
  ['anchor', 'href="#top"', 'browser'],
  ['outside-shell', 'href="/parent/dashboard"', 'browser'],
  ['class-pdf', 'href="/teacher/reports/cards/5/pdf"', 'browser'],
  ['student-preview', 'href="/teacher/reports/cards/5/student/9/preview"', 'browser'],
  ['export', 'href="/teacher/attendance/export/5"', 'browser'],
  ['marks-template', 'href="/teacher/exam/12/marks/template"', 'browser'],
  ['sheet-download', 'href="/teacher/marks/sheet/download"', 'browser'],
  ['page-handler', 'href="/teacher/classes" id-handler', 'browser'],
];

function pageHtml() {
  const links = LINKS.map(([id, attrs]) => `<a id="${id}" ${attrs.replace(' id-handler', '')}>${id}</a>`).join('\n');
  return `<!doctype html><html><head></head><body data-ledger-shell class="ledger-shell"><div class="dashboard-content-area">${links}</div></body></html>`;
}

async function checkLinks(browser, name) {
  const page = await browser.newPage();
  await page.route(ORIGIN + '/**', (route) => {
    const url = route.request().url();
    if (url === ORIGIN + '/teacher/dashboard') return route.fulfill({ contentType: 'text/html', body: pageHtml() });
    return route.fulfill({ contentType: 'text/html', body: '<!doctype html><body>full load</body>' });
  });
  await page.goto(ORIGIN + '/teacher/dashboard');
  await page.evaluate(() => {
    window.__swaps = [];
    window.Livewire = { navigate: (url) => window.__swaps.push(url) };
    // A page handler that takes over its own link (a modal opener, for example).
    document.getElementById('page-handler').addEventListener('click', (e) => { e.preventDefault(); window.__handled = true; });
  });
  await page.addScriptTag({ path: path.join(root, 'public/js/ledger-content-navigate.js') });
  // Loaded twice (a second swap re-running it) must still bind once.
  await page.addScriptTag({ path: path.join(root, 'public/js/ledger-content-navigate.js') });

  for (const [id, , expected] of LINKS) {
    if (expected === 'browser') {
      const reason = await page.evaluate((i) => window.kaContentNavigateExclusion(document.getElementById(i)), id);
      if (id === 'sidebar-own' || id === 'page-handler') {
        // Not excluded by the list: Livewire's own wire:navigate, or a page handler, owns these.
      } else {
        assert(reason, `${name} ${id} should be excluded but has no reason`);
      }
    }
    const before = await page.evaluate(() => window.__swaps.length);
    // Registered after the handler under test, so it runs after it: it only stops a "browser" link from
    // leaving the test page. We count swaps.
    await page.evaluate(() => window.addEventListener('click', (e) => { if (!e.defaultPrevented) e.preventDefault(); }, { once: true }));
    await page.click('#' + (id === 'nested' ? 'nested-inner' : id));
    const after = await page.evaluate(() => window.__swaps.slice());
    const swapped = after.length === before + 1;
    if (expected === 'swap') assert(swapped, `${name} ${id} did not swap`);
    else assert(!swapped, `${name} ${id} swapped to ${after[after.length - 1]}`);
  }
  const swaps = await page.evaluate(() => window.__swaps);
  assert(swaps.length === 5, `${name} expected 5 swaps (one binding), got ${swaps.length}: ${swaps.join(', ')}`);
  assert(swaps[1] === ORIGIN + '/teacher/exam/12/marks?step=2', `${name} query string kept: ${swaps[1]}`);

  // Modifier click (open in new tab) is left to the browser.
  const beforeMod = await page.evaluate(() => window.__swaps.length);
  await page.evaluate(() => window.addEventListener('click', (e) => e.preventDefault(), { once: true }));
  await page.click('#enter-marks', { modifiers: [process.platform === 'darwin' ? 'Meta' : 'Control'] });
  assert((await page.evaluate(() => window.__swaps.length)) === beforeMod, `${name} modifier click swapped`);
  await page.close();
}

async function checkDrawer(browser, name) {
  const page = await browser.newPage();
  await page.setViewportSize({ width: 390, height: 844 });
  await page.setContent(`<!doctype html><body>
    <div id="sidebar-scrim" hidden></div>
    <div id="app"><button type="button" id="mobile-menu-trigger" aria-expanded="false" aria-controls="res_sidebar">Menu</button>
      <div id="res_sidebar" class="hidden"><button type="button" id="drawer-close">Close</button><a href="#x">Item</a></div>
      <main><button type="button" id="content-action">Action</button></main></div></body>`);
  await page.addScriptTag({ path: path.join(root, 'public/js/jquery.min.js') });
  await page.addScriptTag({ path: path.join(root, 'public/js/custom.js') });
  await page.click('#mobile-menu-trigger');
  const open = await page.evaluate(() => [document.body.classList.contains('ka-drawer-open'), document.getElementById('sidebar-scrim').hidden]);
  assert(open[0] === true && open[1] === false, `${name} drawer did not open ${open}`);

  await page.setViewportSize({ width: 1024, height: 768 });
  await page.waitForTimeout(100);
  const state = await page.evaluate(() => ({
    bodyOpen: document.body.classList.contains('ka-drawer-open'),
    scrimHidden: document.getElementById('sidebar-scrim').hidden,
    drawerHidden: document.getElementById('res_sidebar').classList.contains('hidden'),
    expanded: document.getElementById('mobile-menu-trigger').getAttribute('aria-expanded'),
    inert: document.querySelectorAll('[inert]').length,
  }));
  assert(!state.bodyOpen && state.scrimHidden && state.drawerHidden && state.expanded === 'false' && state.inert === 0,
    `${name} drawer still open after widening: ${JSON.stringify(state)}`);
  // The page under the old scrim takes a real click again.
  const hit = await page.evaluate(() => {
    const r = document.getElementById('content-action').getBoundingClientRect();
    return document.elementFromPoint(r.left + r.width / 2, r.top + r.height / 2).id;
  });
  assert(hit === 'content-action', `${name} content covered after widening: ${hit}`);
  await page.close();
}

async function run(browser, name) {
  await checkLinks(browser, name);
  await checkDrawer(browser, name);
}

(async () => {
  const chrome = await chromium.launch({ channel: 'chrome', headless: true });
  await run(chrome, 'chromium');
  await chrome.close();
  let webkitBrowser = null;
  try {
    webkitBrowser = await webkit.launch({ headless: true });
  } catch (error) {
    console.log('webkit SKIPPED (not installed: npx playwright install webkit)');
  }
  if (webkitBrowser) {
    await run(webkitBrowser, 'webkit');
    await webkitBrowser.close();
  }
  console.log('ledger-content-navigate pass');
})().catch((error) => {
  console.error(error.message || error);
  process.exit(1);
});
