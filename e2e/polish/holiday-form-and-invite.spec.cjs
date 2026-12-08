// P8: the Add Holidays form and Replace class teacher at a 390 phone width.
// - Add Holidays mounts the real built bundle (public/build) with the admin stylesheets: it opens with one
//   empty row (no date set for the school), logs no console error, its delete control is a plain icon
//   button (no red bar), "Add New" adds another empty row, and nothing runs off the side.
// - Replace class teacher renders the real view (resources/views/admin/class-teacher-invite/create.blade.php)
//   through PHP inside a bare stand-in for the admin layout, with a long pending-invite email, and must not
//   scroll sideways.
// Needs `npm run build` first. Run: node e2e/polish/holiday-form-and-invite.spec.cjs
const path = require('path');
const fs = require('fs');
const os = require('os');
const { execFileSync } = require('child_process');
const { createRequire } = require('module');
const requireFromApp = createRequire(path.resolve(__dirname, '../../package.json'));
const { chromium } = requireFromApp('playwright');

const root = path.resolve(__dirname, '../..');
const ORIGIN = 'http://polish.test';
const php = process.env.PHP_BINARY || 'php';
const manifest = JSON.parse(fs.readFileSync(path.join(root, 'public/build/manifest.json'), 'utf8'));
const types = { '.js': 'application/javascript', '.css': 'text/css', '.svg': 'image/svg+xml', '.woff2': 'font/woff2', '.png': 'image/png' };

function assert(cond, message) {
  if (!cond) throw new Error(message);
}

function head() {
  const entry = manifest['resources/assets/js/app.js'];
  const css = [...(entry.css || []), manifest['resources/assets/sass/app.scss'].file, manifest['resources/css/tailwind.css'].file]
    .map((file) => `<link rel="stylesheet" href="${ORIGIN}/build/${file}">`);
  const shell = ['css/admin.css', 'css/dashboard-refresh.css', 'css/ka-screen.css']
    .map((file) => `<link rel="stylesheet" href="${ORIGIN}/${file}">`);
  return `<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="test">${css.join('')}${shell.join('')}
<script type="module" src="${ORIGIN}/build/${entry.file}"></script>`;
}

function holidayPage() {
  return `<!doctype html><html><head>${head()}</head><body>
<div id="app"><div class="px-4"><add-holiday url="${ORIGIN}"></add-holiday></div></div></body></html>`;
}

function invitePage() {
  const stub = fs.mkdtempSync(path.join(os.tmpdir(), 'invite-layout-'));
  fs.mkdirSync(path.join(stub, 'layouts/admin'), { recursive: true });
  fs.writeFileSync(path.join(stub, 'layouts/admin/layout.blade.php'),
    "<div class=\"px-4\" data-testid=\"stub-layout\">@yield('content')</div>@stack('scripts')");
  const code = `require 'vendor/autoload.php'; $app = require 'bootstrap/app.php';
    $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
    Illuminate\\Support\\Facades\\View::getFinder()->prependLocation($argv[1]);
    $section = new App\\Models\\Section(['name' => 'P.4 Blue']); $section->id = 7; $section->class_teacher_id = 3;
    $link = new App\\Models\\StandardLink(); $link->id = 11;
    $teacher = new App\\Models\\User(['name' => 'Invented Existing Teacher', 'email' => 'invented.existing.teacher@example-school.test']); $teacher->id = 3;
    $invite = new App\\Models\\TeacherInvite(['email' => 'invented.new.class.teacher.address@example-school.test', 'name' => 'Invented New Teacher']);
    $invite->id = 21; $invite->expires_at = now()->addDays(5);
    echo view('admin.class-teacher-invite.create', [
      'section' => $section, 'standardLink' => $link, 'existingTeachers' => collect([$teacher]),
      'pendingInvites' => collect([$invite]), 'errors' => new Illuminate\\Support\\ViewErrorBag(),
    ])->render();`;
  try {
    const body = execFileSync(php, ['-r', code, stub], { cwd: root, encoding: 'utf8' });
    return `<!doctype html><html><head>${head()}</head><body>${body}</body></html>`;
  } finally {
    fs.rmSync(stub, { recursive: true, force: true });
  }
}

async function open(browser, html) {
  const tab = await browser.newPage({ viewport: { width: 390, height: 844 } });
  const errors = [];
  tab.on('console', (m) => { if (m.type() === 'error') errors.push(m.text()); });
  tab.on('pageerror', (e) => errors.push(String(e)));
  await tab.route(`${ORIGIN}/**`, (route) => {
    const url = new URL(route.request().url());
    if (url.pathname === '/page') return route.fulfill({ status: 200, contentType: 'text/html', body: html });
    const file = path.join(root, 'public', decodeURIComponent(url.pathname));
    if (file.startsWith(path.join(root, 'public')) && fs.existsSync(file) && fs.statSync(file).isFile()) {
      return route.fulfill({ status: 200, contentType: types[path.extname(file)] || 'application/octet-stream', body: fs.readFileSync(file) });
    }
    return route.fulfill({ status: 404, contentType: 'application/json', body: '{}' });
  });
  await tab.route(/^https?:\/\/(?!polish\.test)/, (route) => route.fulfill({ status: 200, body: '' })); // fonts and other outside hosts: kept offline
  await tab.goto(`${ORIGIN}/page`);
  return { tab, errors };
}

const sideways = (tab) => tab.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);

(async () => {
  const browser = await chromium.launch();
  try {
    const holiday = await open(browser, holidayPage());
    const { tab } = holiday;
    await tab.waitForSelector('[data-testid="holiday-row"]');
    assert(await tab.locator('[data-testid="holiday-row"]').count() === 1, 'the form opens with one row');
    assert(await tab.locator('[data-testid="holiday-date"]').first().inputValue() === '', 'the first row has no date set');
    assert(await tab.locator('[data-testid="holiday-date"]').first().getAttribute('type') === 'date', 'the date is a native date input');

    const del = await tab.locator('[data-testid="holiday-delete"]').first().evaluate((el) => {
      const box = el.getBoundingClientRect();
      const icon = el.querySelector('svg').getBoundingClientRect();
      return { w: box.width, h: box.height, iw: icon.width, ih: icon.height, bg: getComputedStyle(el).backgroundColor };
    });
    assert(del.iw === 16 && del.ih === 16, `the delete icon is 16px square (got ${del.iw}x${del.ih})`);
    assert(del.w <= 48 && del.h >= 32, `the delete button is a compact icon button (got ${del.w}x${del.h})`);
    assert(del.bg === 'rgba(0, 0, 0, 0)', `the delete button has no red fill (got ${del.bg})`);

    const title = await tab.locator('[data-testid="holiday-title"]').first().evaluate((el) => el.getBoundingClientRect().width);
    assert(title >= 120, `the title box has room to type (got ${title}px)`);
    assert(await sideways(tab) <= 0, 'Add Holidays does not scroll sideways at 390');

    await tab.getByText('Add New').click();
    assert(await tab.locator('[data-testid="holiday-row"]').count() === 2, 'Add New adds a row');
    assert(await tab.locator('[data-testid="holiday-date"]').nth(1).inputValue() === '', 'the added row has no date set');
    await tab.locator('[data-testid="holiday-delete"]').nth(1).click();
    assert(await tab.locator('[data-testid="holiday-row"]').count() === 1, 'the delete button removes its row');
    assert(holiday.errors.length === 0, `Add Holidays logs no console error: ${holiday.errors.join(' | ')}`);

    const invite = await open(browser, invitePage());
    await invite.tab.waitForSelector('[data-testid="pending-invites"]');
    const over = await sideways(invite.tab);
    assert(over <= 0, `Replace class teacher does not scroll sideways at 390 (overflows by ${over}px)`);
    assert(invite.errors.length === 0, `Replace class teacher logs no console error: ${invite.errors.join(' | ')}`);
    console.log('holiday-form-and-invite: ok');
  } finally {
    await browser.close();
  }
})().catch((error) => {
  console.error(error);
  process.exit(1);
});
