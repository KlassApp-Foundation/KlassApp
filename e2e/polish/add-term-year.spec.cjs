// Add Term (P7): choosing another academic year in the form reloads it for that year, so its free term
// names show without the top-bar year switch. Drives the real page: the form sits inside the Vue root
// (#app), which drops inline scripts and re-renders its DOM when it mounts. A page without Vue passed
// while the real page did nothing, so this spec must run against the app.
//
// Needs an admin of a school with a year whose three terms all exist and another year with free term
// names (the demo school after adding 2027 Term I has both). Changes no data.
// Run: KA_BASE=http://127.0.0.1:8122 KA_EMAIL=<admin email> KA_PASSWORD=<password> node e2e/polish/add-term-year.spec.cjs
// The login is read from the environment only; never write one into this file.
const path = require('path');
const { createRequire } = require('module');
const requireFromApp = createRequire(path.resolve(__dirname, '../../package.json'));
const { chromium, webkit } = requireFromApp('playwright');

const BASE = (process.env.KA_BASE || 'http://127.0.0.1:8100').replace(/\/$/, '');
const EMAIL = process.env.KA_EMAIL;
const PASSWORD = process.env.KA_PASSWORD;

function assert(cond, message) {
  if (!cond) throw new Error(message);
}

async function yearsOnForm(page) {
  return page.locator('[data-term-form] select[name="academic_year_id"] option').evaluateAll((os) => os.map((o) => ({ value: o.value, text: o.textContent.trim(), selected: o.selected })));
}

async function termNames(page) {
  return page.locator('[data-term-form] select[name="name"] option').allInnerTexts();
}

async function check(page, label) {
  await page.goto(`${BASE}/admin/academic-term/create`, { waitUntil: 'networkidle' });
  const years = await yearsOnForm(page);
  assert(years.length >= 2, `${label}: the form offers at least two years (got ${years.length})`);
  const start = years.find((y) => y.selected) || years[0];

  // Try each other year; at least one must have free term names, and every switch must reload the form.
  let sawFree = false;
  for (const y of years.filter((o) => o.value !== start.value)) {
    await Promise.all([
      page.waitForURL((u) => u.searchParams.get('year') === y.value, { timeout: 10000 }).catch(() => {}),
      page.selectOption('[data-term-form] select[name="academic_year_id"]', y.value),
    ]);
    await page.waitForLoadState('networkidle');
    const url = new URL(page.url());
    assert(url.searchParams.get('year') === y.value, `${label}: choosing ${y.text} reloads the form for it (url ${url.pathname}${url.search})`);
    const now = await yearsOnForm(page);
    assert((now.find((o) => o.selected) || {}).value === y.value, `${label}: ${y.text} stays chosen after the reload`);
    const names = await termNames(page);
    const allAdded = await page.locator('[data-testid="all-terms-added"]').isVisible().catch(() => false);
    assert(names.length > 0 || allAdded, `${label}: ${y.text} shows its free term names or says all three exist`);
    if (names.length) sawFree = true;
    // Back to the starting year: the form reloads again.
    await Promise.all([
      page.waitForURL((u) => u.searchParams.get('year') === start.value, { timeout: 10000 }).catch(() => {}),
      page.selectOption('[data-term-form] select[name="academic_year_id"]', start.value),
    ]);
    await page.waitForLoadState('networkidle');
    assert(new URL(page.url()).searchParams.get('year') === start.value, `${label}: choosing ${start.text} again reloads the form`);
  }
  assert(sawFree, `${label}: some year has free term names to add`);
}

(async () => {
  assert(EMAIL && PASSWORD, 'set KA_EMAIL and KA_PASSWORD to an admin login on KA_BASE');
  const failures = [];
  let passed = 0;
  for (const [name, type] of [['chromium', chromium], ['webkit', webkit]]) {
    const browser = await type.launch();
    for (const width of [1440, 390]) {
      const label = `${name} ${width}`;
      const context = await browser.newContext({ viewport: { width, height: width === 390 ? 844 : 900 } });
      const page = await context.newPage();
      try {
        await page.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
        await page.fill('input[name="email"]', EMAIL);
        await page.fill('input[name="password"]', PASSWORD);
        await Promise.all([page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 30000 }), page.locator('[data-testid="account-submit"], button[type="submit"]').first().click()]);
        await check(page, label);
        passed += 1;
        console.log(`ok   ${label}`);
      } catch (e) {
        failures.push(e.message.split('\n')[0]);
        console.log(`FAIL ${e.message.split('\n')[0]}`);
      }
      await context.close();
    }
    await browser.close();
  }
  console.log(`\n${passed} passed, ${failures.length} failed`);
  if (failures.length) process.exit(1);
})().catch((e) => {
  console.error(e);
  process.exit(1);
});
