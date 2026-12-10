// Release form (#1468): the Preview step shows only for a release to chosen people. Choosing
// "Only the people I choose" shows the Preview step and makes Release step 3; choosing the whole class
// hides it again. Runs the real inline script from resources/views/marks-releases/create.blade.php with
// the real public/css/ka-screen.css in Chromium and WebKit at 390 and 1280, against a small page with the
// same hooks (MarksFollowUpTest::test_release_page_shows_the_three_steps_and_the_audience keeps the view
// to them). A disabled Release keeps its reason beside it.
// Run: node e2e/polish/release-form-steps.spec.cjs
const path = require('path');
const fs = require('fs');
const { createRequire } = require('module');
const requireFromApp = createRequire(path.resolve(__dirname, '../../package.json'));
const { chromium, webkit } = requireFromApp('playwright');

const root = path.resolve(__dirname, '../..');
const ORIGIN = 'http://release.test';
const view = fs.readFileSync(path.join(root, 'resources/views/marks-releases/create.blade.php'), 'utf8');
const script = (view.match(/<script>([\s\S]*?)<\/script>/) || [])[1];

function assert(cond, message) {
  if (!cond) throw new Error(message);
}

function page(blocked) {
  return `<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="${ORIGIN}/css/ka-screen.css"></head><body><div class="ka-release" style="padding:16px">
<ol class="ka-life" data-testid="release-steps" aria-label="Release steps">
  <li class="is-done"><span>1</span><span><strong>All subjects approved</strong></span></li>
  <li data-testid="release-step-preview" hidden><span>2</span><span><strong>Preview</strong></span></li>
  <li><span data-testid="release-step-release-number">2</span><span><strong>Release</strong></span></li>
</ol>
<form class="ka-rel-go" method="POST" action="/store" data-store-action="/store" data-preview-action="/preview" data-confirming="0">
  <fieldset class="ka-rel-pilot" data-testid="release-pilot">
    <label><input type="radio" name="pilot" value="class" checked> Everyone in this class</label>
    <label><input type="radio" name="pilot" value="chosen"> Only the people I choose</label>
  </fieldset>
  <div data-testid="release-pilot-list" hidden><p>Choose people</p></div>
  ${blocked ? '<p class="ka-rel-blocked" id="release-blocked-reason" data-testid="release-blocked-reason">1 subject is not approved yet. Release opens once every subject is approved.</p>' : ''}
  <button type="submit" class="ds-btn ds-btn-primary" ${blocked ? 'disabled aria-describedby="release-blocked-reason"' : ''} data-testid="release-marks-confirm" data-exam-name="End of Term" data-class-count="1" data-release-to="1 class">Release to 1 class</button>
</form></div>
<script>${script}</script></body></html>`;
}

(async () => {
  assert(script && script.includes('release-step-preview'), 'the view carries the Preview step toggle');
  assert(view.includes('data-testid="release-step-preview"'), 'the view renders the Preview step');
  for (const [name, engine] of [['chromium', chromium], ['webkit', webkit]]) {
    const browser = await engine.launch();
    try {
      for (const width of [390, 1280]) {
        const where = `${name} ${width}`;
        const tab = await browser.newPage({ viewport: { width, height: 800 } });
        const errors = [];
        tab.on('pageerror', (e) => errors.push(String(e)));
        await tab.route(`${ORIGIN}/**`, (route) => {
          const url = new URL(route.request().url());
          if (url.pathname.startsWith('/css/')) {
            return route.fulfill({ status: 200, contentType: 'text/css', body: fs.readFileSync(path.join(root, 'public', url.pathname)) });
          }
          return route.fulfill({ status: 200, contentType: 'text/html', body: page(url.searchParams.has('blocked')) });
        });

        await tab.goto(`${ORIGIN}/form`);
        const preview = tab.locator('[data-testid="release-step-preview"]');
        const number = tab.locator('[data-testid="release-step-release-number"]');
        const steps = async () => tab.locator('[data-testid="release-steps"] > li').evaluateAll((els) => els.filter((el) => el.getBoundingClientRect().height > 0).length);
        assert(!(await preview.isVisible()), `${where}: a whole-class release has no Preview step`);
        assert(await steps() === 2, `${where}: two steps are shown`);
        assert((await number.innerText()).trim() === '2', `${where}: Release is step 2`);

        await tab.locator('input[name="pilot"][value="chosen"]').click();
        assert(await preview.isVisible(), `${where}: choosing people shows the Preview step`);
        assert(await steps() === 3, `${where}: three steps are shown`);
        assert((await number.innerText()).trim() === '3', `${where}: Release becomes step 3`);
        assert(await tab.locator('[data-testid="release-pilot-list"]').isVisible(), `${where}: the people list opens`);
        assert((await tab.locator('[data-testid="release-marks-confirm"]').innerText()).includes('Preview who will be told'), `${where}: the button previews first`);

        await tab.locator('input[name="pilot"][value="class"]').click();
        assert(!(await preview.isVisible()), `${where}: back to the whole class hides the Preview step`);
        assert((await number.innerText()).trim() === '2', `${where}: Release is step 2 again`);

        await tab.goto(`${ORIGIN}/form?blocked=1`);
        const button = tab.locator('[data-testid="release-marks-confirm"]');
        assert(await button.isDisabled(), `${where}: Release is disabled until every subject is approved`);
        const reason = tab.locator('#release-blocked-reason');
        assert(await reason.isVisible(), `${where}: the reason is shown`);
        const r = await reason.boundingBox();
        const b = await button.boundingBox();
        assert(Math.abs((r.y + r.height) - b.y) < 80 || Math.abs(r.y - (b.y + b.height)) < 80, `${where}: the reason sits beside the button`);
        const over = await tab.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
        assert(over <= 0, `${where}: nothing scrolls sideways (over by ${over}px)`);
        assert(errors.length === 0, `${where}: no page errors (${errors.join('; ')})`);
        await tab.close();
      }
    } finally {
      await browser.close();
    }
  }
  console.log('release-form-steps: ok');
})().catch((error) => {
  console.error(error);
  process.exit(1);
});
