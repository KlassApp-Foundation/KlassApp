// P5: on the parent and learner Marks page each earlier released sitting starts closed and opens, when
// tapped, to its full marks: the table on a wide screen, the subject rows on a phone. Renders the real
// partial (resources/views/portal/partials/family-marks.blade.php) through PHP with an invented bundle,
// styles it with the real stylesheets, and taps it in Chromium and WebKit at 390 and 1280.
// Run: node e2e/polish/parent-earlier-sittings.spec.cjs
const path = require('path');
const fs = require('fs');
const { execFileSync } = require('child_process');
const { createRequire } = require('module');
const requireFromApp = createRequire(path.resolve(__dirname, '../../package.json'));
const { chromium, webkit } = requireFromApp('playwright');

const root = path.resolve(__dirname, '../..');
const php = process.env.PHP_BINARY || 'php';
const ORIGIN = 'http://family.test';

function assert(cond, message) {
  if (!cond) throw new Error(message);
}

function render() {
  const group = (label, average, marks) => ({
    exam_type: label, average, division: 'Div 2', aggregate: 8,
    subjects: Object.entries(marks).map(([name, score]) => ({ name, score })),
  });
  const bundle = {
    grades: {
      registration_number: 'KLS0000001',
      exam_groups: [
        group('2026 · Term II · Beginning of Term', 48, { English: 41, Mathematics: 55, Science: 47 }),
        group('2026 · Term II · Mid Term', 58, { English: 52, Mathematics: 64, Science: 58 }),
        group('2026 · Term II · End of Term', 71, { English: 69, Mathematics: 73, Science: 70 }),
      ],
      chart: { labels: [], scores: [] },
    },
    headline: { has_unreleased: false },
  };
  const code = `require 'vendor/autoload.php'; $app = require 'bootstrap/app.php';
    $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
    echo view('portal.partials.family-marks', ['bundle' => json_decode($argv[1], true), 'links' => ['report' => '/parent/report']])->render();`;
  const body = execFileSync(php, ['-r', code, JSON.stringify(bundle)], { cwd: root, encoding: 'utf8' });
  const css = ['css/dashboard-refresh.css', 'css/ka-screen.css'].map((f) => `<link rel="stylesheet" href="${ORIGIN}/${f}">`).join('');
  return `<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">${css}</head>
<body><main class="family-page" style="padding:16px;display:flex;flex-direction:column;gap:16px">${body}</main></body></html>`;
}

(async () => {
  const html = render();
  for (const [name, engine] of [['chromium', chromium], ['webkit', webkit]]) {
    const browser = await engine.launch();
    try {
      for (const width of [390, 1280]) {
        const tab = await browser.newPage({ viewport: { width, height: 900 } });
        await tab.route(`${ORIGIN}/**`, (route) => {
          const url = new URL(route.request().url());
          if (url.pathname === '/page') return route.fulfill({ status: 200, contentType: 'text/html', body: html });
          const file = path.join(root, 'public', url.pathname);
          return fs.existsSync(file) ? route.fulfill({ status: 200, contentType: 'text/css', body: fs.readFileSync(file) })
            : route.fulfill({ status: 404, body: '' });
        });
        await tab.goto(`${ORIGIN}/page`);
        const where = `${name} ${width}`;
        const cards = tab.locator('[data-testid="parent-earlier-sitting"]');
        assert(await cards.count() === 2, `${where}: two earlier sittings`);
        const phone = width < 768;
        const content = (card) => card.locator(phone ? '.ka-mark-row' : 'table tbody tr');

        for (let i = 0; i < 2; i += 1) {
          assert(!(await cards.nth(i).evaluate((el) => el.open)), `${where}: earlier sitting ${i + 1} starts closed`);
          assert(!(await content(cards.nth(i)).first().isVisible()), `${where}: its marks are hidden while closed`);
        }

        const mid = cards.nth(0);
        assert((await mid.locator('summary').innerText()).includes('Mid Term'), `${where}: newest earlier sitting first`);
        const box = await mid.locator('summary').boundingBox();
        assert(box.height >= 44, `${where}: the summary is a 44px tap target (got ${box.height})`);
        await tab.mouse.click(box.x + box.width / 2, box.y + box.height / 2);
        assert(await mid.evaluate((el) => el.open), `${where}: tapping opens the sitting`);
        const rows = content(mid);
        assert(await rows.count() === 3, `${where}: the opened sitting shows all three subjects`);
        for (let r = 0; r < 3; r += 1) {
          assert(await rows.nth(r).isVisible(), `${where}: subject row ${r + 1} is visible once open`);
        }
        const text = await mid.innerText();
        assert(/Mathematics[\s\S]*64/.test(text), `${where}: the opened table has that sitting's marks`);
        assert(!(await content(cards.nth(1)).first().isVisible()), `${where}: the other earlier sitting stays closed`);
        const over = await tab.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
        assert(over <= 0, `${where}: nothing scrolls sideways (over by ${over}px)`);
        await tab.close();
      }
    } finally {
      await browser.close();
    }
  }
  console.log('parent-earlier-sittings: ok');
})().catch((error) => {
  console.error(error);
  process.exit(1);
});
