// Top-bar year switch and the release approvals list, in the real app.
// Year switch: the Ledger select (.ds-input), compact, label "Year" inline on its left, the same height as
// the search box beside it, on every admin page that shows it (checked on Students, Teachers and the
// release page at 1440 and 1024; the dashboards do not show it). A person picks another year and the choice sticks after a reload; they
// pick the current year back. On the phone the top bar hides it and the drawer carries the same select.
// Release marks: the approved-subjects list is a Ledger card with Ledger row spacing (14px 18px), its last
// row has no line under it, and a long list shows five rows and "Show N more", which opens and closes.
// Run: KA_BASE=http://127.0.0.1:8121 KA_EMAIL=<admin email> KA_PASSWORD=<password> node e2e/polish/topbar-year-release-list.spec.cjs
// The login is read from the environment only; never write one into this file. The demo school needs two
// academic years and a release page with more than five subjects.
const path = require('path');
const { createRequire } = require('module');
const requireFromApp = createRequire(path.resolve(__dirname, '../../package.json'));
const { chromium } = requireFromApp('playwright');

const BASE = (process.env.KA_BASE || 'http://127.0.0.1:8100').replace(/\/$/, '');
const EMAIL = process.env.KA_EMAIL;
const PASSWORD = process.env.KA_PASSWORD;
const PAGES = ['/admin/students', '/admin/teachers', '/admin/marks/releases/new'];
const RELEASE = '/admin/marks/releases/new';

function assert(cond, message) {
  if (!cond) throw new Error(message);
}

const rect = (el) => {
  const r = el.getBoundingClientRect();
  return { left: r.left, right: r.right, top: r.top, bottom: r.bottom, height: r.height, mid: r.top + r.height / 2 };
};

async function yearSwitch(page, label) {
  await page.waitForSelector('.navbar .dashboard-ay-select option', { state: 'attached', timeout: 15000 });
  const m = await page.evaluate((rectSrc) => {
    const rect = new Function(`return (${rectSrc})`)();
    const select = document.querySelector('.navbar .dashboard-ay-select');
    const lab = document.querySelector('.navbar .dashboard-ay-label');
    const search = document.querySelector('#command-palette-trigger');
    return { cls: select.className, select: rect(select), label: rect(lab), labelText: lab.textContent.trim(), search: rect(search) };
  }, rect.toString());
  assert(m.cls.split(/\s+/).includes('ds-input'), `${label}: the year switch is the Ledger select (class "${m.cls}")`);
  assert(m.labelText === 'Year', `${label}: the label reads "Year" (got "${m.labelText}")`);
  assert(Math.abs(m.select.height - m.search.height) <= 1, `${label}: the year select is the search box's height (${m.select.height} vs ${m.search.height})`);
  assert(m.select.height <= 40.5, `${label}: the year select is compact (${m.select.height}px)`);
  assert(m.label.right <= m.select.left + 1 && Math.abs(m.label.mid - m.select.mid) <= 2, `${label}: the label sits inline, left of the select`);
}

async function pickYear(page, label) {
  const select = page.locator('.navbar .dashboard-ay-select');
  const options = await select.locator('option').evaluateAll((os) => os.map((o) => ({ value: o.value, text: o.textContent.trim() })));
  assert(options.length >= 2, `${label}: the demo school has two years to switch between`);
  const current = await select.inputValue();
  const other = options.find((o) => o.value !== current);
  // Picking a year saves it for this session and reloads the page.
  const reloaded = async (value) => {
    await select.click();
    await Promise.all([page.waitForEvent('load'), select.selectOption(value)]);
    await page.waitForLoadState('networkidle');
    await page.waitForFunction((v) => {
      const el = document.querySelector('.navbar .dashboard-ay-select');
      return el && el.value === v;
    }, value, { timeout: 10000 }).catch(() => {});
    return select.inputValue();
  };
  const viewing = await reloaded(other.value);
  // Put the current year back whatever happened, then judge.
  const back = await reloaded(current);
  assert(back === current, `${label}: picking the current year back sticks (shows ${back})`);
  assert(viewing === other.value, `${label}: picking ${other.text} sticks after a reload (shows ${viewing})`);
}

async function approvalsList(page, label) {
  const m = await page.evaluate(() => {
    const list = document.querySelector('[data-testid="release-subject-approvals"]');
    if (!list) return null;
    const rows = [...list.querySelectorAll('[data-testid="release-subject-approval"]')];
    const shown = rows.filter((r) => r.offsetParent);
    const cs = getComputedStyle(rows[0]);
    const box = list.getBoundingClientRect();
    const lastShown = shown[shown.length - 1];
    return {
      card: list.classList.contains('ka-card'), rows: rows.length, shown: shown.length,
      pad: cs.padding, insetLeft: (() => { const t = document.createRange(); t.selectNodeContents(rows[0]); return t.getBoundingClientRect().left - box.left; })(),
      lastLine: getComputedStyle(lastShown).borderBottomWidth,
      button: (document.querySelector('.ka-rel-approvals .fold-list__button') || {}).textContent || '',
    };
  });
  assert(m, `${label}: the approved-subjects list is on the page`);
  assert(m.card, `${label}: the list is a Ledger card`);
  assert(m.pad === '14px 18px', `${label}: each row has the Ledger row padding (got ${m.pad})`);
  assert(m.insetLeft >= 18, `${label}: row text is inset from the card edge (${m.insetLeft}px)`);
  assert(m.rows > 5, `${label}: the demo list is long enough to fold (${m.rows} rows)`);
  assert(m.shown === 5, `${label}: a long list shows five rows first (shows ${m.shown})`);
  assert(/Show \d+ more/.test(m.button), `${label}: it offers "Show N more" (got "${m.button.trim()}")`);
  const more = page.locator('.ka-rel-approvals .fold-list__button');
  await more.click();
  const open = await page.evaluate(() => [...document.querySelectorAll('[data-testid="release-subject-approval"]')].filter((r) => r.offsetParent).length);
  assert(open === m.rows, `${label}: "Show ${m.rows - 5} more" shows every row (${open} of ${m.rows})`);
  const lastLine = await page.evaluate(() => {
    const rows = document.querySelectorAll('[data-testid="release-subject-approval"]');
    return getComputedStyle(rows[rows.length - 1]).borderBottomWidth;
  });
  assert(lastLine === '0px', `${label}: the last row has no line under it against the card edge (${lastLine})`);
  await more.click();
  const closed = await page.evaluate(() => [...document.querySelectorAll('[data-testid="release-subject-approval"]')].filter((r) => r.offsetParent).length);
  assert(closed === 5, `${label}: "Show less" folds it back to five (${closed})`);
}

async function phoneDrawer(page, label) {
  assert(!(await page.locator('.navbar .dashboard-ay-selector').isVisible()), `${label}: the top bar hides the year switch on the phone`);
  await page.click('#mobile-menu-trigger');
  const drawer = page.locator('.drawer-year .dashboard-ay-select');
  await drawer.waitFor({ state: 'visible', timeout: 5000 });
  const cls = await drawer.getAttribute('class');
  assert(cls.split(/\s+/).includes('ds-input'), `${label}: the drawer year switch is the Ledger select (class "${cls}")`);
}

async function login(context) {
  const page = await context.newPage();
  await page.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
  await page.fill('input[name="email"]', EMAIL);
  await page.fill('input[name="password"]', PASSWORD);
  await Promise.all([page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 30000 }), page.locator('[data-testid="account-submit"], button[type="submit"]').first().click()]);
  await page.close();
}

(async () => {
  assert(EMAIL && PASSWORD, 'set KA_EMAIL and KA_PASSWORD to an admin login on KA_BASE');
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  await context.addInitScript(() => { try { localStorage.setItem('toshi_split_collapsed', '1'); } catch (e) {} });
  await login(context);
  const failures = [];
  let passed = 0;
  const run = async (label, width, height, p, fn) => {
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', (e) => errors.push(String(e)));
    await page.setViewportSize({ width, height });
    try {
      await page.goto(`${BASE}${p}`, { waitUntil: 'networkidle' });
      await fn(page, label);
      assert(errors.length === 0, `${label}: page errors: ${errors.join('; ')}`);
      passed += 1;
      console.log(`ok   ${label}`);
    } catch (e) {
      failures.push(e.message.split('\n')[0]);
      console.log(`FAIL ${e.message.split('\n')[0]}`);
    }
    await page.close();
  };
  for (const width of [1440, 1024]) {
    for (const p of PAGES) await run(`${width} ${p} year switch`, width, 900, p, yearSwitch);
    await run(`${width} pick a year`, width, 900, '/admin/students', pickYear);
    await run(`${width} ${RELEASE} approvals list`, width, 900, RELEASE, approvalsList);
  }
  await run(`390 ${RELEASE} approvals list`, 390, 844, RELEASE, approvalsList);
  await run('390 drawer year switch', 390, 844, '/admin/students', phoneDrawer);
  await browser.close();
  console.log(`\n${passed} passed, ${failures.length} failed`);
  if (failures.length) process.exit(1);
})().catch((e) => {
  console.error(e);
  process.exit(1);
});
