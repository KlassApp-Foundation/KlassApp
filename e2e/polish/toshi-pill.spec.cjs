// Toshi closed state, design board T4: one "Ask Toshi" launcher at the bottom right of every admin and
// head teacher page, in its own 64px strip. No K edge handle, no Meet Toshi pill, no 64px right padding
// on the phone. Opening hides the strip; Esc closes Toshi at every width; closing puts focus back on
// Ask Toshi; the close button is labelled "Close Toshi". On a page shorter than the screen the strip still
// sits on the bottom edge, not right under the content, and the page does not scroll.
//
// Drives the real app (the panel script is Blade, so a copied harness would test a copy) in Chromium
// and WebKit at 1440, 1280, 1024 and 390. Red on main before T4, green after.
// Run: KA_BASE=http://127.0.0.1:8121 KA_EMAIL=<admin email> KA_PASSWORD=<password> node e2e/polish/toshi-pill.spec.cjs
// The login is read from the environment only; never write one into this file.
const path = require('path');
const { createRequire } = require('module');
const requireFromApp = createRequire(path.resolve(__dirname, '../../package.json'));
const { chromium, webkit } = requireFromApp('playwright');

const BASE = (process.env.KA_BASE || 'http://127.0.0.1:8100').replace(/\/$/, '');
const EMAIL = process.env.KA_EMAIL;
const PASSWORD = process.env.KA_PASSWORD;
const PAGES = ['/admin/dashboard', '/admin/students'];
const WIDTHS = [1440, 1280, 1024, 390];
// Students in the demo school fits in this window, so it is the short page; the dashboard stays long.
const SHORT = { path: '/admin/students', height: 1500 };

function assert(cond, message) {
  if (!cond) throw new Error(message);
}

async function box(page, selector) {
  return page.locator(selector).first().evaluate((el) => {
    const r = el.getBoundingClientRect();
    return { left: r.left, right: r.right, top: r.top, bottom: r.bottom, width: r.width, height: r.height };
  });
}

const isCollapsed = (page) => page.evaluate(() => document.body.classList.contains('toshi-collapsed'));
const focusedId = (page) => page.evaluate(() => (document.activeElement && document.activeElement.id) || '');

async function closedState(page, label, width) {
  const vw = width;
  const vh = await page.evaluate(() => window.innerHeight);
  assert(await isCollapsed(page), `${label}: Toshi starts closed`);
  for (const old of ['#toshi-toggle', '#toshi-toggle-wrapper', '#toshi-entry-pill', '#toshi-early-pill', '[data-testid="toshi-pill"]']) {
    assert(await page.locator(old).count() === 0, `${label}: ${old} is gone`);
  }
  const launchers = page.locator('[data-testid="toshi-launcher"]');
  assert(await launchers.count() === 1, `${label}: exactly one launcher`);
  const launcher = launchers.first();
  assert(await launcher.isVisible(), `${label}: Ask Toshi is visible`);
  assert((await launcher.innerText()).replace(/\s+/g, ' ').trim() === 'K Ask Toshi', `${label}: reads "K Ask Toshi"`);
  assert(await launcher.getAttribute('aria-expanded') === 'false', `${label}: aria-expanded is false while closed`);

  const strip = await box(page, '[data-testid="toshi-launcher-strip"]');
  const btn = await box(page, '#toshi-launcher');
  const mark = await box(page, '.toshi-launcher-mark');
  assert(Math.abs(strip.height - 65) <= 1, `${label}: strip is 64px plus its 1px top border (got ${strip.height})`);
  assert(Math.abs(strip.bottom - vh) <= 1, `${label}: strip sits on the bottom edge (bottom ${strip.bottom}, viewport ${vh})`);
  assert(strip.right >= vw - 20, `${label}: strip reaches the right side (right ${strip.right})`);
  assert(Math.abs(strip.right - 24 - btn.right) <= 1, `${label}: button is 24px from the strip's right edge`);
  assert(btn.height >= 48, `${label}: button is at least 48px tall (got ${btn.height})`);
  assert(mark.width === 28 && mark.height === 28, `${label}: K mark is 28x28`);
  const colours = await page.evaluate(() => {
    const b = getComputedStyle(document.getElementById('toshi-launcher'));
    const m = getComputedStyle(document.querySelector('.toshi-launcher-mark'));
    const s = getComputedStyle(document.querySelector('[data-testid="toshi-launcher-strip"]'));
    return { border: b.borderTopColor, radius: b.borderTopLeftRadius, mark: m.backgroundColor, strip: s.backgroundColor, line: s.borderTopColor };
  });
  assert(colours.border === 'rgb(30, 41, 59)', `${label}: button border is #1E293B (got ${colours.border})`);
  assert(colours.mark === 'rgb(21, 128, 61)', `${label}: K mark is #15803D (got ${colours.mark})`);
  assert(colours.strip === 'rgb(250, 250, 245)', `${label}: strip is #FAFAF5 (got ${colours.strip})`);
  assert(colours.line === 'rgb(226, 232, 240)', `${label}: strip line is #E2E8F0 (got ${colours.line})`);

  // A toast shows above the strip, not over Ask Toshi.
  await page.evaluate(() => window.dispatchEvent(Object.assign(new Event('alert'), { detail: { type: 'success', title: 'Saved', message: 'Toast check' } })));
  await page.waitForTimeout(150);
  const toastSel = '#klass-toasts, #toast-container';
  assert(await page.locator(toastSel).count() > 0, `${label}: a toast was shown`);
  const t = await box(page, toastSel);
  assert(t.bottom <= strip.top + 1, `${label}: the toast sits above the strip (toast bottom ${t.bottom}, strip top ${strip.top})`);
  await page.evaluate((sel) => document.querySelectorAll(sel).forEach((el) => el.remove()), toastSel);

  const padRight = await page.evaluate(() => getComputedStyle(document.querySelector('.dashboard-content-area')).paddingRight);
  assert(padRight !== '64px', `${label}: no 64px right padding on the content (got ${padRight})`);
  assert(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1), `${label}: no sideways scroll`);

  // Nothing on the page sits under the strip once scrolled to the end.
  await page.evaluate(() => {
    const area = document.querySelector('.dashboard-content-area');
    if (area) area.scrollTop = area.scrollHeight;
    window.scrollTo(0, document.documentElement.scrollHeight);
  });
  await page.waitForTimeout(150);
  const covered = await page.evaluate(() => {
    const strip = document.querySelector('[data-testid="toshi-launcher-strip"]').getBoundingClientRect();
    const hits = [];
    document.querySelectorAll('.dashboard-content-area a, .dashboard-content-area button, .dashboard-content-area input').forEach((el) => {
      if (el.closest('[data-testid="toshi-launcher-strip"]') || !el.offsetParent) return;
      const r = el.getBoundingClientRect();
      if (r.width && r.bottom > strip.top + 1 && r.top < strip.bottom && r.right > strip.left && r.left < strip.right) hits.push((el.textContent || el.name || el.tagName).trim().slice(0, 30));
    });
    return hits;
  });
  assert(covered.length === 0, `${label}: the strip covers ${covered.join(', ')}`);
}

// A short page: the window is taller than the content. The strip is on the bottom edge, the content ends
// above it, and the page has nothing to scroll.
async function shortPage(page, label) {
  const m = await page.evaluate(() => {
    const strip = document.querySelector('[data-testid="toshi-launcher-strip"]').getBoundingClientRect();
    const area = document.querySelector('.dashboard-content-area');
    let contentBottom = 0;
    for (const el of area.children) {
      if (el.matches('[data-testid="toshi-launcher-strip"]') || !el.offsetParent) continue;
      contentBottom = Math.max(contentBottom, el.getBoundingClientRect().bottom);
    }
    return { vh: window.innerHeight, top: strip.top, bottom: strip.bottom, contentBottom, scroll: document.documentElement.scrollHeight };
  });
  assert(m.contentBottom + 65 < m.vh - 40, `${label}: the page is short at this height (content ends ${m.contentBottom}, viewport ${m.vh})`);
  assert(Math.abs(m.bottom - m.vh) <= 1, `${label}: on a short page the strip sits on the bottom edge (bottom ${m.bottom}, viewport ${m.vh})`);
  assert(m.scroll <= m.vh + 1, `${label}: a short page does not scroll (scroll height ${m.scroll}, viewport ${m.vh})`);
}

async function openAndClose(page, label) {
  // Click opens; the strip hides while Toshi is open; Esc closes and focus returns to Ask Toshi.
  await page.locator('#toshi-launcher').click();
  await page.waitForTimeout(400);
  assert(!(await isCollapsed(page)), `${label}: click opens Toshi`);
  assert(!(await page.locator('[data-testid="toshi-launcher-strip"]').isVisible()), `${label}: the strip hides while Toshi is open`);
  assert(await page.locator('#toshi-launcher').getAttribute('aria-expanded') === 'true', `${label}: aria-expanded is true while open`);
  // Esc must close Toshi wherever focus is (WebKit leaves it on the page after a click), not only inside the panel.
  await page.evaluate(() => { if (document.activeElement) document.activeElement.blur(); });
  await page.keyboard.press('Escape');
  await page.waitForTimeout(400);
  assert(await isCollapsed(page), `${label}: Esc closes Toshi`);
  assert(await page.locator('[data-testid="toshi-launcher-strip"]').isVisible(), `${label}: the strip is back after closing`);
  assert(await focusedId(page) === 'toshi-launcher', `${label}: closing with Esc puts focus back on Ask Toshi (got "${await focusedId(page)}")`);

  // Keyboard: Enter opens and focus moves to Close Toshi; the close button closes and focus returns.
  await page.keyboard.press('Enter');
  await page.waitForTimeout(400);
  assert(!(await isCollapsed(page)), `${label}: Enter on Ask Toshi opens Toshi`);
  const close = page.locator('[data-toshi-root] [data-testid="toshi-close"]').first();
  assert(await close.getAttribute('aria-label') === 'Close Toshi', `${label}: the close button is labelled "Close Toshi"`);
  assert(await close.evaluate((el) => el === document.activeElement), `${label}: focus moves to Close Toshi on open`);
  await close.click();
  await page.waitForTimeout(400);
  assert(await isCollapsed(page), `${label}: Close Toshi closes`);
  assert(await focusedId(page) === 'toshi-launcher', `${label}: closing puts focus back on Ask Toshi (got "${await focusedId(page)}")`);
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
  assert(EMAIL && PASSWORD, 'set KA_EMAIL and KA_PASSWORD to an admin or head teacher login on KA_BASE');
  const failures = [];
  let passed = 0;
  for (const [name, type] of [['chromium', chromium], ['webkit', webkit]]) {
    const browser = await type.launch();
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    // Start every page with Toshi closed, as a returning admin who closed it would.
    await context.addInitScript(() => { try { localStorage.setItem('toshi_split_collapsed', '1'); } catch (e) {} });
    await login(context);
    for (const width of WIDTHS) {
      for (const p of PAGES) {
        const label = `${name} ${width} ${p}`;
        const page = await context.newPage();
        await page.setViewportSize({ width, height: width === 390 ? 844 : 900 });
        try {
          await page.goto(`${BASE}${p}`, { waitUntil: 'networkidle' });
          await closedState(page, label, width);
          await openAndClose(page, label);
          passed += 1;
          console.log(`ok   ${label}`);
        } catch (e) {
          failures.push(`${e.message.split('\n')[0]}`);
          console.log(`FAIL ${e.message.split('\n')[0]}`);
        }
        await page.close();
      }
      const label = `${name} ${width} short ${SHORT.path}`;
      const page = await context.newPage();
      await page.setViewportSize({ width, height: SHORT.height });
      try {
        await page.goto(`${BASE}${SHORT.path}`, { waitUntil: 'networkidle' });
        await shortPage(page, label);
        passed += 1;
        console.log(`ok   ${label}`);
      } catch (e) {
        failures.push(`${e.message.split('\n')[0]}`);
        console.log(`FAIL ${e.message.split('\n')[0]}`);
      }
      await page.close();
    }
    await browser.close();
  }
  console.log(`\n${passed} passed, ${failures.length} failed`);
  if (failures.length) process.exit(1);
})().catch((e) => {
  console.error(e);
  process.exit(1);
});
