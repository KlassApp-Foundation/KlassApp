// Parent Marks chart (P5): every axis label stays inside the chart, including the first and last,
// whose points sit near the edges. Renders the real Blade partial
// (resources/views/portal/partials/performance-chart.blade.php) through PHP, then measures each
// label's box in WebKit against the SVG's view box.
// Run: node e2e/polish/parent-chart-labels.spec.cjs
const path = require('path');
const { execFileSync } = require('child_process');
const { createRequire } = require('module');
const requireFromApp = createRequire(path.resolve(__dirname, '../../package.json'));
const { webkit } = requireFromApp('playwright');

const root = path.resolve(__dirname, '../..');
const php = process.env.PHP_BINARY || 'php';

function assert(cond, message) {
  if (!cond) throw new Error(message);
}

function render(labels, scores) {
  const code = `require 'vendor/autoload.php'; $app = require 'bootstrap/app.php';
    $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
    $in = json_decode($argv[1], true);
    echo view('portal.partials.performance-chart', ['grades' => ['chart' => $in]])->render();`;
  return execFileSync(php, ['-r', code, JSON.stringify({ labels, scores })], { cwd: root, encoding: 'utf8' });
}

const cases = [
  [['2026 · Term II · Mid Term', '2026 · Term II · End of Term'], [62, 71]],
  [['2026 · Term I · Beginning of Term', '2026 · Term I · Mid Term', '2026 · Term II · End of Term'], [55, 60, 71]],
  [['2026 · Term II · End of Term'], [71]],
];

(async () => {
  const browser = await webkit.launch();
  try {
    for (const width of [375, 1280]) {
      const tab = await browser.newPage({ viewport: { width, height: 800 } });
      for (const [labels, scores] of cases) {
        await tab.setContent(`<!doctype html><html><body style="margin:0">${render(labels, scores)}</body></html>`);
        const boxes = await tab.$$eval('svg text[font-size="10"]', (nodes) => nodes.map((n) => {
          const b = n.getBBox();
          return { text: n.textContent, x: b.x, right: b.x + b.width };
        }));
        const viewWidth = await tab.$eval('svg', (svg) => svg.viewBox.baseVal.width);
        assert(boxes.length === labels.length, `one label per point (${labels.length})`);
        for (const box of boxes) {
          assert(box.x >= -0.5 && box.right <= viewWidth + 0.5,
            `"${box.text}" stays inside the chart at ${width}px (from ${box.x.toFixed(1)} to ${box.right.toFixed(1)} of ${viewWidth})`);
        }
      }
      await tab.close();
    }
    console.log('parent-chart-labels: ok');
  } finally {
    await browser.close();
  }
})().catch((error) => {
  console.error('parent-chart-labels: FAILED', error.message);
  process.exit(1);
});
