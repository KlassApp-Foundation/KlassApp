// Admin/head-teacher Ledger shell: click every sidebar page as a person would, with wire:navigate on,
// and report any page whose scripts break after a swap (console errors, an unmounted Vue root, a dead
// sidebar, a missing Toshi strip). Also checks the phone drawer, the collapsed rail, the top bar
// controls (>=44px at 390) and the per-person Year switch.
// Run: KA_BASE=http://127.0.0.1:8090 KA_EMAIL=<admin email> KA_PASSWORD=<password> node e2e/polish/admin-shell-clickthrough.spec.cjs
const path = require('path');
const { createRequire } = require('module');
const requireFromApp = createRequire(path.resolve(__dirname, '../../package.json'));
const { chromium } = requireFromApp('playwright');

const BASE = (process.env.KA_BASE || 'http://127.0.0.1:8090').replace(/\/$/, '');
const EMAIL = process.env.KA_EMAIL;
const PASSWORD = process.env.KA_PASSWORD;
if (!EMAIL || !PASSWORD) { console.error('Set KA_EMAIL and KA_PASSWORD'); process.exit(2); }

const problems = [];
const note = (page, msg) => { problems.push(`${page}: ${msg}`); };

// Vue root components that render nothing when Vue is not mounted on #app.
const VUE_TAGS = 'nav-bar, notification, create-parent, parent-balance, exam-results, marks-entry';

async function login(page) {
  await page.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
  await page.fill('input[name="email"]', EMAIL);
  await page.fill('input[name="password"]', PASSWORD);
  await page.click('button[type="submit"]');
  await page.waitForURL(/\/admin\//, { timeout: 20000 });
}

function watch(page, bag) {
  // /storage/… 404s are seeded demo avatars that do not exist on this machine — not a shell bug.
  page.on('console', (m) => {
    if (m.type() !== 'error') return;
    if (/storage|favicon/.test(m.location().url || '')) return;
    bag.errors.push(m.text());
  });
  page.on('pageerror', (e) => bag.errors.push(`pageerror: ${e.message}`));
  page.on('response', (r) => { if (r.status() >= 400 && !/storage|favicon/.test(r.url())) bag.errors.push(`${r.status()}: ${r.url()}`); });
}
function unwatch(page) {
  page.removeAllListeners('console'); page.removeAllListeners('pageerror'); page.removeAllListeners('requestfailed');
}

async function shellHealth(page, label) {
  const h = await page.evaluate((VUE_TAGS) => {
    const app = document.getElementById('app');
    const sidebarLinks = document.querySelectorAll('#admin-sidebar a[href], #res_sidebar a[href]');
    const wireNav = document.querySelectorAll('#admin-sidebar a[wire\\:navigate]').length;
    const unresolved = app ? app.querySelectorAll(VUE_TAGS).length : 0;
    const toshi = document.querySelector('[x-persist="toshi"], [data-testid="toshi-launcher"], [class*="ask-toshi"], .toshi-strip');
    const active = document.querySelectorAll('#admin-sidebar [aria-current="page"]').length
      + document.querySelectorAll('#res_sidebar [aria-current="page"]').length;
    return {
      unresolvedVue: unresolved,
      sidebarLinkCount: sidebarLinks.length,
      wireNavCount: wireNav,
      hasToshi: !!toshi,
      activeItems: active,
      bodyLedger: document.body.classList.contains('ledger-shell'),
    };
  }, VUE_TAGS);
  if (!h.bodyLedger) note(label, 'body lost ledger-shell class');
  if (h.unresolvedVue) note(label, `${h.unresolvedVue} Vue component tag(s) unexpanded — Vue did not remount after the swap`);
  if (h.sidebarLinkCount < 5) note(label, `sidebar has ${h.sidebarLinkCount} links — shell did not render`);
  if (h.wireNavCount < 5) note(label, `only ${h.wireNavCount} wire:navigate sidebar links`);
  if (!h.hasToshi) note(label, 'no Toshi element found');
  return h;
}

// A real person opens the collapsed section first; this clicks the chevron of the row containing
// the (hidden) target, then the account card trigger when the link lives in the account menu.
async function ensureVisible(page, linkSel, sidebarSel) {
  if (await page.locator(linkSel).first().isVisible().catch(() => false)) return;
  const what = await page.evaluate((sel) => {
    const a = document.querySelector(sel);
    if (!a) return 'missing';
    const li = a.closest('li[x-data]');
    if (li && li.querySelector('.sidebar-v3-chevron') && !a.offsetParent) return 'chevron';
    if (a.closest('[data-account-menu], .account-card, .profile-click')) return 'account';
    return 'none';
  }, linkSel);
  if (what === 'chevron') {
    await page.evaluate((sel) => { document.querySelector(sel).closest('li[x-data]').querySelector('.sidebar-v3-chevron').click(); }, linkSel);
    await page.waitForTimeout(350);
  } else if (what === 'account') {
    await page.locator(`${sidebarSel} [data-account-trigger]`).first().click({ timeout: 5000 }).catch(() => {});
    await page.waitForTimeout(350);
  }
  return what;
}

async function clickThroughAt(page, width) {
  await gotoDash(page, width);

  const sel = width < 768 ? '#res_sidebar a[href]' : '#admin-sidebar a[href]';
  if (width < 768) {
    await page.click('#mobile-menu-trigger');
    await page.waitForSelector('#res_sidebar:not(.hidden)', { timeout: 5000 });
  }
  const links = await page.$$eval(sel, (as) => {
    const seen = new Set();
    return as.filter((a) => !a.hasAttribute('data-account-trigger'))
      .map((a) => ({ href: a.getAttribute('href'), label: (a.getAttribute('aria-label') || a.textContent || '').trim().replace(/\s+/g, ' ') }))
      .filter((l) => l.href && l.href.startsWith('http') && !seen.has(l.href) && seen.add(l.href));
  });
  if (width < 768) await page.keyboard.press('Escape').catch(() => {});

  console.log(`-- ${width}px: ${links.length} sidebar destinations`);
  for (const link of links) {
    const bag = { errors: [] };
    watch(page, bag);
    try {
      // Account-menu links are portaled to <body> when the menu opens; they stop matching a
      // sidebar-scoped selector, so those get the unscoped selector after the trigger is clicked.
      const sidebarSel = width < 768 ? '#res_sidebar' : '#admin-sidebar';
      // Some account pages (change password) leave the admin shell; step back first.
      if (!(await page.locator(`${sidebarSel} a[href]`).first().count().catch(() => 0))) {
        await gotoDash(page, width);
      }
      let linkSel = `${sidebarSel} a[href="${link.href}"]`;
      const inCard = await page.evaluate((sel) => { const a = document.querySelector(sel); return !!(a && a.closest('[data-account-menu], .account-card, .profile-click')); }, linkSel);
      if (width < 768) {
        await page.click('#mobile-menu-trigger');
        await page.waitForSelector('#res_sidebar:not(.hidden)', { timeout: 5000 });
      }
      if (inCard) {
        // Account links live in the card: the who-photo (in the card) and menu items (portaled
        // to <body> once the card opens). Open the card, then aim at the portaled menu item when
        // one matches — the who-photo gets covered by its own open menu.
        if (!(await page.locator(`${sidebarSel} [data-account-trigger]`).first().isVisible().catch(() => false))) {
          await gotoDash(page, width);
          if (width < 768) {
            await page.click('#mobile-menu-trigger');
            await page.waitForSelector('#res_sidebar:not(.hidden)', { timeout: 5000 });
          }
        }
        await page.locator(`${sidebarSel} [data-account-trigger]`).first().click({ timeout: 5000 }).catch(() => {});
        const portaled = await page.waitForSelector(`[data-account-menu].is-portaled`, { state: 'visible', timeout: 3000 }).catch(() => null);
        if (!portaled) {
          // On phone the drawer copy may not own the opening card; try the other visible trigger.
          await page.locator(`[data-account-trigger]:visible`).first().click({ timeout: 5000 }).catch(() => {});
          await page.waitForSelector(`[data-account-menu].is-portaled`, { state: 'visible', timeout: 5000 });
        }
        const menuSel = `[data-account-menu].is-portaled a[href="${link.href}"]`;
        linkSel = (await page.locator(menuSel).count()) ? menuSel : linkSel;
      } else {
        await ensureVisible(page, linkSel, sidebarSel);
      }
      const beforeUrl = page.url();
      await page.click(linkSel, { timeout: 8000 });
      // A wire:navigate swap fires no load event; wait for the URL (or, for links that
      // land on the same URL, just settle) before reading state.
      await page.waitForURL(link.href, { timeout: 8000 }).catch(async () => {
        await page.waitForFunction((u) => location.href !== u, beforeUrl, { timeout: 4000 }).catch(() => {});
      });
      await page.waitForLoadState('networkidle', { timeout: 15000 }).catch(() => {});
      await page.waitForTimeout(300);
      // /account/* pages intentionally render outside the admin shell (auth layout shared by
      // every role) so the Ledger shell checks only apply to /admin and /subadmin pages.
      const h = /\/(admin|subadmin)\//.test(page.url())
        ? await shellHealth(page, `${width}px ${link.label || link.href}`)
        : { activeItems: 0 };
      if (bag.errors.length) note(`${width}px ${link.label}`, `console: ${bag.errors.slice(0, 3).join(' | ')}`);
      console.log(`   ${link.label || link.href} -> ${page.url()} (active=${h.activeItems})`);
    } catch (e) {
      note(`${width}px ${link.label || link.href}`, `click failed: ${e.message.split('\n')[0]}`);
      const state = await page.evaluate(() => ({
        url: location.href,
        drawerOpen: !!document.querySelector('#res_sidebar:not(.hidden)'),
        triggers: document.querySelectorAll('[data-account-trigger]').length,
        visTriggers: Array.from(document.querySelectorAll('[data-account-trigger]')).filter((t) => t.offsetWidth > 0).length,
        portaled: document.querySelectorAll('[data-account-menu].is-portaled').length,
        openCards: document.querySelectorAll('.account-card.open').length,
      })).catch(() => null);
      if (state) console.log(`      state: ${JSON.stringify(state)}`);
      await page.screenshot({ path: `e2e/polish/fail-${width}-${(link.label || link.href).replace(/[^a-z0-9]+/gi, '_')}.png` }).catch(() => {});
      await page.goto(`${BASE}/admin/dashboard`, { waitUntil: 'networkidle' }).catch(() => {});
    }
    unwatch(page);
  }
}

async function gotoDash(page, width) {
  // Phones are tall (390x844 is the smallest real device in the design boards); the 0.66 ratio
  // only approximates landscape-ish desktop heights.
  await page.setViewportSize({ width, height: width < 768 ? 844 : Math.round(width * 0.66) });
  for (let i = 0; i < 3; i++) {
    try {
      await page.goto(`${BASE}/admin/dashboard`, { waitUntil: 'networkidle', timeout: 20000 });
      return;
    } catch (e) {
      await page.waitForTimeout(1500); // a pending self-reload (year switch) aborts the goto once
    }
  }
  await page.goto(`${BASE}/admin/dashboard`, { waitUntil: 'networkidle' });
}

async function phoneChecks(page) {
  await gotoDash(page, 390);
  const small = await page.evaluate(() => {
    const bad = [];
    document.querySelectorAll('nav button, nav a, nav select, nav input, header button, header select').forEach((el) => {
      const r = el.getBoundingClientRect();
      if (r.width > 0 && r.height > 0 && r.height < 44) bad.push(`${el.tagName}.${String(el.className).slice(0, 30)}@${Math.round(r.height)}px`);
    });
    return bad;
  });
  if (small.length) note('390px top bar', `controls under 44px: ${small.slice(0, 6).join(', ')}`);
  await page.click('#mobile-menu-trigger');
  await page.waitForSelector('#res_sidebar:not(.hidden)', { timeout: 5000 });
  const tools = await page.evaluate(() => ({
    tools: !!document.querySelector('[data-testid="ledger-drawer-tools"]'),
    year: !!document.querySelector('[data-testid="drawer-academic-year-select"]'),
  }));
  if (!tools.tools) note('390px drawer', 'ledger-drawer-tools missing');
  if (!tools.year) note('390px drawer', 'year select missing from drawer');
  await page.click('#drawer-close').catch(() => page.keyboard.press('Escape'));
  const stripBtn = page.locator('button:has-text("Ask Toshi"), #toshi-launcher, [data-testid="toshi-launcher"]').first();
  if (await stripBtn.count()) {
    await stripBtn.click();
    await page.waitForTimeout(600);
    const open = await page.evaluate(() => document.documentElement.classList.contains('ka-toshi-docked')
      && !document.body.classList.contains('toshi-collapsed'));
    if (!open) note('390px toshi', 'Ask Toshi did not open the panel');
    await page.keyboard.press('Escape');
    await page.waitForTimeout(300);
    const closed = await page.evaluate(() => document.body.classList.contains('toshi-collapsed'));
    if (!closed) note('390px toshi', 'Esc did not close the Toshi panel');
  } else {
    note('390px toshi', 'no Ask Toshi launcher found');
  }
}

async function collapseCheck(page) {
  await page.setViewportSize({ width: 1440, height: 960 });
  await page.goto(`${BASE}/admin/dashboard`, { waitUntil: 'networkidle' });
  const btn = page.locator('[aria-label="Collapse sidebar"]').first();
  if (await btn.count()) {
    await btn.click();
    await page.waitForTimeout(300);
    const collapsed = await page.evaluate(() => document.body.classList.contains('sidebar-collapsed')
      || document.querySelector('#admin-sidebar')?.dataset.collapsed === 'true');
    if (!collapsed) note('1440px rail', 'collapse control did not collapse the sidebar');
  } else {
    note('1440px rail', 'no collapse control found');
  }
}

async function yearSwitchCheck(page) {
  await page.setViewportSize({ width: 1440, height: 960 });
  // The dashboard shows the school's current year only; use a list page that carries the picker.
  await page.goto(`${BASE}/admin/students`, { waitUntil: 'networkidle' });
  const sel = page.locator('#academic_year');
  if (!(await sel.count())) { note('top bar', 'no #academic_year select on /admin/students'); return; }
  const opts = await sel.locator('option').allTextContents();
  console.log(`   top-bar year options: ${opts.join(' | ')}`);
  if (opts.length < 2) { note('year switch', 'only one year option — cannot test the per-person switch'); return; }
  const before = await sel.inputValue();
  const other = await sel.locator('option').evaluateAll((os, cur) => (os.find((o) => o.value !== cur) || {}).value, before);
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'networkidle', timeout: 15000 }).catch(() => {}),
    sel.selectOption(other),
  ]);
  const now = await page.locator('#academic_year').inputValue().catch(() => null);
  if (now !== other) note('year switch', `selected ${other} but after reload the select shows ${now}`);
  // Switch back so the run leaves the school as found. The component reloads the page itself;
  // wait for that reload to finish before the caller navigates again (ERR_ABORTED otherwise).
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'networkidle', timeout: 15000 }).catch(() => {}),
    page.locator('#academic_year').selectOption(before).catch(() => {}),
  ]);
  await page.waitForTimeout(500);
}

(async () => {
  const browser = await chromium.launch({ channel: 'chrome', headless: true });
  const ctx = await browser.newContext();
  const page = await ctx.newPage();
  await login(page);
  console.log('logged in:', page.url());

  const only = (process.env.KA_WIDTHS || '1440,1024,390').split(',').map(Number);
  for (const w of only) await clickThroughAt(page, w);
  await collapseCheck(page);
  await yearSwitchCheck(page);
  await phoneChecks(page);

  await browser.close();
  console.log('\n=== click-through problems ===');
  if (!problems.length) console.log('none');
  problems.forEach((p) => console.log(' - ' + p));
  process.exit(problems.length ? 1 : 0);
})();
