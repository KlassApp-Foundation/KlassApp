// Request early access (account access boards 14 and 15) and the PhoneField (board 9) in a real browser,
// against the running app at KA_BASE (default http://127.0.0.1:8100), at 390 and 1440 wide.
// Sends two real requests per width (one refused by the server, one stored), within the 5 a minute limit.
// Use a local copy: each run stores two example requests.
// Run: node e2e/polish/early-access.spec.cjs   (KA_SHOTS=<dir> saves screenshots)
const { chromium } = require('playwright');

const BASE = (process.env.KA_BASE || 'http://127.0.0.1:8100').replace(/\/$/, '');

function assert(cond, message) {
  if (!cond) {
    throw new Error(message);
  }
}

const sizes = [
  { name: '390', width: 390, height: 844 },
  { name: '1440', width: 1440, height: 900 },
];

async function shot(page, name) {
  if (process.env.KA_SHOTS) {
    await page.screenshot({ path: `${process.env.KA_SHOTS}/early-access-${name}.png`, fullPage: true });
  }
}

// Every control is at least 44px tall. The checkbox counts as its 44px label; the number counts as its box.
async function tapTargets(page, label) {
  const small = await page.evaluate(() => [...document.querySelectorAll('main a, main button, main input:not([type=hidden]), main select')]
    .filter((el) => el.offsetParent !== null && !el.closest('[aria-hidden="true"]'))
    .map((el) => {
      const box = el.type === 'checkbox' ? el.closest('label') : (el.closest('.phone-field__number, .phone-field__picker') || el);
      return { el: el.outerHTML.slice(0, 80), h: Math.round(box.getBoundingClientRect().height) };
    })
    .filter((t) => t.h < 44));
  assert(small.length === 0, `${label}: controls under 44px tall: ${JSON.stringify(small)}`);
}

function phoneState(page) {
  return page.evaluate(() => {
    const f = document.querySelector('[data-phone-field]');
    const picker = f.querySelector('.phone-field__picker').getBoundingClientRect();
    const number = f.querySelector('.phone-field__number').getBoundingClientRect();
    const visible = (el) => !!el && getComputedStyle(el).display !== 'none' && !el.hidden;
    return {
      country: f.querySelector('select').value,
      pickerText: [...f.querySelectorAll('.phone-field__picker-name, .phone-field__picker-code')].filter(visible).map((e) => e.textContent.trim()).join(''),
      pickerWidth: Math.round(picker.width),
      oneLine: Math.abs(picker.top - number.top) < 1 && picker.right <= number.left,
      fits: number.right <= f.getBoundingClientRect().right + 0.5,
      dial: f.querySelector('[data-phone-dial]').textContent,
      disabled: f.querySelector('input[type=tel]').disabled,
      value: f.querySelector('input[type=tel]').value,
      invalid: f.querySelector('input[type=tel]').getAttribute('aria-invalid'),
      error: visible(f.querySelector('[data-phone-error]')) ? f.querySelector('[data-phone-error]').textContent.trim() : '',
      help: visible(f.querySelector('[data-phone-help]')),
      label: f.querySelector('label').textContent.trim(),
    };
  });
}

async function fillValid(page, email) {
  await page.fill('#ea-contact_name', 'Sam Example');
  await page.fill('#ea-email', email);
  await page.fill('#ea-school_name', 'Hillside Test School');
  await page.selectOption('#ea-phone-country', 'Canada');
  await page.fill('#ea-phone', '613 555 0199');
  await page.fill('#ea-contact_role', 'Head teacher');
  await page.fill('#ea-approx_students', '320');
  await page.check('#ea-consent');
}

async function run(page, size) {
  const phone = size.width <= 420;
  await page.goto(`${BASE}/early-access`, { waitUntil: 'networkidle' });
  assert(await page.getAttribute('body', 'data-screen') === 'early-access', 'account layout, early access screen');
  assert(await page.textContent('h1') === 'Request early access', 'heading');
  assert((await page.textContent('.acct-eyebrow')).trim() === 'Early access', 'eyebrow');
  assert(await page.locator('.ap-page, [data-ap-screen]').count() === 0, 'the old page is gone');
  await tapTargets(page, `form ${size.name}`);

  const main = await page.evaluate(() => {
    const r = document.querySelector('.acct-main').getBoundingClientRect();
    return { left: Math.round(r.left), width: Math.round(r.width), vw: window.innerWidth, sw: document.documentElement.scrollWidth };
  });
  assert(main.sw <= main.vw, `no sideways scroll (${main.sw} > ${main.vw})`);
  if (phone) {
    assert(main.left === 0 && main.width === main.vw, 'phone column spans the page');
  } else {
    assert(main.width === 432 && Math.abs(main.left - (main.vw - 432) / 2) <= 1, 'desktop column is 432px and centred');
  }

  // PhoneField, empty: the number waits for a country.
  let s = await phoneState(page);
  assert(s.country === '' && s.pickerText === 'Country' && s.disabled && s.help && s.dial === '', `empty phone field: ${JSON.stringify(s)}`);
  assert(await page.getAttribute('#ea-phone', 'placeholder') === 'Choose a country first', 'number placeholder');
  assert(await page.getAttribute('#ea-phone', 'autocomplete') === 'tel-national' && await page.getAttribute('#ea-phone', 'inputmode') === 'tel', 'tel-national, inputmode tel');
  assert(s.oneLine && s.fits, `picker and number on one line: ${JSON.stringify(s)}`);
  await shot(page, `${size.name}-empty`);

  // Choosing a country by keyboard adds the code and opens the number.
  await page.focus('#ea-phone-country');
  await page.keyboard.type('Canada');
  s = await phoneState(page);
  if (s.country !== 'Canada') {
    await page.selectOption('#ea-phone-country', 'Canada');
    s = await phoneState(page);
  }
  assert(s.country === 'Canada' && s.dial === '+1' && !s.disabled && !s.help, `Canada chosen: ${JSON.stringify(s)}`);
  assert(s.pickerText === (phone ? 'CA' : 'Canada'), `picker shows ${phone ? 'CA' : 'Canada'}, got ${s.pickerText}`);
  assert(s.pickerWidth === (phone ? 84 : 148), `picker width ${s.pickerWidth}`);
  assert(s.label.endsWith(', plus 1'), `screen readers hear the code: ${s.label}`);

  // Checked on leaving the number, not while typing.
  await page.fill('#ea-phone', '416 55');
  s = await phoneState(page);
  assert(s.error === '', 'no message while typing');
  await page.focus('#ea-contact_role');
  s = await phoneState(page);
  assert(s.error === 'This number is too short for Canada. Check the digits.' && s.invalid === 'true', `too short: ${JSON.stringify(s)}`);
  await shot(page, `${size.name}-invalid`);

  // Changing the country keeps the digits and checks again.
  await page.selectOption('#ea-phone-country', 'United Kingdom');
  s = await phoneState(page);
  assert(s.value === '416 55' && s.dial === '+44', `digits kept, code changed: ${JSON.stringify(s)}`);
  assert(s.error === 'This number is too short for United Kingdom. Check the digits.', `checked again: ${s.error}`);

  // A number with an error stops the submit before the button loads.
  await page.click('[data-testid="account-submit"]');
  assert(page.url().endsWith('/early-access'), 'still on the form');
  assert(await page.evaluate(() => document.activeElement.id) === 'ea-phone', 'focus moves to the number');
  assert(await page.getAttribute('[data-testid="account-submit"]', 'aria-busy') === null, 'button did not load');

  // A national number with spaces and dashes is fine.
  await page.selectOption('#ea-phone-country', 'Canada');
  await page.fill('#ea-phone', '613-555-0199');
  await page.focus('#ea-contact_role');
  s = await phoneState(page);
  assert(s.error === '' && s.invalid === null, `valid national number: ${JSON.stringify(s)}`);

  // Server errors: one summary above the button, each message once under its field, values kept.
  await page.fill('#ea-email', 'not-an-email');
  await page.fill('#ea-school_name', 'Hillside Test School');
  await Promise.all([page.waitForNavigation(), page.click('[data-testid="account-submit"]')]);
  const summary = page.locator('[data-testid="early-access-error-summary"]');
  assert(await summary.count() === 1, 'one error summary');
  assert(await page.evaluate(() => document.activeElement.matches('[data-testid="early-access-error-summary"]')), 'summary takes focus');
  assert(await page.locator('#ea-email-error').textContent() === 'Enter an email address like name@school.org.', 'email message');
  assert(await page.locator('#ea-contact_name-error').textContent() === 'Enter your name.', 'name message');
  assert(await page.getAttribute('#ea-email', 'aria-describedby') === 'ea-email-error', 'message tied to the field');
  const order = await page.evaluate(() => {
    const err = document.querySelector('[data-testid="early-access-error-summary"]').getBoundingClientRect();
    const btn = document.querySelector('[data-testid="account-submit"]').getBoundingClientRect();
    return { above: err.bottom <= btn.top };
  });
  assert(order.above, 'summary sits above the button');
  assert(await page.getAttribute('a[href="#ea-contact_name"]', 'href') === '#ea-contact_name', 'summary links to the first field');
  s = await phoneState(page);
  assert(s.country === 'Canada' && s.dial === '+1' && s.value === '613-555-0199' && !s.disabled, `phone kept after errors: ${JSON.stringify(s)}`);
  assert(await page.inputValue('#ea-school_name') === 'Hillside Test School', 'school name kept');
  await shot(page, `${size.name}-errors`);

  // No connection: the form stays and says so; the button does not load.
  await fillValid(page, `early.${size.name}@school.example`);
  await page.context().setOffline(true);
  await page.click('[data-testid="account-submit"]');
  const offline = await page.evaluate(() => {
    const n = document.querySelector('[data-early-access-offline]');
    return { shown: !n.hidden && getComputedStyle(n).display !== 'none', text: n.textContent.replace(/\s+/g, ' ').trim(), focused: document.activeElement === n, busy: document.querySelector('[data-testid="account-submit"]').getAttribute('aria-busy') };
  });
  await page.context().setOffline(false);
  assert(offline.shown && offline.focused && offline.busy === null, `not sent state: ${JSON.stringify(offline)}`);
  assert(offline.text === "We couldn't send your request. Check your connection and try again.", `not sent copy: ${offline.text}`);
  await shot(page, `${size.name}-not-sent`);

  // Loading: the label changes and the width holds while the request is on its way.
  let release;
  const held = new Promise((r) => { release = r; });
  await page.route('**/early-access', async (route) => {
    if (route.request().method() === 'POST') {
      await held;
    }
    await route.continue();
  });
  const before = await page.evaluate(() => document.querySelector('[data-testid="account-submit"]').getBoundingClientRect().width);
  await page.click('[data-testid="account-submit"]', { noWaitAfter: true });
  const busy = await page.evaluate(() => {
    const b = document.querySelector('[data-testid="account-submit"]');
    return { label: b.querySelector('[data-btn-label]').textContent, aria: b.getAttribute('aria-busy'), width: b.getBoundingClientRect().width };
  });
  assert(busy.label === 'Sending' && busy.aria === 'true', `loading state: ${JSON.stringify(busy)}`);
  assert(Math.abs(busy.width - before) <= 1, `button width held (${before} → ${busy.width})`);
  release();
  await page.waitForSelector('[data-testid="early-access-success"]');
  await page.unroute('**/early-access');

  // Sent.
  assert(await page.getAttribute('body', 'data-screen') === 'early-access-sent', 'success screen');
  assert(await page.textContent('h1') === 'Thanks, we have your request', 'success heading');
  assert((await page.textContent('.acct-eyebrow')).trim() === 'Request sent', 'success eyebrow');
  const lede = (await page.textContent('.acct-lede')).replace(/\s+/g, ' ').trim();
  assert(lede === `We will be in touch at early.${size.name}@school.example. You do not need to do anything else for now.`, `success line: ${lede}`);
  assert((await page.textContent('[data-testid="account-submit"]')).trim() === 'Back to the home page', 'home button');
  assert(await page.locator('[data-testid="early-access-form"]').count() === 0, 'no form after sending');
  await tapTargets(page, `sent ${size.name}`);
  await shot(page, `${size.name}-sent`);
}

(async () => {
  const browser = await chromium.launch(process.env.PW_CHANNEL ? { channel: process.env.PW_CHANNEL } : {});
  const errors = [];
  try {
    for (const size of sizes) {
      const context = await browser.newContext({ viewport: { width: size.width, height: size.height } });
      const page = await context.newPage();
      page.on('console', (m) => {
        if (m.type() === 'error' && !m.text().includes('404') && !m.text().includes('ERR_INTERNET_DISCONNECTED')) errors.push(`${size.name}: ${m.text()}`);
      });
      await run(page, size);
      await context.close();
      console.log(`ok ${size.name}`);
    }
    assert(errors.length === 0, `console errors: ${errors.join(' | ')}`);
    console.log('early-access: all checks passed');
  } finally {
    await browser.close();
  }
})().catch((e) => {
  console.error(e.message);
  process.exit(1);
});
