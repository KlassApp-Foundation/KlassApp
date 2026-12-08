// Add Term (P7): choosing another academic year in the form reloads it for that year, so its free
// term names show without the top-bar year switch. Runs the real inline script from
// resources/views/admin/school/term/create-term.blade.php in WebKit against a small in-process page
// with the same hooks (AdminTermsListAndAddTest::test_P7_add_term_carries_the_year_reload_hooks keeps the
// view to them).
// Run: node e2e/polish/add-term-year.spec.cjs
const path = require('path');
const fs = require('fs');
const { createRequire } = require('module');
const requireFromApp = createRequire(path.resolve(__dirname, '../../package.json'));
const { webkit } = requireFromApp('playwright');

const root = path.resolve(__dirname, '../..');
const ORIGIN = 'http://terms.test';
const view = fs.readFileSync(path.join(root, 'resources/views/admin/school/term/create-term.blade.php'), 'utf8');
const script = (view.match(/<script>([\s\S]*?)<\/script>/) || [])[1];

function assert(cond, message) {
  if (!cond) throw new Error(message);
}

function page(yearId) {
  const names = yearId === '2' ? ['Term I', 'Term II', 'Term III'] : [];
  return `<!doctype html><html><body>
<form method="POST" action="/admin/academic-term/store" data-term-form data-year-url="${ORIGIN}/admin/academic-term/create">
  <label for="academic_year_id">Academic year</label>
  <select name="academic_year_id" id="academic_year_id">
    <option value="2" ${yearId === '2' ? 'selected' : ''}>2027</option>
    <option value="1" ${yearId === '1' ? 'selected' : ''}>2026</option>
  </select>
  ${names.length ? `<select name="name">${names.map((n) => `<option>${n}</option>`).join('')}</select>`
    : '<p data-testid="all-terms-added">This year already has all three terms.</p>'}
</form>
<script>${script}</script>
</body></html>`;
}

(async () => {
  assert(script && script.includes('data-term-form'), 'the view carries the year reload script');
  const browser = await webkit.launch();
  try {
    const tab = await browser.newPage();
    await tab.route(`${ORIGIN}/**`, (route) => {
      const url = new URL(route.request().url());
      route.fulfill({ status: 200, contentType: 'text/html', body: page(url.searchParams.get('year') || '1') });
    });

    await tab.goto(`${ORIGIN}/admin/academic-term/create`);
    assert(await tab.locator('[data-testid="all-terms-added"]').isVisible(), 'the current year starts with no free names');

    await Promise.all([tab.waitForURL(/year=2/), tab.selectOption('#academic_year_id', '2')]);
    assert(new URL(tab.url()).searchParams.get('year') === '2', 'choosing 2027 reloads the form for 2027');
    assert((await tab.locator('select[name="name"] option').allTextContents()).join(',') === 'Term I,Term II,Term III',
      '2027 offers its own term names');
    assert(await tab.locator('#academic_year_id').inputValue() === '2', 'the chosen year stays chosen');
    console.log('add-term-year: ok');
  } finally {
    await browser.close();
  }
})().catch((error) => {
  console.error('add-term-year: FAILED', error.message);
  process.exit(1);
});
