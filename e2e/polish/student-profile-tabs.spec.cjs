// Student profile tab row: every tab is on screen and a person can tap it, at every width (F4, 2026-12-10
// live check: at 390 the row was cut at "F…" with no sign that it scrolled). The profile uses the Ledger tab
// row (.ka-tabs), which wraps; there is no second tab style.
// Run: KA_BASE=http://127.0.0.1:8121 KA_EMAIL=<admin email> KA_PASSWORD=<password> node e2e/polish/student-profile-tabs.spec.cjs
// The login is read from the environment only; never write one into this file. The demo school needs at
// least one student.
const path = require('path');
const { createRequire } = require('module');
const requireFromApp = createRequire(path.resolve(__dirname, '../../package.json'));
const { chromium } = requireFromApp('playwright');

const BASE = (process.env.KA_BASE || 'http://127.0.0.1:8100').replace(/\/$/, '');
const EMAIL = process.env.KA_EMAIL;
const PASSWORD = process.env.KA_PASSWORD;

function assert(cond, message) {
  if (!cond) throw new Error(message);
}

async function login(context) {
  const page = await context.newPage();
  await page.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
  await page.fill('input[name="email"]', EMAIL);
  await page.fill('input[name="password"]', PASSWORD);
  await Promise.all([page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 30000 }), page.locator('[data-testid="account-submit"], button[type="submit"]').first().click()]);
  await page.close();
}

async function check(page, label) {
  const m = await page.evaluate(() => {
    const nav = document.querySelector('[data-testid="person-profile-tabs"]');
    const nb = nav.getBoundingClientRect();
    return {
      cls: nav.className,
      tabs: [...nav.querySelectorAll('a')].map((a) => {
        const b = a.getBoundingClientRect();
        const at = document.elementFromPoint(b.left + b.width / 2, b.top + b.height / 2);
        return { text: a.textContent.trim(), height: b.height, inside: b.left >= nb.left - 0.5 && b.right <= Math.min(nb.right, window.innerWidth) + 0.5, hit: a === at || a.contains(at) };
      }),
      scrollX: document.documentElement.scrollWidth > window.innerWidth,
    };
  });
  assert(m.tabs.length >= 5, `${label}: expected the five profile tabs, found ${m.tabs.length}`);
  for (const t of m.tabs) {
    assert(t.inside, `${label}: tab "${t.text}" is cut off at the edge`);
    assert(t.hit, `${label}: tab "${t.text}" is covered`);
    assert(t.height >= 44, `${label}: tab "${t.text}" is ${t.height}px tall, under 44`);
  }
  assert(!m.scrollX, `${label}: the page scrolls sideways`);
  assert(m.cls.split(/\s+/).includes('ka-tabs'), `${label}: the tab row is the Ledger .ka-tabs (class "${m.cls}")`);

  // Tap the last tab with the pointer; it opens that section.
  const last = page.locator('[data-testid="person-profile-tabs"] a').last();
  const href = await last.getAttribute('href');
  const tab = new URL(href, BASE).searchParams.get('tab');
  await last.hover();
  await Promise.all([page.waitForURL((u) => u.searchParams.get('tab') === tab, { timeout: 15000 }), last.click()]);
  const current = await page.locator('[data-testid="person-profile-tabs"] a[aria-current="page"]').getAttribute('href');
  assert(new URL(current, BASE).searchParams.get('tab') === tab, `${label}: tab "${tab}" is not marked current after the tap`);
}

(async () => {
  assert(EMAIL && PASSWORD, 'set KA_EMAIL and KA_PASSWORD to an admin login on KA_BASE');
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  await context.addInitScript(() => { try { localStorage.setItem('toshi_split_collapsed', '1'); } catch (e) {} });
  await login(context);
  const first = await context.newPage();
  await first.goto(`${BASE}/admin/students`, { waitUntil: 'networkidle' });
  const hrefs = await first.$$eval('a[href]', (as) => as.map((a) => a.href).filter((h) => /\/admin\/students\/\d+$/.test(h)));
  await first.close();
  assert(hrefs.length > 0, 'no student profile link on /admin/students');
  const profile = new URL(hrefs[0]).pathname;

  const failures = [];
  let passed = 0;
  for (const [width, height] of [[1440, 900], [1280, 680], [1024, 768], [768, 1024], [414, 896], [390, 844], [375, 812]]) {
    const label = `${width} ${profile}`;
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', (e) => errors.push(String(e)));
    await page.setViewportSize({ width, height });
    try {
      await page.goto(`${BASE}${profile}`, { waitUntil: 'networkidle' });
      await check(page, label);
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
