// Approvals inbox (board: design/system/screens/approvals): click through the list, the
// Show filter, an opened request, the decline-with-a-reason step (WhatsApp preview) and the
// empty state as a person would, at desktop/tablet/phone widths inside the Ledger shell.
// Run: KA_BASE=http://127.0.0.1:8091 KA_EMAIL=<admin email> KA_PASSWORD=<password> node e2e/polish/approvals-inbox.spec.cjs
const path = require('path');
const { createRequire } = require('module');
const requireFromApp = createRequire(path.resolve(__dirname, '../../package.json'));
const { chromium } = requireFromApp('playwright');

const BASE = (process.env.KA_BASE || 'http://127.0.0.1:8091').replace(/\/$/, '');
const EMAIL = process.env.KA_EMAIL;
const PASSWORD = process.env.KA_PASSWORD;
const SHOTS = process.env.KA_SHOTS || '';
if (!EMAIL || !PASSWORD) { console.error('Set KA_EMAIL and KA_PASSWORD'); process.exit(2); }

const problems = [];
const note = (msg) => problems.push(msg);

async function login(page) {
  await page.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
  await page.fill('input[name="email"]', EMAIL);
  await page.fill('input[name="password"]', PASSWORD);
  await page.click('button[type="submit"]');
  await page.waitForURL(/\/admin\//, { timeout: 20000 });
}

function watch(page, errors) {
  page.on('console', (m) => {
    if (m.type() !== 'error') return;
    if (/storage|favicon/.test(m.location().url || '')) return;
    errors.push(m.text());
  });
  page.on('pageerror', (e) => errors.push(`pageerror: ${e.message}`));
  page.on('response', (r) => { if (r.status() >= 400 && !/storage|favicon/.test(r.url())) errors.push(`${r.status()}: ${r.url()}`); });
}

async function expectVisible(page, selector, label) {
  if (!(await page.locator(selector).first().isVisible().catch(() => false))) note(`${label}: missing ${selector} (${page.url()})`);
}

async function shot(page, name) {
  if (!SHOTS) return;
  // Let wire:navigate's cross-fade settle so the evidence is not mid-transition.
  await page.waitForTimeout(600);
  await page.screenshot({ path: `${SHOTS}/${name}.png`, fullPage: false });
}

async function pass(page, w) {
  const errors = [];
  watch(page, errors);
  await page.setViewportSize({ width: w, height: w === 390 ? 844 : 900 });
  await page.goto(`${BASE}/admin/approvals`, { waitUntil: 'networkidle' });

  // List state: heading, Show filter with every kind, status line, table or empty state.
  await expectVisible(page, 'h1', 'list');
  await expectVisible(page, '[data-testid="approvals-filter"]', 'list');
  await expectVisible(page, '[data-testid="approvals-status"]', 'list');
  const optionTexts = await page.locator('[data-testid="approvals-filter"] option').allTextContents();
  // Kinds with nothing waiting are hidden — Changes has no approvable type yet, so it never appears.
  for (const want of ['All requests']) {
    if (!optionTexts.some((t) => t.includes(want))) note(`list @${w}: filter option "${want}" missing (got: ${optionTexts.join(' | ')})`);
  }
  for (const want of ['Parent links', 'Leave', 'Lesson plans', 'Tasks']) {
    if (!optionTexts.some((t) => t.includes(want))) console.log(`  note @${w}: filter option "${want}" hidden (no pending of that kind)`);
  }
  if (optionTexts.some((t) => t.includes('Changes'))) note(`list @${w}: dead "Changes" filter shown`);
  const rows = await page.locator('[data-testid^="approvals-open-"]').count();
  const empty = await page.locator('[data-testid="approvals-empty-state"]').count();
  if (!rows && !empty) note(`list @${w}: neither rows nor the empty state rendered`);
  await shot(page, `approvals-list-${w}`);

  if (rows) {
    // Open the first request: dialog shows the kvd details, check line and both actions.
    await page.locator('[data-testid^="approvals-open-"]').first().click();
    await page.waitForSelector('.appr-scr', { timeout: 10000 }).catch(() => note(`dialog @${w}: no .appr-scr after Open`));
    await expectVisible(page, '.appr-dialog', 'dialog');
    await expectVisible(page, '.appr-kvd', 'dialog');
    await expectVisible(page, '.appr-dialog__actions', 'dialog');
    await shot(page, `approvals-open-${w}`);

    // Decline step: reason picker + preview + required reason.
    const decline = page.locator('[data-testid="approvals-decline"]');
    if (await decline.count()) {
      await decline.click();
      await page.waitForSelector('[data-testid="approvals-decline-form"]', { timeout: 10000 }).catch(() => note(`decline @${w}: form missing`));
      const pick = await page.locator('[data-testid="approvals-reason-pick"]').count();
      const free = await page.locator('[data-testid="approvals-reason-free"]').count();
      if (!pick && !free) note(`decline @${w}: no reason control`);
      if (pick) {
        await page.selectOption('[data-testid="approvals-reason-pick"]', 'other');
        const wrap = page.locator('#appr-reason-text-wrap');
        if (await wrap.isHidden()) note(`decline @${w}: "other" did not reveal the free-text reason`);
        await page.fill('[data-testid="approvals-reason-text"]', 'Cannot confirm the link');
        const wa = page.locator('[data-testid="approvals-wa-preview"]');
        if (await wa.count()) {
          const txt = await wa.textContent();
          if (!/Cannot confirm the link/.test(txt)) note(`decline @${w}: WhatsApp preview did not take the typed reason`);
        }
      }
      await shot(page, `approvals-decline-${w}`);
      // Back to the opened request, then Esc back to the list.
      const cancel = page.locator('[data-testid="approvals-decline-cancel"]');
      if (await cancel.count()) await cancel.click();
      await page.waitForSelector('.appr-scr', { timeout: 5000 }).catch(() => {});
      await page.keyboard.press('Escape');
      await page.waitForSelector('.appr-scr', { state: 'detached', timeout: 5000 }).catch(() => note(`dialog @${w}: Esc did not close`));
    }
  }

  // A kind with no rows still resolves to the board empty state.
  await page.goto(`${BASE}/admin/approvals?show=change`, { waitUntil: 'networkidle' });
  await expectVisible(page, '[data-testid="approvals-empty-state"]', 'empty');
  await shot(page, `approvals-empty-${w}`);

  // The shell still works around the page: sidebar/drawer and Toshi strip.
  const hasToshi = await page.locator('[x-persist="toshi"], [data-testid="toshi-launcher"], .toshi-strip, [class*="ask-toshi"]').count();
  if (!hasToshi) note(`shell @${w}: Toshi strip missing on approvals`);
  if (w === 390) {
    const burger = page.locator('[data-testid="drawer-open"], .ledger-drawer-open, button[aria-label*="menu" i]').first();
    if (!(await burger.count())) note(`shell @390: no drawer button found`);
    const controlsTooSmall = await page.evaluate(() => {
      let bad = 0;
      document.querySelectorAll('.appr-dialog button, .appr-dialog a, [data-testid^="approvals-open-"]').forEach((el) => {
        const r = el.getBoundingClientRect();
        if (r.height && r.height < 40) bad++;
      });
      return bad;
    });
    if (controlsTooSmall > 4) note(`phone @390: ${controlsTooSmall} controls under 40px`);
  }

  errors.forEach((e) => note(`console @${w}: ${e}`));
}

(async () => {
  const browser = await chromium.launch({ channel: 'chrome', headless: true });
  const ctx = await browser.newContext();
  const page = await ctx.newPage();
  await login(page);
  console.log('logged in:', page.url());

  for (const w of (process.env.KA_WIDTHS || '1440,1024,390').split(',').map(Number)) {
    await pass(page, w);
    console.log(`width ${w}: done`);
  }

  await browser.close();
  console.log('\n=== approvals click-through problems ===');
  if (!problems.length) console.log('none');
  problems.forEach((p) => console.log(' - ' + p));
  process.exit(problems.length ? 1 : 0);
})();
