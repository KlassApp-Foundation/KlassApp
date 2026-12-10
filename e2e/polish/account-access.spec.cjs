// Account access screens (Ledger handoff, boards 11 to 30) in a real browser, against the running
// app at KA_BASE (default http://127.0.0.1:8100). Every page here is a guest page; the logged-out check
// logs in first with KA_DEMO_EMAIL and KA_DEMO_PASSWORD from the environment and is skipped without them.
// Run: node e2e/polish/account-access.spec.cjs
const { chromium } = require('playwright');

const BASE = (process.env.KA_BASE || 'http://127.0.0.1:8100').replace(/\/$/, '');

function assert(cond, message) {
  if (!cond) {
    throw new Error(message);
  }
}

const sizes = [
  { name: 'phone', width: 375, height: 812 },
  { name: 'desktop', width: 1280, height: 680 },
];

async function tapTargets(page, label) {
  const small = await page.evaluate(() => [...document.querySelectorAll('main a, main button, main input:not([type=hidden])')]
    .filter((el) => el.offsetParent !== null)
    .map((el) => ({ el: el.outerHTML.slice(0, 80), h: Math.round(el.getBoundingClientRect().height) }))
    .filter((t) => t.h < 44));
  assert(small.length === 0, `${label}: controls under 44px tall: ${JSON.stringify(small)}`);
}

async function testLogin(page, size) {
  await page.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
  await tapTargets(page, `login ${size.name}`);

  const main = await page.evaluate(() => {
    const r = document.querySelector('.acct-main').getBoundingClientRect();
    return { left: Math.round(r.left), width: Math.round(r.width), vw: window.innerWidth };
  });
  if (size.name === 'desktop') {
    assert(main.width === 432, `desktop column is 432px, got ${main.width}`);
    assert(Math.abs(main.left - (main.vw - 432) / 2) <= 1, 'desktop column is centred');
  } else {
    assert(main.left === 0 && main.width === main.vw, 'phone column spans the page');
  }

  // The log-in board: the horizontal lockup (mark and wordmark) at 26px, 30px on desktop, and no
  // required marker after the labels (every field on these screens is required).
  const head = await page.evaluate(() => {
    const img = document.querySelector('.acct-head img');
    const r = img.getBoundingClientRect();
    return { src: img.getAttribute('src'), h: Math.round(r.height), w: Math.round(r.width), loaded: img.naturalWidth > 0 };
  });
  assert(/klassapp-horizontal-light\.svg/.test(head.src), `the header shows the horizontal lockup, got ${head.src}`);
  assert(head.loaded, 'the logo loads');
  assert(head.h === (size.name === 'desktop' ? 30 : 26), `logo height, got ${head.h}`);
  assert(head.w > head.h * 3, `the lockup is wide (mark and wordmark), got ${head.w}x${head.h}`);
  const marks = await page.evaluate(() => [...document.querySelectorAll('main label')]
    .map((l) => getComputedStyle(l, '::after').content)
    .filter((c) => c && c !== 'none' && c !== 'normal'));
  assert(marks.length === 0, `labels carry no required marker, got ${JSON.stringify(marks)}`);

  // Show keeps the value and never submits (gap G1).
  await page.fill('#password', 'typed-secret');
  await page.click('[data-reveal="password"]');
  assert(await page.getAttribute('#password', 'type') === 'text', 'Show reveals the password');
  assert(await page.textContent('[data-reveal="password"]') === 'Hide', 'the toggle reads Hide');
  assert(await page.getAttribute('[data-reveal="password"]', 'aria-pressed') === 'true', 'aria-pressed is true');
  assert(await page.inputValue('#password') === 'typed-secret', 'the value is kept');
  assert(page.url().endsWith('/login'), 'Show did not submit');
  await page.click('[data-reveal="password"]');
  assert(await page.getAttribute('#password', 'type') === 'password', 'Hide masks it again');

  // Loading (gap G6): the label changes, the ring shows, the width holds.
  await page.fill('#email', 'nobody@example.test');
  let release;
  const held = new Promise((r) => { release = r; });
  await page.route('**/login', async (route) => {
    if (route.request().method() === 'POST') {
      await held;
    }
    await route.continue();
  });
  const before = await page.evaluate(() => document.querySelector('[data-testid="account-submit"]').getBoundingClientRect().width);
  // The POST is held open, so do not wait for the navigation the click starts.
  await page.click('[data-testid="account-submit"]', { noWaitAfter: true });
  // The submit handler sets the state at once; waitForSelector would wait for the held navigation.
  const busy = await page.evaluate(() => {
    const b = document.querySelector('[data-testid="account-submit"]');
    return { label: b.querySelector('[data-btn-label]').textContent, aria: b.getAttribute('aria-busy'), ring: !!b.querySelector('.ds-btn-spinner'), width: b.getBoundingClientRect().width };
  });
  assert(busy.label === 'Logging in' && busy.aria === 'true' && busy.ring, `loading state: ${JSON.stringify(busy)}`);
  assert(Math.abs(busy.width - before) <= 1, `button width held (${before} → ${busy.width})`);
  release();
  await page.waitForSelector('[data-testid="login-error"]');
  await page.unroute('**/login');

  // One form error, above the button, focused (gap G5).
  const err = await page.evaluate(() => {
    const e = document.querySelector('[data-testid="login-error"]');
    const b = document.querySelector('[data-testid="account-submit"]');
    return e && { text: e.textContent.trim(), focused: document.activeElement === e, above: e.getBoundingClientRect().bottom <= b.getBoundingClientRect().top };
  });
  assert(err, 'the form error shows after a failed log in');
  assert(err.text.startsWith("Those details don't match our records."), `form error words: ${err.text}`);
  assert(err.focused, 'the form error takes focus');
  assert(err.above, 'the form error sits above the button');
}

async function testCode(page, size) {
  await page.goto(`${BASE}/password/reset-code?email=someone%40example.test`, { waitUntil: 'networkidle' });
  await tapTargets(page, `reset code ${size.name}`);
  const lede = await page.textContent('.acct-lede');
  assert(lede.includes('s••••@example.test'), `the email is masked: ${lede}`);
  await page.focus('#code');
  await page.keyboard.insertText('12 34-56');
  assert(await page.inputValue('#code') === '123456', 'a pasted code keeps its digits only');
  const h = await page.evaluate(() => Math.round(document.querySelector('#code').getBoundingClientRect().height));
  assert(h === 52, `code field is 52px, got ${h}`);
}

async function testSystemPage(page, size) {
  const res = await page.goto(`${BASE}/this-page-does-not-exist-${size.name}`, { waitUntil: 'networkidle' });
  assert(res.status() === 404, '404 status');
  assert(await page.textContent('h1') === "We can't find that page", '404 heading');
  assert(await page.locator('main a, main button').count() === 1, 'one button on the page');
  await tapTargets(page, `404 ${size.name}`);
}

async function testLoggedOut(page, size) {
  // Without a log out just before, the page sends the person to log in.
  await page.goto(`${BASE}/logged-out`, { waitUntil: 'networkidle' });
  assert(page.url().endsWith('/login'), `/logged-out alone goes to log in, got ${page.url()}`);
  if (!process.env.KA_DEMO_EMAIL || !process.env.KA_DEMO_PASSWORD) {
    console.log(`skip logged-out ${size.name}: no demo login in the environment`);
    return;
  }
  await page.fill('#email', process.env.KA_DEMO_EMAIL);
  await page.fill('#password', process.env.KA_DEMO_PASSWORD);
  await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle' }), page.click('[data-testid="account-submit"]')]);
  assert(!page.url().endsWith('/login'), 'logged in');
  // Log out through the app's own logout form, as a person would.
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'networkidle' }),
    page.evaluate(() => {
      const form = document.querySelector('form[action$="/logout"]');
      if (!form) throw new Error('no logout form on the page');
      form.submit();
    }),
  ]);
  assert(page.url().endsWith('/logged-out'), `after log out the page is /logged-out, got ${page.url()}`);
  assert(await page.textContent('h1') === "You've logged out", 'logged-out heading');
  assert((await page.textContent('.acct-lede')).trim() === 'You can close this tab. To keep working, log in again.', 'logged-out line');
  assert(await page.locator('main a, main button').count() === 1, 'one button on the page');
  assert(await page.getAttribute('[data-testid="account-submit"]', 'href') === `${BASE}/login`, 'the button goes to log in');
  await tapTargets(page, `logged-out ${size.name}`);
  if (process.env.KA_SHOTS) {
    await page.screenshot({ path: `${process.env.KA_SHOTS}/logged-out-${size.name}.png`, fullPage: true });
  }
  // Shown once: a reload goes to log in, and the session is gone.
  await page.reload({ waitUntil: 'networkidle' });
  assert(page.url().endsWith('/login'), 'a reload of /logged-out goes to log in');
}

(async () => {
  const browser = await chromium.launch(process.env.PW_CHANNEL ? { channel: process.env.PW_CHANNEL } : {});
  const errors = [];
  try {
    for (const size of sizes) {
      const page = await browser.newPage({ viewport: { width: size.width, height: size.height } });
      page.on('console', (m) => { if (m.type() === 'error' && !m.text().includes('404')) errors.push(`${size.name}: ${m.text()}`); });
      await testLogin(page, size);
      await testCode(page, size);
      await testSystemPage(page, size);
      await testLoggedOut(page, size);
      await page.close();
      console.log(`ok ${size.name}`);
    }
    assert(errors.length === 0, `console errors: ${errors.join(' | ')}`);
    console.log('account-access: all checks passed');
  } finally {
    await browser.close();
  }
})().catch((e) => {
  console.error(e.message);
  process.exit(1);
});
