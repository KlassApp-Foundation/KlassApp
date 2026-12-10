// Dashboard setup bar: the × sits in the bar's top-right corner at every width, never on a row of its own
// (F5, 2026-12-10 live check: at 390 it wrapped below the buttons). A person taps it and gets the confirm;
// cancelling keeps the bar.
// Run: KA_BASE=http://127.0.0.1:8121 KA_EMAIL=<admin email> KA_PASSWORD=<password> node e2e/polish/setup-bar-close-corner.spec.cjs
// The login is read from the environment only; never write one into this file. The demo school needs at
// least one setup step still open, so that the setup bar shows.
const path = require('path');
const { createRequire } = require('module');
const requireFromApp = createRequire(path.resolve(__dirname, '../../package.json'));
const { chromium } = requireFromApp('playwright');

const BASE = (process.env.KA_BASE || 'http://127.0.0.1:8100').replace(/\/$/, '');
const EMAIL = process.env.KA_EMAIL;
const PASSWORD = process.env.KA_PASSWORD;
const PAGE = '/admin/dashboard';

function assert(cond, message) {
  if (!cond) throw new Error(message);
}

async function check(page, label) {
  const m = await page.evaluate(() => {
    const bar = document.querySelector('[data-testid="dashboard-v2-setup-bar"]');
    if (!bar) return null;
    const x = document.querySelector('[data-testid="dashboard-v2-setup-dismiss"]');
    const bb = bar.getBoundingClientRect();
    const xb = x.getBoundingClientRect();
    const at = document.elementFromPoint(xb.left + xb.width / 2, xb.top + xb.height / 2);
    // Every other visible item of the bar, so the × covers none of them.
    const others = [...bar.querySelectorAll('b, .dv2-setup-bar, .dv2-setup-next, .dv2-btn, summary')].filter((el) => el.getBoundingClientRect().height > 0);
    const overlaps = others.filter((el) => {
      const r = el.getBoundingClientRect();
      return !(r.right <= xb.left || r.left >= xb.right || r.bottom <= xb.top || r.top >= xb.bottom);
    }).map((el) => el.textContent.trim().slice(0, 30));
    return { top: xb.top - bb.top, right: bb.right - xb.right, w: xb.width, h: xb.height, hit: x === at || x.contains(at), overlaps };
  });
  assert(m, `${label}: no setup bar; the demo school needs an open setup step`);
  assert(m.top >= 0 && m.top <= 12, `${label}: the × is ${Math.round(m.top)}px below the bar's top edge (want the top corner)`);
  assert(m.right >= 0 && m.right <= 12, `${label}: the × is ${Math.round(m.right)}px in from the bar's right edge (want the corner)`);
  assert(m.w >= 44 && m.h >= 44, `${label}: the × is ${Math.round(m.w)}x${Math.round(m.h)}, under 44`);
  assert(m.hit, `${label}: the × is covered`);
  assert(m.overlaps.length === 0, `${label}: the × sits over ${m.overlaps.join(', ')}`);

  // Tap it as a person would and cancel the confirm: the bar stays.
  let asked = '';
  page.once('dialog', (d) => { asked = d.message(); d.dismiss(); });
  const x = page.locator('[data-testid="dashboard-v2-setup-dismiss"]');
  await x.hover();
  await x.click();
  await page.waitForTimeout(300);
  assert(/Hide the setup bar/.test(asked), `${label}: tapping the × did not ask to confirm`);
  assert(await page.locator('[data-testid="dashboard-v2-setup-bar"]').count() === 1, `${label}: the bar went away after cancelling`);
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
  for (const [width, height] of [[1440, 900], [1280, 680], [1024, 768], [768, 1024], [414, 896], [390, 844], [375, 812]]) {
    const label = `${width} ${PAGE}`;
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', (e) => errors.push(String(e)));
    await page.setViewportSize({ width, height });
    try {
      await page.goto(`${BASE}${PAGE}`, { waitUntil: 'networkidle' });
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
