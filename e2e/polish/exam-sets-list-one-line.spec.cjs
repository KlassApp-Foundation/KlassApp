// Exam sets list: Dates and Status stay on one line at every width (F3, 2026-12-10 live check).
// From 1280 the list is a table; narrower (1024 with the sidebar open, 768, phones) it is one card per set,
// because the six columns do not fit on one line. A person opens a set's Actions menu with the pointer and
// can reach "Change dates"; the page never scrolls sideways.
// Run: KA_BASE=http://127.0.0.1:8121 KA_EMAIL=<admin email> KA_PASSWORD=<password> node e2e/polish/exam-sets-list-one-line.spec.cjs
// The login is read from the environment only; never write one into this file. The demo school needs exam
// sets in the current term, at least one with dates that span two months (e.g. "23 November to 4 December 2026").
const path = require('path');
const { createRequire } = require('module');
const requireFromApp = createRequire(path.resolve(__dirname, '../../package.json'));
const { chromium } = requireFromApp('playwright');

const BASE = (process.env.KA_BASE || 'http://127.0.0.1:8100').replace(/\/$/, '');
const EMAIL = process.env.KA_EMAIL;
const PASSWORD = process.env.KA_PASSWORD;
const PAGE = '/admin/exams/sets';

function assert(cond, message) {
  if (!cond) throw new Error(message);
}

// Lines a box's text takes: distinct line tops of its text, or of a badge's own box.
const measure = () => {
  const textLines = (el) => {
    const rg = document.createRange();
    const tops = new Set();
    const walk = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
    while (walk.nextNode()) {
      if (!walk.currentNode.textContent.trim()) continue;
      rg.selectNodeContents(walk.currentNode);
      for (const r of rg.getClientRects()) tops.add(Math.round(r.top));
    }
    return tops.size;
  };
  const shown = (el) => el && el.offsetParent !== null;
  const table = document.querySelector('[data-testid="exam-sets-table"]');
  const cards = document.querySelector('[data-testid="exam-sets-cards"]');
  const rows = [];
  if (shown(table)) {
    for (const tr of table.querySelectorAll('tbody tr')) {
      rows.push({ name: tr.children[0].innerText.trim(), dates: tr.children[1].innerText.trim(), datesLines: textLines(tr.children[1]), statusLines: textLines(tr.children[4]) });
    }
  } else if (shown(cards)) {
    for (const li of cards.querySelectorAll(':scope > li')) {
      const dd = li.querySelectorAll('dd');
      rows.push({ name: li.querySelector('a').innerText.trim(), dates: dd[0].innerText.trim(), datesLines: textLines(dd[0]), statusLines: textLines(dd[3]) });
    }
  }
  return { table: shown(table), cards: shown(cards), rows, scrollX: document.documentElement.scrollWidth > window.innerWidth };
};

async function check(page, label, width) {
  const m = await page.evaluate(measure);
  assert(m.table !== m.cards, `${label}: exactly one of the table and the cards shows (table ${m.table}, cards ${m.cards})`);
  assert(m.rows.length > 0, `${label}: no exam sets to check`);
  assert(m.rows.some((r) => / to .* \d{4}$/.test(r.dates)), `${label}: no set has a date range; give one set dates first`);
  for (const r of m.rows) {
    // A phone may wrap a long range inside its card; everything wider keeps it on one line.
    if (width >= 768) assert(r.datesLines === 1, `${label}: "${r.name}" dates "${r.dates}" take ${r.datesLines} lines`);
    assert(r.statusLines === 1, `${label}: "${r.name}" status takes ${r.statusLines} lines`);
  }
  assert(!m.scrollX, `${label}: the page scrolls sideways`);
  if (width >= 1280) assert(m.table, `${label}: wide screens show the table`);
  if (width <= 1024) assert(m.cards, `${label}: 1024 and narrower show one card per set`);

  // Open the last set's Actions menu with the pointer and reach "Change dates".
  const summary = page.locator('[data-testid="exam-set-row"]:visible summary, [data-testid="exam-sets-cards"] li:visible summary').last();
  await summary.hover();
  await summary.click();
  const item = page.locator('details[open] a[role="menuitem"]', { hasText: 'Change dates' }).last();
  await item.waitFor({ state: 'visible', timeout: 5000 });
  const hit = await item.evaluate((el) => {
    const b = el.getBoundingClientRect();
    const at = document.elementFromPoint(b.left + b.width / 2, b.top + b.height / 2);
    return el === at || el.contains(at);
  });
  assert(hit, `${label}: "Change dates" in the Actions menu is covered`);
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
  for (const [width, height] of [[1440, 900], [1280, 680], [1209, 690], [1024, 768], [768, 1024], [390, 844]]) {
    const label = `${width} ${PAGE}`;
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', (e) => errors.push(String(e)));
    await page.setViewportSize({ width, height });
    try {
      await page.goto(`${BASE}${PAGE}`, { waitUntil: 'networkidle' });
      await check(page, label, width);
      assert(errors.length === 0, `${label}: page errors: ${errors.join('; ')}`);
      passed += 1;
      console.log(`ok   ${label}`);
    } catch (e) {
      failures.push(e.message.split('\n')[0]);
      console.log(`FAIL ${e.message.split('\n')[0]}`);
    }
    await page.close();
  }
  await browser.close();
  console.log(`\n${passed} passed, ${failures.length} failed`);
  if (failures.length) process.exit(1);
})().catch((e) => {
  console.error(e);
  process.exit(1);
});
