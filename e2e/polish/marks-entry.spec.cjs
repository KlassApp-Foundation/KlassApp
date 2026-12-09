// Marks entry sheet (Ledger handoff, section 3; decision D14). Real public/js/marks-entry.js in Chromium
// against a small in-process server that answers like MarkEntryController (200 saved, 409 conflict with
// both marks, 422 for a mark that is not one). The page markup carries the same data hooks as
// resources/views/teacher/marks/enter.blade.php (MarksEntryPhoneTest::test_the_sheet_carries_every_hook_its_script_reads keeps the view to them).
//
// Proves, with the keyboard only: Enter and Tab move down and save; "-" is no mark; 157 shows in the
// banner (role alert) and on its row and is not sent; offline marks stay on the device across a reload
// and save by themselves once the page is online again; a mark changed from a second browser shows both
// marks on the row and the teacher's choice is what the server keeps.
// Run: node e2e/polish/marks-entry.spec.cjs
const path = require('path');
const fs = require('fs');
const { createRequire } = require('module');
const requireFromApp = createRequire(path.resolve(__dirname, '../../package.json'));
const { chromium } = requireFromApp('playwright');

const root = path.resolve(__dirname, '../..');
const ORIGIN = 'http://marks.test';
const script = fs.readFileSync(path.join(root, 'public/js/marks-entry.js'), 'utf8');
const layout = fs.readFileSync(path.join(root, 'resources/views/layouts/app.blade.php'), 'utf8');
const helper = (layout.match(/<script>\s*(window\.kaOnPageReady[\s\S]*?)<\/script>/) || [])[1];

function assert(cond, message) {
  if (!cond) throw new Error(message);
}

const learners = [
  { id: 11, name: 'Amina Okello' },
  { id: 12, name: 'Brian Mugisha' },
  { id: 13, name: 'Clare Nakato' },
];

// The server: stored values ('' not entered, '-' no mark, '72'), and every POST it was sent.
const server = { stored: { 11: '', 12: '', 13: '' }, posts: [] };

function normalise(raw) {
  const t = String(raw == null ? '' : raw).trim();
  if (t === '') return { value: '' };
  if (['-', '–', '—'].includes(t) || /^abs?$/i.test(t)) return { value: '-' };
  if (!/^\d+(\.\d+)?$/.test(t)) return { error: 'not_a_mark' };
  const n = parseFloat(t);
  if (n > 100) return { error: 'above_100' };
  return { value: String(Math.round(n * 100) / 100) };
}

function stateOf(v) { return v === '' ? 'not_entered' : v === '-' ? 'no_mark' : 'saved'; }

function save(id, form) {
  const next = normalise(form.get('mark'));
  server.posts.push({ id, mark: form.get('mark'), base: form.get('base') });
  if (next.error) return { status: 422, json: { error: next.error, message: 'Marks are out of 100.' } };
  const current = server.stored[id];
  if (next.value === current) return { status: 200, json: { value: current, state: stateOf(current) } };
  if (form.has('base') && normalise(form.get('base')).value !== current) {
    return { status: 409, json: { conflict: true, mine: next.value, stored: current, stored_state: stateOf(current), changed_by: 'Second Device', changed_at: '09:15' } };
  }
  server.stored[id] = next.value;
  return { status: 200, json: { value: next.value, state: stateOf(next.value) } };
}

function pageHtml() {
  const rows = learners.map((l, i) => {
    const v = server.stored[l.id];
    return `<tr data-row data-learner="${l.id}" data-name="${l.name}" data-saved="${v}" data-state="${stateOf(v)}">
      <td>${i + 1}</td><td>${l.name}</td>
      <td><input class="ledger-mark-field" type="text" value="${v === '-' ? '–' : v}" aria-label="Mark for ${l.name}, out of 100" data-mark-field data-testid="mark-input-${l.id}">
        <span class="ledger-save-status" data-save-status data-state="${stateOf(v)}"></span>
        <div class="ledger-conflict" data-conflict hidden></div></td>
      <td><button type="button" aria-haspopup="menu" aria-expanded="false" data-row-menu>⋯</button>
        <div class="ledger-menu" role="menu" hidden>
          <button type="button" role="menuitem" data-action="no-mark">No mark</button>
          <button type="button" role="menuitem" data-action="history" data-history-url="/history/${l.id}">See history</button>
          <button type="button" role="menuitem" data-action="clear" data-danger>Clear mark</button>
        </div></td></tr>`;
  }).join('');
  return `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="csrf-token" content="t">
<script>${helper}</script></head><body>
<div class="ledger-marks" data-marks-sheet data-save-base="/save" data-store-key="ka-marks:1:7:3" data-locked="0" data-can-write="1" data-has-saved-work="0">
  <div data-banner-slot></div>
  <p role="status"><span data-status-line></span></p>
  <table><tbody>${rows}</tbody></table>
  <p data-next-step data-testid="marks-next-step"></p><p data-figures></p>
  <form data-submit-form><button type="submit" data-testid="marks-submit-button" disabled>Submit for approval</button></form>
  <button type="button" data-ask-toshi hidden>Ask Toshi</button>
  <dialog data-history-dialog><h2 data-history-title></h2><ol data-history-list></ol><button type="button" data-history-close>Close</button></dialog>
</div>
<script>${script}</script>
<script>window.kaOnPageReady(function(){ window.KaMarksEntry.mount(document.querySelector('[data-marks-sheet]')); });</script>
</body></html>`;
}

async function serve(context) {
  await context.route(ORIGIN + '/**', async (route) => {
    const req = route.request();
    const url = new URL(req.url());
    const m = url.pathname.match(/^\/save\/(\d+)$/);
    if (m && req.method() === 'POST') {
      const r = save(Number(m[1]), new URLSearchParams(req.postData() || ''));
      return route.fulfill({ status: r.status, contentType: 'application/json', body: JSON.stringify(r.json) });
    }
    if (url.pathname.startsWith('/history/')) {
      return route.fulfill({ contentType: 'application/json', body: JSON.stringify({ entries: [{ when: '4 Dec 2026, 09:15', who: 'Teacher', from: 'Not entered', to: '72' }] }) });
    }
    return route.fulfill({ contentType: "text/html; charset=utf-8", body: pageHtml() });
  });
}

const status = (page, id) => page.locator(`tr[data-learner="${id}"] [data-save-status]`).textContent();
const field = (page, id) => page.getByTestId(`mark-input-${id}`);
const line = (page) => page.locator('[data-status-line]').textContent();

(async () => {
  assert(helper, 'kaOnPageReady is not defined inline in layouts/app.blade.php');
  const browser = await chromium.launch(process.env.PW_CHANNEL ? { channel: process.env.PW_CHANNEL } : {});
  const one = await browser.newContext();
  await serve(one);
  const page = await one.newPage();
  const errors = [];
  page.on('pageerror', (e) => errors.push(String(e)));
  let loads = 0;
  page.on('request', (rq) => { if (rq.isNavigationRequest() && rq.frame() === page.mainFrame()) loads++; });

  await page.goto(ORIGIN + '/teacher/exam/7/marks/enter');
  assert(await line(page) === '3 not entered (count as 0) · Total 0 · Average 0 across 3', `empty status line: ${await line(page)}`);
  assert(await page.getByTestId('marks-next-step').textContent() === 'Type the first mark. Each mark saves by itself.', 'empty next step');

  // 1. Keyboard only: 72 Enter, - Tab, 157 Enter.
  await field(page, 11).focus();
  await page.keyboard.type('72');
  await page.keyboard.press('Enter');
  assert(await page.evaluate(() => document.activeElement.dataset.testid) === 'mark-input-12', 'Enter did not move down');
  await page.keyboard.type('-');
  await page.keyboard.press('Tab');
  assert(await page.evaluate(() => document.activeElement.dataset.testid) === 'mark-input-13', 'Tab did not move down to the next mark');
  await page.keyboard.type('157');
  await page.keyboard.press('Enter');
  await page.waitForFunction(() => document.querySelector('tr[data-learner="12"] [data-save-status]').textContent === 'Saved · no mark');
  assert(server.stored[11] === '72' && server.stored[12] === '-', `saved marks: ${JSON.stringify(server.stored)}`);
  assert(await status(page, 11) === 'Saved', 'row 1 is not Saved');

  // 157: in the banner (role alert) and on its row; never sent.
  const alert = page.getByRole('alert');
  assert(await alert.textContent() === "1 mark is above 100. Clare Nakato's mark is 157. Marks are out of 100.", `banner: ${await alert.textContent()}`);
  assert(await status(page, 13) === 'Above 100', 'row 3 does not say Above 100');
  assert(await field(page, 13).getAttribute('aria-invalid') === 'true', 'row 3 is not marked invalid');
  assert(!server.posts.some((p) => p.mark === '157'), '157 was sent to the server');
  assert(await line(page) === '1 saved · 1 no mark · 1 above 100 · Total 72 · Average 24 across 3', `status line with 157: ${await line(page)}`);
  assert(await page.getByTestId('marks-submit-button').isDisabled(), 'submit is on while a mark is above 100');
  assert(await page.getByTestId('marks-next-step').textContent() === "Change Clare Nakato's mark to 100 or less, then submit.", 'next step for 157');

  // 2. Offline: the fix to row 3 stays on this device across a reload, then saves by itself.
  await one.setOffline(true);
  await field(page, 13).fill('');
  await field(page, 13).focus();
  await page.keyboard.type('90');
  await page.keyboard.press('Enter');
  await page.waitForFunction(() => document.querySelector('tr[data-learner="13"] [data-save-status]').textContent === 'Kept on this device');
  const offline = page.getByTestId('marks-offline-banner');
  assert(await offline.textContent() === "You're offline. 1 mark is kept on this device and saves by itself.", `offline banner: ${await offline.textContent()}`);
  assert(await page.getByRole('alert').count() === 0, 'the above-100 banner stayed after the fix');
  assert(server.stored[13] === '', 'an offline mark reached the server');
  assert(/"90"/.test(await page.evaluate(() => localStorage.getItem('ka-marks:1:7:3')) || ''), 'the offline mark is not kept on this device');
  const postsBeforeReload = server.posts.length;
  // Chromium drops the context's offline emulation when the page reloads, so the reloaded page is
  // online: it reads the kept mark from this device and saves it by itself. The server never had
  // the 90 before the reload, so a saved 90 proves the mark survived the reload on the device.
  await page.reload();
  assert(await field(page, 13).inputValue() === '90', 'the offline mark did not survive the reload');
  await page.waitForFunction(() => document.querySelector('tr[data-learner="13"] [data-save-status]').textContent === 'Saved');
  await one.setOffline(false);
  assert(server.stored[13] === '90', 'the kept mark did not save after the reload');
  assert(server.posts.slice(postsBeforeReload).filter((p) => p.mark === '90').length === 1, 'the kept mark was not sent exactly once');
  assert(await page.evaluate(() => localStorage.getItem('ka-marks:1:7:3')) === null, 'the queue was not emptied');
  assert(await line(page) === '2 saved · 1 no mark · Total 162 · Average 54 across 3', `status line after reconnect: ${await line(page)}`);
  assert(!(await page.getByTestId('marks-submit-button').isDisabled()), 'submit stayed off with every mark saved');

  // 3. Conflict (D14): a second browser changes Amina's 72 to 65; this one types 80.
  const two = await browser.newContext();
  await serve(two);
  const other = await two.newPage();
  await other.goto(ORIGIN + '/teacher/exam/7/marks/enter');
  await field(other, 11).fill('');
  await field(other, 11).focus();
  await other.keyboard.type('65');
  await other.keyboard.press('Enter');
  await other.waitForFunction(() => document.querySelector('tr[data-learner="11"] [data-save-status]').textContent === 'Saved');
  assert(server.stored[11] === '65', 'the second device did not save');

  await field(page, 11).fill('');
  await field(page, 11).focus();
  await page.keyboard.type('80');
  await page.keyboard.press('Enter');
  const box = page.locator('tr[data-learner="11"] [data-conflict]');
  await box.waitFor({ state: 'visible' });
  const text = await box.textContent();
  assert(text.includes('Yours: 80') && text.includes('Saved: 65'), `conflict does not show both marks: ${text}`);
  assert(server.stored[11] === '65', 'the conflict overwrote the saved mark');
  assert(await status(page, 11) === 'Changed on another device', 'row 1 does not say it changed on another device');
  await box.getByRole('button', { name: 'Keep 80 (yours)' }).focus();
  await page.keyboard.press('Enter');
  await page.waitForFunction(() => document.querySelector('tr[data-learner="11"] [data-save-status]').textContent === 'Saved');
  assert(server.stored[11] === '80', `keeping mine did not save 80: ${server.stored[11]}`);
  assert(await box.isHidden(), 'the conflict stayed open');

  // And keeping the saved mark: the other device now sends 50 over the 80 it never saw.
  await field(other, 11).fill('');
  await field(other, 11).focus();
  await other.keyboard.type('50');
  await other.keyboard.press('Enter');
  const box2 = other.locator('tr[data-learner="11"] [data-conflict]');
  await box2.waitFor({ state: 'visible' });
  await box2.getByRole('button', { name: 'Keep 80 (saved)' }).click();
  assert(await field(other, 11).inputValue() === '80', 'keeping the saved mark did not show it');
  assert(server.stored[11] === '80', 'keeping the saved mark changed the server');

  // The row menu by keyboard: Shift+F10 opens it, No mark saves a dash.
  await field(page, 13).focus();
  await page.keyboard.press('Shift+F10');
  assert(await page.evaluate(() => document.activeElement.textContent) === 'No mark', 'Shift+F10 did not open the row menu');
  await page.keyboard.press('Enter');
  await page.waitForFunction(() => document.querySelector('tr[data-learner="13"] [data-save-status]').textContent === 'Saved · no mark');
  assert(server.stored[13] === '-', 'No mark did not save');

  // After a Livewire swap the sheet's script can finish loading after the inline kaOnPageReady call has
  // run (found in the click-through: the sheet stayed inert). The script mounts the sheet itself then.
  const late = await one.newPage();
  await late.route(ORIGIN + '/late', (route) => route.fulfill({
    contentType: 'text/html; charset=utf-8',
    body: pageHtml().replace(`<script>${script}</script>`, '').replace('</body>', `<script>setTimeout(function(){ var s=document.createElement('script'); s.src='/marks-entry.js'; document.body.appendChild(s); }, 300);</script></body>`),
  }));
  await late.route(ORIGIN + '/marks-entry.js', (route) => route.fulfill({ contentType: 'text/javascript', body: script }));
  await late.goto(ORIGIN + '/late');
  await late.waitForFunction(() => window.KaMarksEntry, null, { timeout: 5000 });
  assert(await late.evaluate(() => !!document.querySelector('[data-marks-sheet]').__kaMarksMounted), 'a late-loading script did not mount the sheet');
  assert((await late.locator('[data-status-line]').textContent()).endsWith('across 3'), 'the late-mounted sheet did not paint its status line');

  assert(errors.length === 0, `page errors: ${errors.join('; ')}`);
  console.log(JSON.stringify({ ok: true, fullLoads: loads, posts: server.posts.length, stored: server.stored }));
  await browser.close();
})().catch((e) => { console.error(e); process.exit(1); });
